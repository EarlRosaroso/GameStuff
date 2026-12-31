<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;

class EmailsTest extends CoinTestCase
{
    private const HOSTILE = '"><img src=x onerror=alert(1)> & \'Tom\'';

    private function hostileUser(array $data = []): User
    {
        return tap($this->user())->update($data + ['username' => self::HOSTILE . uniqid()]);
    }

    /** The only email that this sends, after checking what every email has */
    private function sent(callable $send, string $to, ?User $greeted): Email
    {
        $transport = Mail::mailer()->getSymfonyTransport();
        $transport->flush();
        $send();
        $mail = $transport->messages()->sole()->getOriginalMessage();
        [$html, $text] = [$mail->getHtmlBody(), $mail->getTextBody()];

        $this->assertSame($to, $mail->getTo()[0]->getAddress());
        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertMatchesRegularExpression('/<img src="cid:[^"]+"[^>]* alt="Logo"/', $html);
        $this->assertSame(['image/png'], array_map(fn ($part) => $part->getMediaType() . '/' . $part->getMediaSubtype(), $mail->getAttachments()));
        $this->assertStringStartsWith("GameStuff\n\n", $text);
        foreach ([config('app.contact_email'), config('app.url'), 'Hi' . ($greeted ? " {$greeted->username}" : '') . ','] as $shown) {
            $this->assertStringContainsString(e($shown), $html);
            $this->assertStringContainsString($shown, $text);
        }
        $this->assertStringNotContainsString('<img src=x', $html);

        return $mail;
    }

    private function assertCodeEmail(callable $send, string $to, ?User $greeted, string $purpose, string $notYou): void
    {
        $mail = $this->sent($send, $to, $greeted);
        $this->assertSame(1, preg_match('/^\d{6}$/m', $mail->getTextBody(), $code));
        $this->assertStringNotContainsString($code[0], $mail->getSubject());

        foreach ([$purpose, 'The code expires in 10 minutes. Never share it.', $notYou] as $shown) {
            $this->assertStringContainsString($shown, $mail->getTextBody());
            $this->assertStringContainsString(e($shown), $mail->getHtmlBody());
        }
        $this->assertStringContainsString(">{$code[0]}</td>", $mail->getHtmlBody());
    }

    public function test_every_code_email_says_what_it_is_for_when_it_expires_and_what_to_do(): void
    {
        $form = ['username' => 'evil.example', 'email' => 'new@example.com', 'password' => 'password1', 'password_confirmation' => 'password1'];
        foreach (['/register' => $form, '/register/resend-code' => []] as $url => $data) {
            $this->assertCodeEmail(fn () => $this->post($url, $data), 'new@example.com', null, 'to sign up for', 'If you did not sign up, ignore this email.');
        }

        $user = $this->hostileUser(['two_factor_enabled' => true, 'two_factor_email' => 'second@example.com']);
        $this->assertCodeEmail(fn () => $this->post('/login', ['email' => $user->email, 'password' => 'password']), 'second@example.com', $user,
            'to sign in to GameStuff.', 'If you are not signing in, somebody may have your GameStuff password, your Steam account or your email. Change those passwords now.');

        $user = $this->hostileUser();
        $this->actingAs($user);
        foreach ([[$user->email, $user], ['second@example.com', null]] as [$to, $greeted]) {
            $this->assertCodeEmail(fn () => $this->post('/user/two-factor/send-code', ['email' => $to]), $to, $greeted,
                'to turn on two-factor authentication', 'somebody may be signed in to your account. Change your GameStuff and Steam passwords now.');
        }

        $password = ['current_password' => 'password', 'new_password' => 'password2', 'new_password_confirmation' => 'password2'];
        $new = '"<b>&"@example.com'; // a valid address
        $email = ['current_password' => 'password', 'new_email' => $new, 'new_email_confirmation' => $new];
        foreach (['password' => [$password, 'to change the password of'], 'email' => [$email, "to {$new}."]] as $type => [$data, $purpose]) {
            foreach (["/account/change-{$type}" => $data, '/account/resend' => []] as $url => $fields) {
                $this->assertCodeEmail(fn () => $this->post($url, $fields), $user->email, $user, $purpose, 'somebody may know your password. Change it now.');
            }
        }
        $this->travel(16)->minutes();
        $this->withSession(['pending_change_data' => 'new@example.com', 'pending_change_approved' => true]);
        $this->assertCodeEmail(fn () => $this->post('/account/resend'), 'new@example.com', null, 'to new@example.com.', 'If you did not ask for this, ignore this email.');

        $user->update(['needs_password' => true]);
        $this->assertCodeEmail(fn () => $this->post('/account/change-password', $password), $user->email, $user, 'to set a password', 'Change your Steam password now');

        // Last, because tests repeat this email on every later request
        $this->assertCodeEmail(fn () => $this->post(route('password.send.code'), ['email' => $user->email]), $user->email, $user,
            'to log in to GameStuff without your password', 'If you did not ask for this, ignore this email.');
    }

    public function test_ban_and_report_emails_show_typed_text_safely(): void
    {
        $user = $this->hostileUser();
        $reply = "First & <b>line</b>\nIt's \"second\"";
        $report = Report::create(['user_id' => $user->id, 'type' => 'listing_problem', 'description' => 'x', 'status' => 0]);
        $this->actingAs($this->admin());

        $mail = $this->sent(fn () => $this->post(route('reports.respond', $report->id), ['message' => $reply]), $user->email, $user);
        $this->assertSame("Response to your report #{$report->id}", $mail->getSubject());
        $this->assertStringContainsString("Report #{$report->id}\nType: Listing problem\n\n{$reply}\n", $mail->getTextBody());
        $this->assertStringContainsString("Report #{$report->id}<br />\nType: Listing problem</p>", $mail->getHtmlBody());
        $this->assertStringContainsString(nl2br(e($reply)), $mail->getHtmlBody());

        $ban = ['ban_types' => ['mute'], 'mute_duration' => 0, 'mute_reason' => self::HOSTILE];
        $expired = fn ($ban, $end) => function () use ($user, $ban, $end) {
            $user->update([$ban => true, "{$end}_reason" => self::HOSTILE, "{$end}_ends_at" => now()]);
            $this->artisan('app:unban-expired-users');
        };
        foreach ([
            fn () => $this->post(route('admin.accounts.applyBan', $user), $ban),
            fn () => $this->post(route('admin.accounts.reverseBan', $user), ['reverse_types' => ['mute']]),
            $expired('is_muted', 'mute'),
            $expired('trade_disabled', 'trade_ban'),
        ] as $send) {
            $mail = $this->sent($send, $user->email, $user);
            $this->assertStringContainsString(': ' . self::HOSTILE . '.', $mail->getTextBody());
            $this->assertStringContainsString(': ' . e(self::HOSTILE) . '.', $mail->getHtmlBody());
        }
    }

    public function test_a_refused_code_email_gives_the_same_answers_as_before(): void
    {
        Event::listen(MessageSending::class, fn () => throw new \Exception('550 secret'));
        $user = $this->user();
        $failed = ['email' => 'Failed to send verification email. Please try again.'];

        $this->post('/register', ['username' => 'newbie', 'email' => 'new@example.com', 'password' => 'password1', 'password_confirmation' => 'password1'])
            ->assertSessionHasErrors($failed)->assertSessionMissing('pending_user');
        $this->post(route('password.send.code'), ['email' => $user->email])->assertSessionHasNoErrors()->assertSessionHas('status');

        $this->actingAs($user);
        $this->post('/account/change-password', ['current_password' => 'password', 'new_password' => 'password2', 'new_password_confirmation' => 'password2'])
            ->assertSessionHasErrors($failed)->assertSessionMissing('pending_change_type');
        $this->post('/account/change-email', ['current_password' => 'password', 'new_email' => 'new@example.com', 'new_email_confirmation' => 'new@example.com'])
            ->assertSessionHasErrors($failed)->assertSessionMissing('pending_change_type');
        $this->post('/user/two-factor/send-code', ['email' => 'second@example.com'])->assertStatus(500)
            ->assertExactJson(['success' => false, 'message' => 'Failed to send verification code. Please try again later.']);
    }
}
