<?php

namespace Tests\Feature;

use App\Models\User;
use ErrorException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use LightOpenID;
use PHPUnit\Framework\Assert;
use Symfony\Component\Mailer\Exception\TransportException;

class LoginSecurityTest extends CoinTestCase
{
    private array $logs = [];
    private ?string $steamDown = null; // 'check' or 'library', the request that fails

    protected function setUp(): void
    {
        parent::setUp();
        Event::listen(MessageLogged::class, function ($log) {
            $this->logs[] = $log->message . json_encode($log->context);
        });
    }

    private function user2fa(): User
    {
        return tap($this->user())->update(['two_factor_enabled' => true, 'two_factor_email' => 'second@example.com']);
    }

    /** A user with recovery codes who has entered the password */
    private function startRecovery(array $codes = ['Aaaaaaaaaa-1111111111', 'Bbbbbbbbbb-2222222222']): User
    {
        $user = tap($this->user2fa())->update(['two_factor_recovery_codes' => $codes]);
        $this->login($user)->assertRedirect(route('2fa.verify'));

        return $user;
    }

    private function recover($code): TestResponse
    {
        return $this->from('/2fa/verify')->post('/2fa/verify', ['recovery_code' => $code]);
    }

    private function login(User $user, string $password = 'password', array $extra = []): TestResponse
    {
        return $this->post('/login', ['email' => $user->email, 'password' => $password] + $extra);
    }

    private function mails()
    {
        return Mail::mailer()->getSymfonyTransport()->messages();
    }

    /** The code in the last email, or the last one to this address */
    private function code(?string $to = null): string
    {
        $mail = $this->mails()->map->getOriginalMessage()
            ->last(fn ($mail) => !$to || $mail->getTo()[0]->getAddress() === $to);
        // The HTML templates contain other 6-digit numbers (colours)
        preg_match('/(?<![#\w])\d{6}(?!\w)/', strip_tags(preg_replace('/<style.*?<\/style>/s', '', $mail->getHtmlBody() ?? $mail->getTextBody())), $match);

        return $match[0];
    }

    private function wrong(string $code): string
    {
        return $code === '000000' ? '000001' : '000000';
    }

    private function newSession(): void
    {
        auth()->logout();
        $this->flushSession();
        $this->app['auth']->forgetGuards();
    }

    private function breakMail(): void
    {
        Mail::extend('broken', fn () => throw new TransportException('mail server is down'));
        config(['mail.mailers.array' => ['transport' => 'broken']]);
        Mail::purge('array');
    }

    /** Without a sent code, the 2FA page still opens and a recovery code signs in */
    private function assertRecoveryWithoutEmail(TestResponse $response, User $user, string $error, ?string $page = null): void
    {
        $response->assertRedirect(route('2fa.verify'))->assertSessionHas('error', $error)->assertSessionMissing('status');
        $this->get('/2fa/verify')->assertOk()->assertSee('No code was sent')->assertDontSee("We've sent", false);
        $this->assertGuest();

        $user->fresh()->update(['two_factor_recovery_codes' => ['Aaaaaaaaaa-1111111111']]);
        $code = Cache::get("code:login:{$user->id}")['code'];
        $this->post('/2fa/verify', ['code' => $this->wrong($code)])->assertSessionHasErrors('code');
        $this->recover('Wrongwrong-0000000000')->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
        $this->recover('Aaaaaaaaaa-1111111111')->assertRedirect($page ?? route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    private function assertCodeNotLogged(string $code): void
    {
        $this->assertStringNotContainsString($code, implode("\n", $this->logs));
    }

    public function test_password_login_is_limited_per_email_and_address(): void
    {
        [$user, $other] = [$this->user(), $this->user()];

        for ($i = 0; $i < 5; $i++) {
            $this->newSession();
            $this->login($user, 'wrong-password')->assertSessionHas('error', 'Invalid credentials');
        }

        $this->newSession();
        $this->login($user)->assertSessionHas('error', 'Too many login attempts. Please try again in a minute.');
        $this->assertGuest();

        $this->login($other)->assertRedirect(route('user.dashboard'));
        $this->newSession();
        $this->travel(61)->seconds();
        $this->login($user)->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_other_spellings_of_an_email_share_its_login_limit(): void
    {
        $user = $this->user();
        $user->update(['email' => 'spelling@example.com']);

        // An unknown email gets the same answers, so the limit does not show who has an account
        foreach (['spelling', 'nobody'] as $name) {
            $spellings = [
                "{$name}@example.com", strtoupper($name) . '@example.com', "{$name}\u{34F}@example.com",
                "{$name}@example.com\u{FE0F}", "{$name}@example.com\u{A0}\u{34F}",
            ];
            foreach ($spellings as $email) {
                $this->post('/login', ['email' => $email, 'password' => 'wrong-password'])->assertSessionHas('error', 'Invalid credentials');
            }
            foreach (["{$name}\u{FE0F}@example.com", "{$name}@example.com"] as $email) {
                $this->post('/login', ['email' => $email, 'password' => 'password'])
                    ->assertSessionHas('error', 'Too many login attempts. Please try again in a minute.');
            }
        }
        $this->assertGuest();
    }

    public function test_simultaneous_logins_wait_for_each_other(): void
    {
        $user = $this->user();
        $other = Cache::lock("code-lock:login:{$user->id}|127.0.0.1", 60); // another request is counting
        $this->assertTrue($other->get());
        Sleep::fake();
        $waited = 0;
        Sleep::whenFakingSleep(function () use ($other, &$waited) {
            $waited++;
            $other->release();
        });

        $this->login($user)->assertRedirect(route('user.dashboard'));
        $this->assertSame(1, $waited);
    }

    public function test_login_starts_a_new_session(): void
    {
        $this->withSession(['_token' => 'known']);
        $id = session()->getId();

        $this->login($this->user());

        $this->assertNotSame($id, session()->getId());
        $this->assertNotSame('known', session()->token());
    }

    public function test_2fa_login_creates_nothing_before_the_code_is_verified(): void
    {
        $user = $this->user2fa();
        $response = $this->login($user, 'password', ['remember' => 'on'])->assertRedirect(route('2fa.verify'));

        $this->assertGuest();
        $remember = auth()->guard()->getRecallerName();
        $this->assertNull($response->getCookie($remember, false)?->getValue());

        $code = $this->code();
        $this->post('/2fa/verify', ['code' => $this->wrong($code)])->assertSessionHasErrors('code');
        $this->assertGuest();

        $token = session()->token();
        $this->post('/2fa/verify', ['code' => $code])->assertRedirect(route('user.dashboard'))->assertCookie($remember);
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($token, session()->token());
        $this->assertCodeNotLogged($code);
        $this->assertCodeNotLogged($this->wrong($code));
    }

    public function test_2fa_guesses_are_limited_across_sessions_and_resends(): void
    {
        $user = $this->user2fa();

        for ($i = 0; $i < 5; $i++) {
            if ($i === 3) {
                $this->postJson('/2fa/resend')->assertOk();
            } elseif ($i % 2 === 0) {
                $this->newSession();
                $this->login($user)->assertRedirect(route('2fa.verify'));
            }
            $this->post('/2fa/verify', ['code' => $this->wrong($this->code())])->assertSessionHasErrors('code');
        }

        $this->post('/2fa/verify', ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->newSession();
        $this->login($user);
        $this->post('/2fa/verify', ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->travel(16)->minutes();
        $this->login($user);
        $this->post('/2fa/verify', ['code' => $this->code()]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_2fa_codes_are_limited_per_account(): void
    {
        $user = $this->user2fa();

        for ($i = 0; $i < 5; $i++) {
            $this->newSession();
            $this->login($user)->assertRedirect(route('2fa.verify'));
        }

        $this->postJson('/2fa/resend')->assertStatus(429)->assertJson(['success' => false]);
        $this->newSession();
        $response = $this->login($user);
        $this->assertCount(5, $this->mails());
        $this->assertRecoveryWithoutEmail($response, $user, 'No code was sent: too many were requested. Use a recovery code or try again in 15 minutes.');
    }

    public function test_one_code_never_gets_more_than_five_guesses(): void
    {
        $user = $this->user2fa();
        $this->login($user);
        $this->post('/2fa/verify', ['code' => 'x' . 12345]); // malformed: not a guess
        $this->post('/2fa/verify', ['code' => $this->wrong($this->code())]);

        // A new code near the end of the account's window outlives that window
        $this->travel(14)->minutes();
        $this->postJson('/2fa/resend')->assertOk();
        for ($i = 0; $i < 4; $i++) {
            $this->post('/2fa/verify', ['code' => $this->wrong($this->code())]);
        }
        $this->travel(2)->minutes();
        $this->post('/2fa/verify', ['code' => $this->wrong($this->code())]);

        $this->post('/2fa/verify', ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_code_expires_after_ten_minutes(): void
    {
        $user = $this->user2fa();
        $this->login($user);
        $this->travel(601)->seconds();
        $this->post('/2fa/verify', ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->postJson('/2fa/resend')->assertOk();
        $this->travel(590)->seconds();
        $this->post('/2fa/verify', ['code' => $this->code()]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_code_only_works_in_the_flow_that_sent_it(): void
    {
        $user = $this->user2fa();
        $this->post('/forgot-password/send-code', ['email' => $user->email]);
        $reset = $this->code($user->email);
        $this->login($user);
        $login = $this->code('second@example.com');

        $this->post('/2fa/verify', ['code' => $reset])->assertSessionHasErrors('code');
        $this->post('/forgot-password/verify-code', ['code' => $login])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post('/2fa/verify', ['code' => $login]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_failed_code_email_lets_nobody_in(): void
    {
        $this->breakMail();
        config(['app.debug' => true]); // debug mode alone must not show codes
        $user = $this->user2fa();

        $response = $this->login($user);
        $this->assertDoesNotMatchRegularExpression('/\d{6}/', session('error'));
        $this->assertRecoveryWithoutEmail($response, $user, 'No code was sent. Use a recovery code or try again later.');
        $this->newSession();

        // Only a local environment shows the code on screen
        $this->app['env'] = 'local';
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->login($user)->assertRedirect(route('2fa.verify'));
        $this->assertGuest();
        preg_match('/\d{6}/', session('status'), $match);
        $this->post('/2fa/verify', ['code' => $match[0]]);
        $this->assertAuthenticatedAs($user);
        $this->assertCodeNotLogged($match[0]);
    }

    public function test_steam_and_password_reset_logins_reach_2fa_without_an_email(): void
    {
        $this->fakeSteam();
        $user = $this->user2fa();
        $user->update(['steam_id' => '76500000000000012']);
        $this->post('/forgot-password/send-code', ['email' => $user->email]);
        $reset = $this->code();
        $this->breakMail();
        $error = 'No code was sent. Use a recovery code or try again later.';

        $this->assertRecoveryWithoutEmail($this->post('/forgot-password/verify-code', ['code' => $reset]), $user, $error, route('user.profile') . '#settings');
        $this->newSession();
        $this->assertRecoveryWithoutEmail($this->steamCallback($this->startSteamLogin(), $user->steam_id), $user, $error);
    }

    public function test_enabling_and_regenerating_save_the_recovery_codes(): void
    {
        $user = $this->user();
        $this->actingAs($user)->post('/user/two-factor/send-code', ['email' => 'second@example.com']);
        $this->post('/user/two-factor/enable', ['code' => $this->code()])->assertSessionHas('recovery_codes');
        $first = session('recovery_codes');
        $this->assertCount(8, $first);
        $this->assertSame($first, $user->fresh()->two_factor_recovery_codes);

        $this->actingAs($user->fresh())->post('/user/two-factor/recovery-codes')->assertSessionHas('recovery_codes');
        $second = session('recovery_codes');
        $this->assertCount(8, $second);
        $this->assertSame([], array_intersect($first, $second));
        $this->assertSame($second, $user->fresh()->two_factor_recovery_codes);

        $this->actingAs($user->fresh())->get('/user/profile')->assertOk()->assertSee($second);
        foreach ([...$first, ...$second] as $code) {
            $this->assertCodeNotLogged($code);
        }

        // The stored format: encrypted JSON
        $stored = DB::table('users')->where('id', $user->id);
        $this->assertSame($second, json_decode(decrypt($stored->value('two_factor_recovery_codes')), true));
        $stored->update(['two_factor_recovery_codes' => encrypt(json_encode(['old-code']))]);
        $this->assertSame(['old-code'], $user->fresh()->two_factor_recovery_codes);
    }

    public function test_a_recovery_code_signs_in_once(): void
    {
        $user = $this->startRecovery();
        [$token, $emailed] = [session()->token(), $this->code()];

        $this->post('/2fa/verify', ['recovery_code' => ' Aaaaaaaaaa-1111111111 ', 'remember_device' => '1'])
            ->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($token, session()->token());
        $this->assertNull(session('2fa_user_id'));
        $this->assertSame(['Bbbbbbbbbb-2222222222'], $user->fresh()->two_factor_recovery_codes);
        $this->assertCount(1, $user->fresh()->trusted_devices);

        $user->fresh()->update(['trusted_devices' => null]);
        $this->newSession();
        $this->withSession(['2fa_user_id' => $user->id]);
        $this->post('/2fa/verify', ['code' => $emailed])->assertSessionHasErrors('code'); // it ended with that login
        $this->login($user);
        $this->recover('Aaaaaaaaaa-1111111111')->assertSessionHasErrors('recovery_code');
        $this->assertGuest();

        $this->post('/2fa/verify', ['code' => $this->code()])->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertCodeNotLogged('Aaaaaaaaaa');
    }

    public function test_a_wrong_recovery_code_is_refused(): void
    {
        $other = tap($this->user2fa())->update(['two_factor_recovery_codes' => ['Cccccccccc-3333333333']]);
        $user = $this->startRecovery();

        foreach (['Wrongwrong-0000000000', 'aaaaaaaaaa-1111111111', 'Cccccccccc-3333333333'] as $code) {
            $this->recover($code)->assertRedirect('/2fa/verify')->assertSessionHasErrors('recovery_code');
            $this->assertStringNotContainsString($code, json_encode(session()->all()));
            $this->assertCodeNotLogged($code);
            // The page shows the recovery field again, empty
            $this->get('/2fa/verify')->assertOk()->assertDontSee($code)
                ->assertSee('id="recovery-group" >', false)->assertSee('id="code-group" hidden', false);
        }
        $this->assertGuest();
        $this->assertCount(2, $user->fresh()->two_factor_recovery_codes);
        $this->assertCount(1, $other->fresh()->two_factor_recovery_codes);
    }

    public function test_malformed_codes_are_refused_and_are_no_guess(): void
    {
        $user = $this->startRecovery();
        $long = str_repeat('Longlong', 9);

        foreach ([null, '', '  ', ['Aaaaaaaaaa-1111111111'], ...array_fill(0, 5, $long)] as $code) {
            $this->recover($code)->assertSessionHasErrors('recovery_code');
            $this->assertStringNotContainsString($long, json_encode(session()->all()));
            $this->get('/2fa/verify')->assertOk();
        }
        foreach ([[], ['code' => [$this->code()]]] as $input) {
            $this->from('/2fa/verify')->post('/2fa/verify', $input)->assertSessionHasErrors('code');
            $this->get('/2fa/verify')->assertOk()->assertSee('id="recovery-group" hidden', false);
        }
        $this->assertGuest();

        $this->recover('Aaaaaaaaaa-1111111111');
        $this->assertAuthenticatedAs($user);
    }

    public function test_recovery_and_emailed_codes_share_one_guess_limit(): void
    {
        $user = $this->startRecovery();
        $wrong = 'Wrongwrong-0000000000';

        // Sent together, only the recovery code is checked: one guess, and the right emailed code does not help
        $this->post('/2fa/verify', ['code' => $this->code(), 'recovery_code' => $wrong])->assertSessionHasErrors('recovery_code');
        $this->post('/2fa/verify', ['code' => $this->wrong($this->code())])->assertSessionHasErrors('code');
        $this->recover($wrong);
        $this->newSession();
        $this->login($user);
        $this->post('/2fa/verify', ['code' => $this->wrong($this->code())])->assertSessionHasErrors('code');
        $this->recover($wrong);

        $this->recover('Aaaaaaaaaa-1111111111')->assertSessionHasErrors('recovery_code');
        $this->post('/2fa/verify', ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertCount(2, $user->fresh()->two_factor_recovery_codes);

        $this->travel(16)->minutes();
        // Four wrong guesses still leave one, and a login clears the count
        for ($i = 0; $i < 4; $i++) {
            $this->recover($wrong);
        }
        $this->recover('Aaaaaaaaaa-1111111111')->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->newSession();
        $this->login($user);
        $this->recover($wrong);
        $this->recover('Bbbbbbbbbb-2222222222');
        $this->assertAuthenticatedAs($user);
        $this->assertSame([], $user->fresh()->two_factor_recovery_codes);
    }

    public function test_recovery_guesses_count_against_an_emailed_code_that_outlives_the_window(): void
    {
        $this->startRecovery();
        $this->recover('Wrongwrong-0000000000');

        $this->travel(14)->minutes();
        $this->postJson('/2fa/resend')->assertOk();
        for ($i = 0; $i < 4; $i++) {
            $this->recover('Wrongwrong-0000000000');
        }
        $this->travel(2)->minutes();
        $this->recover('Wrongwrong-0000000000');

        $this->post('/2fa/verify', ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_recovery_code_is_checked_against_the_latest_list(): void
    {
        $user = $this->startRecovery();
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });
        $lock = Cache::lock("code-lock:login:{$user->id}", 60); // another request is checking a code
        $this->assertTrue($lock->get());
        Sleep::fake();
        Sleep::whenFakingSleep(function () use ($lock, $user) {
            $user->fresh()->update(['two_factor_recovery_codes' => ['Dddddddddd-4444444444']]);
            $lock->release();
        });

        $this->recover('Aaaaaaaaaa-1111111111')->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
        $this->assertSame(['Dddddddddd-4444444444'], $user->fresh()->two_factor_recovery_codes);
        $this->assertStringContainsString('for update', implode("\n", $queries));
    }

    public function test_recovery_codes_need_a_readable_list_and_2fa(): void
    {
        $user = $this->startRecovery();
        $row = DB::table('users')->where('id', $user->id);

        foreach ([null, encrypt('[]'), 'not encrypted'] as $list) {
            $row->update(['two_factor_recovery_codes' => $list]);
            $this->recover('Aaaaaaaaaa-1111111111')->assertSessionHasErrors('recovery_code');
        }
        $user->fresh()->update(['two_factor_enabled' => false, 'two_factor_recovery_codes' => ['Aaaaaaaaaa-1111111111']]);
        $this->recover('Aaaaaaaaaa-1111111111')->assertSessionHasErrors('recovery_code');
        $row->delete();
        $this->recover('Aaaaaaaaaa-1111111111')->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_password_reset_answers_the_same_for_unknown_emails(): void
    {
        $answers = [];
        foreach ([$this->user()->email, 'nobody@example.com'] as $email) {
            $this->newSession();
            for ($i = 0; $i < 6; $i++) {
                $answers[$email][] = $this->from('/forgot-password')->post('/forgot-password/send-code', ['email' => $email])
                    ->assertRedirect('/forgot-password')->assertSessionHasNoErrors()->getSession()->get('status');
            }
            $this->post('/forgot-password/verify-code', ['code' => 'abcdef'])->assertSessionHasErrors('code');
            $answers[$email][] = session('errors')->first('code');
        }

        $this->assertSame(...array_values($answers));
    }

    public function test_password_reset_code_logs_in_once(): void
    {
        $user = $this->user();
        $this->post('/forgot-password/send-code', ['email' => $user->email]);
        $code = $this->code();
        $token = session()->token();

        $this->post('/forgot-password/verify-code', ['code' => $code])->assertRedirect(route('user.profile') . '#settings');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($token, session()->token());

        $this->newSession();
        $this->withSession(['password_reset_email' => $user->email])
            ->post('/forgot-password/verify-code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertCodeNotLogged($code);
    }

    public function test_password_reset_guesses_are_limited_across_sessions(): void
    {
        $user = $this->user();

        for ($i = 0; $i < 5; $i++) {
            $this->newSession();
            if ($i < 2) {
                $this->post('/forgot-password/send-code', ['email' => strtoupper($user->email)]);
            }
            $this->withSession(['password_reset_email' => $user->email])
                ->post('/forgot-password/verify-code', ['code' => $this->wrong($this->code())])->assertSessionHasErrors('code');
        }

        $this->post('/forgot-password/verify-code', ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_password_reset_does_not_skip_2fa(): void
    {
        $user = $this->user2fa();
        $this->post('/forgot-password/send-code', ['email' => $user->email]);

        $this->post('/forgot-password/verify-code', ['code' => $this->code()])->assertRedirect(route('2fa.verify'));
        $this->assertGuest();

        $this->post('/2fa/verify', ['code' => $this->code('second@example.com')]);
        $this->assertAuthenticatedAs($user);

        // A recovery code is a second factor here too, and never replaces the reset code
        $user->update(['two_factor_recovery_codes' => ['Aaaaaaaaaa-1111111111']]);
        $this->newSession();
        $this->post('/forgot-password/send-code', ['email' => $user->email]);
        $this->post('/forgot-password/verify-code', ['code' => 'Aaaaaa', 'recovery_code' => 'Aaaaaaaaaa-1111111111'])
            ->assertSessionHasErrors('code');
        $this->post('/forgot-password/verify-code', ['code' => $this->code($user->email)])->assertRedirect(route('2fa.verify'));
        $this->recover('Aaaaaaaaaa-1111111111');
        $this->assertAuthenticatedAs($user);
    }

    /** Asks for a reset code and enters it */
    private function resetLogin(User $user): TestResponse
    {
        $this->post('/forgot-password/send-code', ['email' => $user->email]);

        return $this->post('/forgot-password/verify-code', ['code' => $this->code($user->email)]);
    }

    private function assertCurrentPasswordNeeded(): void
    {
        $this->changePassword('new-password')->assertSessionHasErrors('current_password');
    }

    public function test_a_password_reset_sets_a_new_password_without_the_old_one(): void
    {
        foreach ([$this->user(), $this->admin(), tap($this->user())->update(['needs_password' => true])] as $user) {
            $this->newSession();
            $this->resetLogin($user)->assertRedirect(route('user.profile') . '#settings')->assertSessionHas('status');
            $this->withSession(['pending_change_type' => 'password', 'pending_change_data' => Hash::make('older-change')]);
            $this->get('/user/profile')->assertOk()->assertSee('Please set a new password within 15 minutes.');

            // A refused password keeps the permission
            $this->changePassword('short')->assertSessionHasErrors('new_password');
            $this->post('/account/change-password', ['new_password' => 'new-password', 'new_password_confirmation' => 'other-password'])
                ->assertSessionHasErrors('new_password');
            $this->changePassword('new-password')->assertRedirect(route('user.profile'))->assertSessionHasNoErrors()
                ->assertSessionHas('success')->assertSessionMissing('pending_change_type')->assertSessionMissing('pending_change_data');
            // The reset email is the only one: tests repeat it on every request
            $this->assertSame(['GameStuff verification code'], $this->mails()->map->getOriginalMessage()->map->getSubject()->unique()->all());
            $this->assertFalse($user->fresh()->needs_password);

            $this->assertCurrentPasswordNeeded(); // it works once

            $this->newSession();
            $this->login($user)->assertSessionHas('error', 'Invalid credentials');
            $this->assertGuest();
            $this->login($user, 'new-password');
            $this->assertAuthenticatedAs($user);
        }
    }

    public function test_a_password_reset_with_2fa_needs_the_second_step_first(): void
    {
        $enter = [
            fn () => $this->post('/2fa/verify', ['code' => $this->code('second@example.com')]),
            fn () => $this->recover('Aaaaaaaaaa-1111111111'),
        ];
        foreach ($enter as $secondStep) {
            $user = tap($this->user2fa())->update(['two_factor_recovery_codes' => ['Aaaaaaaaaa-1111111111']]);
            $this->newSession();
            $this->resetLogin($user)->assertRedirect(route('2fa.verify'))->assertSessionMissing('password_reset_permission');
            $this->changePassword('new-password')->assertRedirect(route('login'));
            $this->recover('Wrongwrong-0000000000')->assertSessionMissing('password_reset_permission');
            $this->assertTrue(Hash::check('password', $user->fresh()->password));

            $secondStep()->assertRedirect(route('user.profile') . '#settings')->assertSessionHas('status');
            $this->changePassword('new-password')->assertSessionHas('success');
            $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        }
    }

    public function test_a_normal_login_ends_a_password_reset(): void
    {
        $this->fakeSteam();
        $user = $this->user();
        $this->resetLogin($user);
        $this->login($user)->assertRedirect(route('user.dashboard')); // while still logged in
        $this->assertCurrentPasswordNeeded();

        $this->resetLogin($user);
        $this->post('/logout');
        $this->login($user);
        $this->assertCurrentPasswordNeeded();

        // 2FA turned on in the same session
        $this->resetLogin($user);
        $user->update(['two_factor_enabled' => true, 'two_factor_email' => 'second@example.com', 'steam_id' => '76500000000000014']);
        $this->login($user)->assertRedirect(route('2fa.verify'))->assertSessionMissing('password_reset_permission');
        $this->post('/2fa/verify', ['code' => $this->code('second@example.com')])->assertRedirect(route('user.dashboard'));
        $this->assertCurrentPasswordNeeded();

        // An unfinished reset, followed by a login with the password or Steam
        $logins = [fn () => $this->login($user), fn () => $this->steamCallback($this->startSteamLogin(), $user->steam_id)];
        foreach ($logins as $login) {
            $this->newSession();
            $this->resetLogin($user)->assertRedirect(route('2fa.verify'));
            $login()->assertRedirect(route('2fa.verify'));
            $this->post('/2fa/verify', ['code' => $this->code('second@example.com')])->assertRedirect(route('user.dashboard'));
            $this->assertCurrentPasswordNeeded();
        }

        // A login without 2FA in between
        $this->newSession();
        $this->resetLogin($user);
        $code = $this->code('second@example.com');
        $this->login($this->user())->assertRedirect(route('user.dashboard'));
        $this->post('/2fa/verify', ['code' => $code])->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertCurrentPasswordNeeded();
    }

    public function test_a_password_reset_ends_after_15_minutes_and_is_for_one_account(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        $this->resetLogin($user);
        $this->travel(899)->seconds();
        $this->changePassword('short')->assertSessionHasErrors('new_password')->assertSessionDoesntHaveErrors('current_password');
        $this->travel(1)->seconds();
        $this->assertCurrentPasswordNeeded();

        $this->resetLogin($user);
        $this->actingAs($other)->assertCurrentPasswordNeeded();
        $this->assertTrue(session()->has('password_reset_permission')); // refused for its owner's id, not because it is gone
        $this->assertTrue(Hash::check('password', $other->fresh()->password));
    }

    public function test_the_first_page_after_signing_up_or_in_shows_the_message(): void
    {
        $notice = fn (string $message) => "<p class=\"notice\" role=\"status\">$message</p>";

        $this->post('/register', ['username' => 'newbie', 'email' => 'newbie@example.com', 'password' => 'password1', 'password_confirmation' => 'password1']);
        $this->post('/register/verify', ['code' => $this->code()]);
        $this->get('/user/dashboard')->assertOk()->assertSee($notice('Account created and verified!'), false);
        $this->get('/user/dashboard')->assertDontSee('Account created'); // only once

        $admin = tap($this->admin())->update(['two_factor_enabled' => true, 'two_factor_email' => 'admin2@example.com']);
        foreach ([['/user/dashboard', $this->user2fa()], ['/admin/dashboard', $admin]] as [$url, $user]) {
            foreach ([[], ['remember_device' => '1']] as $remember) {
                $this->newSession();
                $this->login($user);
                $this->post('/2fa/verify', ['code' => $this->code($user->two_factor_email)] + $remember)->assertRedirect($url);
                $this->get($url)->assertOk()
                    ->assertSee($notice('Login successful!' . ($remember ? ' This device will be remembered for 30 days.' : '')), false);
            }
            $this->withSession(['error' => 'Something <b>failed'])->get($url)->assertSee('<p>Something &lt;b&gt;failed</p>', false);
        }
    }

    public function test_registration_limits_guesses_and_resends(): void
    {
        $form = fn ($name) => ['username' => $name, 'email' => "{$name}@example.com", 'password' => 'password1', 'password_confirmation' => 'password1'];

        $this->post('/register', $form('newbie1'))->assertRedirect(route('register.verify.form'));
        $token = session()->token();
        $this->post('/register/verify', ['code' => $this->code()])->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs(User::where('username', 'newbie1')->sole());
        $this->assertNotSame($token, session()->token());

        $this->newSession();
        $this->post('/register', $form('newbie2'));
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register/verify', ['code' => $this->wrong($this->code())]);
        }
        $this->post('/register/resend-code')->assertSessionHas('status');
        $this->post('/register/verify', ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->assertGuest();

        for ($i = 0; $i < 3; $i++) {
            $this->post('/register/resend-code')->assertSessionHas('status');
        }
        $sent = $this->mails()->count();
        $this->post('/register/resend-code')->assertSessionHasErrors('email');
        $this->assertCount($sent, $this->mails());
    }

    public function test_account_changes_limit_guesses_and_resends(): void
    {
        $user = $this->user();
        $change = ['current_password' => 'password', 'new_password' => 'new-password', 'new_password_confirmation' => 'new-password'];

        $this->actingAs($user)->post('/account/change-password', $change)->assertRedirect(route('account.verify.form'));
        for ($i = 0; $i < 5; $i++) {
            $this->post('/account/verify', ['code' => $this->wrong($this->code())])->assertSessionHasErrors('code');
        }
        for ($i = 0; $i < 4; $i++) {
            $this->post('/account/resend')->assertSessionHas('status');
        }
        $this->post('/account/resend')->assertSessionHasErrors('code');
        $this->post('/account/verify', ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        // A refused request must not swap the change that an earlier code confirms
        $this->post('/account/change-email', [
            'current_password' => 'password', 'new_email' => 'evil@example.com', 'new_email_confirmation' => 'evil@example.com',
        ])->assertSessionHasErrors('code');
        $this->assertSame('password', session('pending_change_type'));

        $this->travel(16)->minutes();
        $this->post('/account/change-password', $change);
        $this->post('/account/verify', ['code' => $this->code()])->assertSessionHas('success');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    private function changeEmail(string $email, ?string $password = 'password'): TestResponse
    {
        return $this->from('/user/profile')->post('/account/change-email', ['new_email' => $email, 'new_email_confirmation' => $email, 'current_password' => $password]);
    }

    private function changePassword(string $password, ?string $current = null): TestResponse
    {
        return $this->from('/user/profile')->post('/account/change-password', ['new_password' => $password, 'new_password_confirmation' => $password, 'current_password' => $current]);
    }

    private function verifyChange(string $code): TestResponse
    {
        return $this->from('/account/verify')->post('/account/verify', ['code' => $code]);
    }

    private function mailsTo(string $email): int
    {
        return $this->mails()->filter(fn ($mail) => $mail->getOriginalMessage()->getTo()[0]->getAddress() === $email)->count();
    }

    public function test_an_email_change_needs_a_code_from_both_addresses(): void
    {
        $user = $this->user(); // has a linked Steam account and a real email
        $this->actingAs($user);
        $this->changeEmail('new@example.com', 'wrong')->assertSessionHasErrors('current_password');
        $this->changeEmail('new@example.com', null)->assertSessionHasErrors('current_password');
        $this->assertCount(0, $this->mails());

        $this->changeEmail('new@example.com')->assertRedirect(route('account.verify.form'));
        $this->get('/account/verify')->assertSee('your current email address')->assertSee('Verify and continue');
        $this->post('/account/resend')->assertSessionHas('status');
        $first = $this->code($user->email);
        $this->verifyChange($this->wrong($first))->assertSessionHasErrors('code');
        $this->assertSame(0, $this->mailsTo('new@example.com'));

        $this->verifyChange($first)->assertRedirect('/account/verify')->assertSessionHas('status');
        $this->assertSame($user->email, $user->fresh()->email);
        $this->get('/account/verify')->assertSee('your new email address')->assertSee('<strong>n*****w@example.com</strong>', false)->assertSee('Verify and complete change');
        $second = $this->code('new@example.com');
        // The two codes can be the same by chance
        $this->verifyChange($first === $second ? $this->wrong($first) : $first)->assertSessionHasErrors('code');
        $this->assertSame($user->email, $user->fresh()->email);

        $this->verifyChange($second)->assertRedirect(route('user.profile'))->assertSessionHas('success')->assertSessionMissing('pending_change_approved');
        $this->assertSame('new@example.com', $user->fresh()->email);
    }

    public function test_a_code_for_one_new_address_does_not_confirm_another(): void
    {
        $user = $this->user();
        $approve = function ($email) use ($user) {
            $this->newSession();
            $this->actingAs($user);
            $this->changeEmail($email);
            $this->verifyChange($this->code($user->email))->assertSessionHas('status');
        };
        $approve('b@example.com');
        $approve('a@example.com');
        [$a, $b] = [$this->code('a@example.com'), $this->code('b@example.com')];

        // Back in the session that waits for b, with the code that was sent last
        $this->withSession(['pending_change_data' => 'b@example.com']);
        $this->verifyChange($a === $b ? $this->wrong($a) : $a)->assertSessionHasErrors('code');
        $this->assertSame($user->email, $user->fresh()->email);

        // A new request in the same session needs a new approval
        $this->changeEmail('c@example.com');
        $this->assertSame(0, $this->mailsTo('c@example.com'));
        $this->get('/account/verify')->assertSee('your current email address');
    }

    public function test_an_email_change_refuses_steam_addresses(): void
    {
        $this->actingAs($this->user());
        foreach (['76500000000000001@steam', 'me@STEAM', 'me@Steam ', 'me@ſteam'] as $email) {
            $this->changeEmail($email)->assertSessionHasErrors(['new_email' => 'Please enter a real email address, not one that ends in @steam.']);
        }
        $this->assertCount(0, $this->mails());
    }

    public function test_a_steam_account_sets_a_real_email_with_only_a_code_to_it(): void
    {
        $user = $this->steamSignUp('76500000000000012', Http::response(['response' => ['players' => [['personaname' => 'Gaben']]]]));
        $this->changeEmail('gaben@example.com', null)->assertRedirect(route('account.verify.form'));
        $this->assertSame([1, 1], [$this->mails()->count(), $this->mailsTo('gaben@example.com')]);
        $this->get('/account/verify')->assertSee('your new email address')->assertSee('Verify and complete change');

        $this->verifyChange($this->wrong($this->code()))->assertSessionHasErrors('code');
        $this->assertSame('76500000000000012@steam', $user->fresh()->email);
        $this->verifyChange($this->code())->assertSessionHas('success');
        $this->assertSame('gaben@example.com', $user->fresh()->email);

        // From now on it is an account like any other
        $this->actingAs($user->fresh());
        $this->changeEmail('other@example.com', null)->assertSessionHasErrors('current_password');
    }

    public function test_a_steam_account_sets_a_first_password_with_a_code_to_its_real_email(): void
    {
        $user = $this->steamSignUp('76500000000000013', Http::response(['response' => ['players' => [['personaname' => 'Gaben']]]]));
        $old = $user->password;
        $this->changePassword('first-password')->assertRedirect('/user/profile')->assertSessionMissing('pending_change_type')
            ->assertSessionHas('error', 'Please set a real email address first. We send a code to it to confirm your password.');
        $this->assertCount(0, $this->mails());

        $this->changeEmail('gaben@example.com', null);
        $this->verifyChange($this->code())->assertSessionHas('success');
        $this->actingAs($user->fresh());
        $sent = $this->mailsTo('gaben@example.com');
        $this->changePassword('first-password')->assertRedirect(route('account.verify.form'));
        $this->assertSame($sent + 1, $this->mailsTo('gaben@example.com'));

        $this->verifyChange($this->wrong($this->code()))->assertSessionHasErrors('code');
        $this->assertSame([$old, true], [$user->fresh()->password, $user->fresh()->needs_password]);
        $this->verifyChange($this->code())->assertSessionHas('success')->assertSessionMissing('pending_change_first_password');
        $this->assertFalse($user->fresh()->needs_password);

        $this->newSession();
        $this->login($user->fresh(), 'first-password')->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->changePassword('second-password')->assertSessionHasErrors('current_password');
        $this->changePassword('second-password', 'first-password')->assertRedirect(route('account.verify.form'));
    }

    public function test_a_normal_account_with_linked_steam_needs_its_current_password(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        $this->changePassword('new-password')->assertSessionHasErrors('current_password');
        $this->changePassword('new-password', 'wrong')->assertSessionHasErrors('current_password');
        $this->assertCount(0, $this->mails());
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_a_first_password_request_ends_when_a_password_was_set_meanwhile(): void
    {
        foreach (['verify', 'resend'] as $action) {
            $user = tap($this->user())->update(['needs_password' => true]);
            $this->actingAs($user);
            $this->changePassword('first-password')->assertRedirect(route('account.verify.form'));
            [$code, $sent] = [$this->code(), $this->mails()->count()];
            $user->update(['password' => 'other-password', 'needs_password' => false]);

            $this->post("/account/$action", ['code' => $code])->assertRedirect(route('user.profile'))
                ->assertSessionHas('error', 'Your account password has changed since this request. Please start again.')
                ->assertSessionMissing('pending_change_type')->assertSessionMissing('pending_change_first_password');
            $this->assertCount($sent, $this->mails());
            $this->assertTrue(Hash::check('other-password', $user->fresh()->password));
        }
    }

    public function test_an_address_taken_while_pending_shows_a_message(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        $this->changeEmail('new@example.com');
        $this->verifyChange($this->code($user->email));
        $this->user()->update(['email' => 'new@example.com']);

        $this->verifyChange($this->code('new@example.com'))->assertRedirect(route('user.profile'))
            ->assertSessionHas('error', 'This email address is already in use. Please choose another one.')->assertSessionMissing('pending_change_type');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->getOriginal('email')]);
    }

    public function test_an_email_change_ends_when_the_current_email_changed_meanwhile(): void
    {
        foreach ([false, true] as $approved) {
            foreach (['verify', 'resend'] as $action) {
                $user = $this->user();
                $this->actingAs($user);
                $this->changeEmail('new@example.com');
                $approved && $this->verifyChange($this->code($user->email));
                [$code, $sent] = [$this->code(), $this->mails()->count()];
                $user->update(['email' => "moved{$user->id}@example.com"]);

                $this->post("/account/$action", ['code' => $code])->assertRedirect(route('user.profile'))
                    ->assertSessionHas('error', 'Your account email has changed since this request. Please start again.')->assertSessionMissing('pending_change_type');
                $this->assertCount($sent, $this->mails());
                $this->assertSame("moved{$user->id}@example.com", $user->fresh()->email);
            }
        }
    }

    public function test_an_approved_email_change_survives_a_failed_second_email(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        $this->changeEmail('new@example.com');
        $code = $this->code();
        $this->breakMail();
        $this->verifyChange($code)->assertRedirect('/account/verify')->assertSessionHasErrors('email');
        $this->assertSame($user->email, $user->fresh()->email);

        config(['mail.mailers.array' => ['transport' => 'array']]);
        Mail::purge('array');
        $this->post('/account/resend')->assertSessionHas('status');
        $this->assertSame([1, 1], [$this->mails()->count(), $this->mailsTo('new@example.com')]);
        $this->verifyChange($this->code())->assertSessionHas('success');
        $this->assertSame('new@example.com', $user->fresh()->email);
    }

    public function test_2fa_setup_limits_guesses_and_logs_no_code(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $this->post('/user/two-factor/send-code', ['email' => 'second@example.com'])->assertOk()->assertJsonMissingPath('dev_code');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/user/two-factor/enable', ['code' => $this->wrong($this->code())])->assertSessionHasErrors('code');
        }
        $this->post('/user/two-factor/resend-code')->assertOk();
        $this->post('/user/two-factor/enable', ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->two_factor_enabled);

        $this->travel(16)->minutes();
        $this->post('/user/two-factor/send-code', ['email' => 'second@example.com'])->assertOk();
        $this->post('/user/two-factor/enable', ['code' => $this->code()])->assertSessionHas('recovery_codes');
        $this->assertSame([true, 'second@example.com'], [$user->fresh()->two_factor_enabled, $user->fresh()->two_factor_email]);
        $this->assertCodeNotLogged($this->code());

        // Replacing or disabling it needs the password
        $this->post('/user/two-factor/send-code', ['email' => 'evil@example.com'])->assertStatus(409);
        $this->delete('/user/two-factor/disable', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->two_factor_enabled);
        $this->delete('/user/two-factor/disable', ['password' => 'password']);
        $this->assertFalse($user->fresh()->two_factor_enabled);
    }

    /** The real library, with only its requests to Steam replaced */
    private function fakeSteam(string $answer = 'is_valid:true'): void
    {
        $_SERVER['REQUEST_URI'] = '/';
        $_SERVER['REQUEST_METHOD'] = 'GET';
        Http::fake(['https://steamcommunity.com/openid' => function ($request, $options) {
            Assert::assertSame(5, $options['timeout']);

            return $this->steamDown === 'check' ? throw new ConnectionException('check timed out') : Http::response();
        }]);
        $this->app->bindIf(LightOpenID::class, fn ($app, $params) => tap(new class($params['host'], $answer, $this->steamDown === 'library') extends LightOpenID {
            public function __construct($host, private string $answer, private bool $down)
            {
                parent::__construct($host);
            }

            public function discover($url)
            {
                $this->down && throw new ErrorException('library could not connect');
                Assert::assertTrue($this->verify_peer);
                Assert::assertSame(ini_get('openssl.cafile') ?: null, $this->cainfo);
                if (!str_starts_with($url, 'https://steamcommunity.com/openid')) {
                    $this->identity = 'https://steamcommunity.com/openid/id/76500000000000007'; // as a hostile server can
                }
                $this->version = 2;

                return $this->server = 'https://steamcommunity.com/openid/login';
            }

            protected function request($url, $method = 'GET', $params = [], $update_claimed_id = false)
            {
                Assert::assertTrue($this->verify_peer);

                return $this->answer;
            }
        }, fn ($openid) => parse_str(request()->server('QUERY_STRING', ''), $openid->data))); // untrimmed, like $_GET
    }

    /** The address that Steam is asked to return to */
    private function startSteamLogin(): string
    {
        parse_str(parse_url($this->get('/auth/steam')->assertRedirect()->headers->get('Location'), PHP_URL_QUERY), $query);

        return $query['openid_return_to'];
    }

    private function steamCallback(string $returnTo, string $steamId, array $forged = []): TestResponse
    {
        $id = "https://steamcommunity.com/openid/id/{$steamId}";

        return $this->get($returnTo . (str_contains($returnTo, '?') ? '&' : '?') . http_build_query($forged + [
            'openid.ns' => 'http://specs.openid.net/auth/2.0', 'openid.mode' => 'id_res', 'openid.return_to' => $returnTo,
            'openid.claimed_id' => $id, 'openid.identity' => $id, 'openid.assoc_handle' => '1', 'openid.signed' => 'claimed_id', 'openid.sig' => 'x',
        ]));
    }

    private function steamSignUp(string $steamId, $profile): User
    {
        $this->newSession();
        Http::fake(['api.steampowered.com/*' => $profile]);
        $this->fakeSteam();
        $this->steamCallback($this->startSteamLogin(), $steamId)->assertRedirect(route('user.dashboard'));

        return tap(User::where('steam_id', $steamId)->sole(), fn ($user) => $this->assertAuthenticatedAs($user));
    }

    public function test_steam_sign_up_creates_an_account_without_a_known_password(): void
    {
        $profile = fn ($name) => Http::response(['response' => ['players' => [['personaname' => $name]]]]);
        $this->user()->update(['username' => 'Taken']);
        $token = session()->token();

        $user = $this->steamSignUp('76500000000000001', $profile('<Gaben>/1\\'));
        $this->assertSame('Gaben1', $user->username);
        $this->assertFalse(Hash::check('steam-auth', $user->password));
        $this->assertNotSame($token, session()->token());
        $this->get('/user/profile')->assertOk();

        $this->fakeServers();
        $this->assertSame('taken_76500000000000002', $this->steamSignUp('76500000000000002', $profile('taken'))->username);

        $this->fakeServers();
        $down = fn () => throw new ConnectionException('cURL error 60: SSL certificate problem');
        $this->assertSame('76500000000000003', $this->steamSignUp('76500000000000003', $down)->username);
    }

    public function test_steam_login_only_finishes_in_the_browser_that_started_it(): void
    {
        $this->fakeSteam();
        $attacker = '76500000000000009';
        $prepared = $this->startSteamLogin();
        $this->newSession();
        $victim = $this->user();
        $this->actingAs($victim);
        $callback = route('steam.callback');

        foreach ([$prepared, $callback, "{$callback}?state=", "{$callback}?state[]=x"] as $returnTo) {
            $this->steamCallback($returnTo, $attacker)->assertRedirect('/')->assertSessionHas('error', 'Steam login failed.');
        }
        $this->startSteamLogin(); // also not while the victim's own login is open
        $this->steamCallback($prepared, $attacker)->assertRedirect('/');
        $this->assertSame($victim->steam_id, $victim->fresh()->steam_id);

        $own = $this->startSteamLogin();
        $this->steamCallback($own, '76500000000000008')->assertRedirect(route('user.dashboard'));
        $this->assertSame('76500000000000008', $victim->fresh()->steam_id);
        $this->steamCallback($own, '76500000000000008')->assertRedirect('/'); // works once
        Http::assertSentCount(4); // three starts and the one good callback
    }

    public function test_steam_login_rejects_a_forged_identity(): void
    {
        $this->fakeSteam();
        $steamId = '76500000000000007'; // the account that the fake hostile server claims
        $forged = array_map(fn ($id) => ['openid.claimed_id' => $id], [
            'https://evil.test/',
            "http://steamcommunity.com/openid/id/{$steamId}",
            "https://steamcommunity.com.evil.test/openid/id/{$steamId}",
            "https://steamcommunity.com@evil.test/openid/id/{$steamId}",
            "https://steamcommunity-com.test/https://steamcommunity.com/openid/id/{$steamId}",
            "https://steamcommunity.com/openid/id/{$steamId}\n",
            ["https://steamcommunity.com/openid/id/{$steamId}"],
        ]);
        $forged[] = ['openid.claimed_id' => null, 'openid.identity' => 'https://evil.test/']; // the library then uses this one
        $attack = function (?User $visitor) use ($forged, $steamId) {
            $users = User::count();
            foreach ($forged as $params) {
                $this->newSession();
                $visitor && $this->actingAs($visitor);
                $this->steamCallback($this->startSteamLogin(), $steamId, $params)
                    ->assertRedirect('/')->assertSessionHas('error', 'Steam login failed.');
                $visitor ? $this->assertSame($visitor->steam_id, $visitor->fresh()->steam_id) : $this->assertGuest();
                $this->assertSame($users, User::count());
            }
        };

        $attack(null);
        $attack($this->user());
        $this->user()->update(['steam_id' => $steamId]);
        $attack(null);
        Http::assertSentCount(3 * count($forged)); // only the starts
        $this->assertSame([], $this->logs);
    }

    public function test_steam_login_needs_the_confirmation_of_steam(): void
    {
        $this->fakeSteam('is_valid:false');
        $user = $this->user();
        $user->update(['steam_id' => '76500000000000003']);

        $this->steamCallback($this->startSteamLogin(), $user->steam_id)
            ->assertRedirect('/')->assertSessionHas('error', 'Steam login failed.');
        $this->assertGuest();
        $this->assertSame([], $this->logs);
    }

    private function assertSteamFailed(TestResponse $page, string $cause, ?User $visitor): void
    {
        $page->assertOk()->assertSeeInOrder(['class="notice error" role="alert">', 'Steam login failed.</p>'], false);
        $this->assertCount(1, $this->logs);
        $this->assertStringContainsString($cause, $this->logs[0]);
        $visitor ? $this->assertSame($visitor->steam_id, $visitor->fresh()->steam_id) : $this->assertGuest();
        $this->logs = [];
    }

    public function test_a_malformed_steam_answer_shows_a_message(): void
    {
        $this->fakeSteam();

        foreach ([null, $this->user()] as $visitor) {
            foreach (['Undefined array key' => null, 'explode()' => ['claimed_id']] as $cause => $signed) {
                $this->newSession();
                $visitor && $this->actingAs($visitor);
                $returnTo = $this->startSteamLogin();
                $page = $this->followingRedirects()->steamCallback($returnTo, '76500000000000010', ['openid.signed' => $signed]);
                $this->assertSteamFailed($page, $cause, $visitor);
            }
        }
    }

    public function test_unreachable_steam_shows_a_message(): void
    {
        $this->fakeSteam();

        foreach ([null, $this->user()] as $visitor) {
            foreach (['check' => 'check timed out', 'library' => 'library could not connect'] as $down => $cause) {
                $this->newSession();
                $visitor && $this->actingAs($visitor);
                $returnTo = $this->startSteamLogin();

                $this->steamDown = $down;
                $this->assertSteamFailed($this->followingRedirects()->steamCallback($returnTo, '76500000000000010'), $cause, $visitor);
                $this->assertSteamFailed($this->followingRedirects()->get('/auth/steam'), $cause, $visitor);
                $this->steamDown = null;
            }
        }
    }

    public function test_returning_steam_user_is_logged_in_to_the_same_account(): void
    {
        $this->fakeSteam();
        $steamId = '76500000000000004';

        foreach (['user.dashboard' => $this->user(), 'admin.dashboard' => $this->admin()] as $dashboard => $user) {
            User::where('steam_id', $steamId)->update(['steam_id' => null]);
            $user->update(['steam_id' => $steamId]);
            $users = User::count();
            $this->newSession();
            $returnTo = $this->startSteamLogin();
            [$id, $token] = [session()->getId(), session()->token()];

            $this->steamCallback($returnTo, $steamId)->assertRedirect(route($dashboard));
            $this->assertAuthenticatedAs($user);
            $this->assertSame($users, User::count());
            $this->assertNotSame($id, session()->getId());
            $this->assertNotSame($token, session()->token());
        }

        // A logged-in user still cannot take over somebody else's Steam account
        $other = $this->user();
        $this->newSession();
        $this->actingAs($other)->steamCallback($this->startSteamLogin(), $steamId)
            ->assertSessionHas('error', 'This Steam account is already linked to another user.');
        $this->assertAuthenticatedAs($other);
        $this->assertSame($other->steam_id, $other->fresh()->steam_id);
    }

    public function test_replaced_steam_account_gets_a_clear_message(): void
    {
        [$old, $new] = ['76500000000000010', '76500000000000011'];
        $user = $this->steamSignUp($old, Http::response(['response' => ['players' => [['personaname' => 'Gaben']]]]));

        // Not replaced yet
        $this->newSession();
        $this->steamCallback($this->startSteamLogin(), $old)->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->steamCallback($this->startSteamLogin(), $new)->assertSessionHas('success', 'Steam linked successfully!');
        $this->assertReplaced($user, $old, $new);

        // The owner can still go back to the old one
        $this->steamCallback($this->startSteamLogin(), $old)->assertSessionHas('success', 'Steam linked successfully!');
    }

    private function assertReplaced(User $user, string $old, string $new): void
    {
        $users = User::count();

        $this->newSession();
        $this->steamCallback($this->startSteamLogin(), $old)->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame($users, User::count());
        $this->get(route('login'))->assertSee('This Steam account was replaced by another one.');

        $this->steamCallback($this->startSteamLogin(), $new)->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_replaced_steam_account_gets_the_message_after_an_email_change(): void
    {
        $setEmail = function (string $old) {
            $this->changeEmail("{$old}@example.com", null);
            $this->verifyChange($this->code())->assertSessionHas('success');
        };
        $link = fn (string $old, string $new) => $this->steamCallback($this->startSteamLogin(), $new)->assertSessionHas('success', 'Steam linked successfully!');

        foreach ([
            ['76500000000000013', '76500000000000014', [$setEmail, $link]],
            ['76500000000000017', '76500000000000018', [$link, $setEmail]],
        ] as [$old, $new, $steps]) {
            $user = $this->steamSignUp($old, Http::response(['response' => ['players' => [['personaname' => 'Gaben']]]]));
            foreach ($steps as $step) {
                $step($old, $new);
            }
            $this->assertSame("{$old}@example.com", $user->fresh()->email);

            $this->assertReplaced($user, $old, $new);
        }
    }

    public function test_replaced_steam_account_of_a_password_user_gets_the_message(): void
    {
        [$old, $middle, $new] = ['76500000000000015', '76500000000000019', '76500000000000016'];
        $this->fakeSteam();
        $user = $this->user();
        $user->update(['steam_id' => null]);
        $this->actingAs($user);
        foreach ([$old, $middle, $new] as $steamId) {
            $this->steamCallback($this->startSteamLogin(), $steamId)->assertSessionHas('success', 'Steam linked successfully!');
        }

        $this->assertReplaced($user, $old, $new);
    }

    public function test_steam_login_keeps_2fa_unless_the_device_is_trusted(): void
    {
        $this->fakeSteam();
        $steamId = '76500000000000005';
        $user = $this->user2fa();
        $user->update(['steam_id' => $steamId]);

        $this->steamCallback($this->startSteamLogin(), $steamId)->assertRedirect(route('2fa.verify'));
        $this->assertGuest();
        $this->post('/2fa/verify', ['code' => $this->code(), 'remember_device' => '1'])->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->newSession();
        $this->steamCallback($this->startSteamLogin(), $steamId)->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);

        $user->refresh()->update(['trusted_devices' => [
            ['trusted_until' => now()->subMinute()->toDateTimeString()] + $user->trusted_devices[0],
        ]]);
        $this->newSession();
        $this->steamCallback($this->startSteamLogin(), $steamId)->assertRedirect(route('2fa.verify'));
        $this->assertGuest();
    }

    public function test_steam_uses_the_configured_address(): void
    {
        $this->fakeSteam();

        foreach (['https://games.example', 'https://games.example/'] as $url) {
            config(['app.url' => $url]);
            $this->newSession();
            $location = $this->get('http://evil.test/auth/steam')->assertRedirect()->headers->get('Location');
            parse_str(parse_url($location, PHP_URL_QUERY), $query);

            $this->assertSame('https://games.example', $query['openid_realm']);
            $this->assertStringStartsWith('https://games.example/auth/steam/callback?state=', $query['openid_return_to']);
        }

        $user = $this->user();
        $user->update(['steam_id' => '76500000000000006']);
        $this->steamCallback($query['openid_return_to'], $user->steam_id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_page_links_to_steam_login(): void
    {
        $this->get('/login')->assertOk()->assertSee('href="' . route('steam.login') . '"', false)->assertSee('Sign in with Steam');
    }
}
