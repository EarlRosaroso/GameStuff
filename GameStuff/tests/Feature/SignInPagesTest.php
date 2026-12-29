<?php

namespace Tests\Feature;

use App\Services\OneTimeCode;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Testing\TestResponse;
use Symfony\Component\Mailer\Exception\TransportException;

class SignInPagesTest extends CoinTestCase
{
    private const HOSTILE = '</script><b onclick="x">Tom & "Jerry"</b>\'';

    private const GUEST_PAGES = ['/login', '/register', '/2fa/verify', '/register/verify', '/forgot-password'];

    /** Opens a page with the session it needs, and checks what all six share */
    private function page(string $url, array $session = [], string $email = 'new@example.com'): TestResponse
    {
        $this->withSession($session + match ($url) {
            '/2fa/verify' => ['2fa_user_id' => 1],
            '/register/verify' => ['pending_user' => ['email' => $email]],
            '/account/verify' => ['pending_change_type' => 'email'],
            default => [],
        });
        if ($url === '/account/verify') {
            $this->actingAs($this->user());
        }
        $page = $this->get($url)->assertOk()->assertSee('css/app.css')->assertSee('js/sign-in.js')
            ->assertDontSee('<style', false)->assertDontSee('bg-element')->assertDontSee('googleapis');
        $html = $page->getContent();
        $this->assertSame(1, substr_count($html, '<h1>'));
        $this->assertSame($url === '/account/verify' ? 1 : 0, substr_count($html, 'font-awesome')); // the layout loads it for its own icons

        // Every field has a label, and every message that a field names exists
        preg_match_all('/<input type="(?:text|email|password)"[^>]*?\bid="(\w+)"[^>]*?aria-describedby="([^"]+)"/s', $html, $fields, PREG_SET_ORDER);
        $this->assertSame(preg_match_all('/<input\b(?![^>]*type="(?:hidden|checkbox)")/', $html), count($fields), "$url: a field was not checked");
        foreach ($fields as [, $id, $messages]) {
            $this->assertStringContainsString("for=\"$id\"", $html);
            $this->assertStringContainsString("id=\"{$id}Error\"", $html);
            foreach (explode(' ', $messages) as $message) {
                $this->assertStringContainsString("id=\"$message\"", $html);
            }
        }

        return $page;
    }

    private function errors(array $messages): array
    {
        return ['errors' => (new ViewErrorBag)->put('default', new MessageBag($messages))];
    }

    /** Sends a form of a page and opens the page that follows */
    private function submit(string $page, string $action, array $data = []): TestResponse
    {
        return $this->from($page)->followingRedirects()->post($action, $data);
    }

    private function assertShownOnce(string $text, TestResponse $page): void
    {
        $this->assertSame(1, substr_count($page->assertOk()->getContent(), e($text)), $text);
    }

    public function test_the_pages_use_the_shared_layout(): void
    {
        foreach (self::GUEST_PAGES as $url) {
            $this->page($url)->assertSee('app-guest')->assertDontSee('class="side-nav"', false);
        }
        $this->page('/account/verify')->assertSee('class="side-nav"', false)->assertDontSee('app-guest');
    }

    public function test_the_forms_keep_their_actions_and_fields(): void
    {
        $forms = [
            '/login' => [['login', ['_token', 'email', 'password', 'remember']]],
            '/register' => [['register', ['_token', 'username', 'email', 'password', 'password_confirmation']]],
            '/2fa/verify' => [['2fa.verify', ['_token', 'code', 'recovery_code', 'remember_device']]],
            '/register/verify' => [['register.verify.code', ['_token', 'code']], ['register.resend.code', ['_token']]],
            '/forgot-password' => [['password.send.code', ['_token', 'email']], ['password.verify.code', ['_token', 'code']]],
            '/account/verify' => [['account.verify.submit', ['_token', 'code']], ['account.resend.code', ['_token']]],
        ];
        foreach ($forms as $url => $expected) {
            preg_match_all('/<form class="(?:panel|stack)" method="POST" action="([^"]+)".*?<\/form>/s', $this->page($url)->getContent(), $found, PREG_SET_ORDER);
            $this->assertSameSize($expected, $found, $url);
            foreach ($expected as $i => [$route, $fields]) {
                preg_match_all('/<input[^>]*\sname="(\w+)"/', $found[$i][0], $names);
                $this->assertSame([route($route), $fields], [$found[$i][1], $names[1]]);
            }
        }
    }

    public function test_the_links_between_the_pages(): void
    {
        $links = [
            '/login' => ['register', 'steam.login', 'password.verify.form', 'home'],
            '/register' => ['login', 'home'],
            '/2fa/verify' => ['login'],
            '/forgot-password' => ['home'],
        ];
        foreach ($links as $url => $routes) {
            $main = strstr($this->page($url)->getContent(), '<main');
            foreach ($routes as $route) {
                $this->assertStringContainsString('href="' . route($route) . '"', $main);
            }
        }
    }

    public function test_every_message_shows_once(): void
    {
        foreach ([...self::GUEST_PAGES, '/account/verify'] as $url) {
            $page = $this->page($url, ['status' => 'All good', 'error' => 'Same text']
                + $this->errors(['email' => 'Same text', 'code' => ['First message', 'Second message']]));
            foreach (['Same text', 'First message', 'Second message'] as $message) {
                $this->assertShownOnce($message, $page);
            }
            $this->assertMatchesRegularExpression('/role="status">All good</', $page->getContent());
            $this->assertMatchesRegularExpression('/<div class="notice error" role="alert">\s*<p>Same text/', $page->getContent());
        }
    }

    public function test_messages_that_were_lost(): void
    {
        $this->assertShownOnce('Please start registration first.', $this->followingRedirects()->get('/register/verify'));
        $this->assertShownOnce('No pending registration found.', $this->submit('/register', '/register/resend-code'));

        $form = ['username' => 'newbie', 'email' => 'newbie@example.com', 'password' => 'password1', 'password_confirmation' => 'password1'];
        for ($i = 0; $i < 5; $i++) {
            $this->submit('/register', '/register', $form)->assertSee('Verify your email');
        }
        $this->assertShownOnce(OneTimeCode::THROTTLED, $this->submit('/register', '/register', $form));
        $this->assertShownOnce(OneTimeCode::THROTTLED, $this->submit('/register/verify', '/register/resend-code'));

        Mail::extend('broken', fn () => throw new TransportException('mail server is down'));
        config(['mail.mailers.array' => ['transport' => 'broken']]);
        Mail::purge('array');
        $this->travel(16)->minutes();
        $this->assertShownOnce('Failed to resend verification email.', $this->submit('/register/verify', '/register/resend-code'));
        $this->actingAs($this->user())->withSession(['pending_change_type' => 'email']);
        $this->assertShownOnce('Failed to resend verification email.', $this->submit('/account/verify', '/account/resend'));
    }

    public function test_hostile_text_stays_escaped(): void
    {
        $input = ['email' => self::HOSTILE, 'username' => self::HOSTILE, 'code' => self::HOSTILE];
        $this->page('/register', ['_old_input' => $input])
            ->assertSee('name="username" value="' . e(self::HOSTILE) . '"', false)
            ->assertSee('name="email" value="' . e(self::HOSTILE) . '"', false);
        foreach ([...self::GUEST_PAGES, '/account/verify'] as $url) {
            $this->page($url, ['status' => self::HOSTILE . 1, 'error' => self::HOSTILE . 2, '_old_input' => $input]
                + $this->errors(['email' => self::HOSTILE . 3]), self::HOSTILE)
                ->assertSee([self::HOSTILE . 1, self::HOSTILE . 2, self::HOSTILE . 3])->assertDontSee(self::HOSTILE, false);
        }
    }

    public function test_the_2fa_page_holds_no_email_password_or_refused_recovery_code(): void
    {
        $page = $this->page('/2fa/verify', ['2fa_email' => 'me@example.com', '_old_input' => ['recovery_code' => 'Aaaaaaaaaa-1111111111']]
            + $this->errors(['recovery_code' => OneTimeCode::FAILED]));

        $page->assertDontSee('me@example.com')->assertDontSee('name="email"', false)->assertDontSee('name="password"', false)
            ->assertDontSee('Aaaaaaaaaa')->assertSee('id="recovery-group" >', false)->assertSee('id="code-group" hidden', false);
        $this->assertMatchesRegularExpression('/id="code"[^>]*\sdisabled/', $page->getContent());
        $this->assertMatchesRegularExpression('/id="recovery_code"[^>]*autocomplete="off" autocapitalize="none"\s+spellcheck="false"/', $page->getContent());
        $this->assertDoesNotMatchRegularExpression('/id="recovery_code"[^>]*\sdisabled/', $page->getContent());
    }

    public function test_the_account_change_page_names_the_change_and_masks_the_email(): void
    {
        $user = tap($this->user())->update(['email' => 'jane.doe@example.com']);
        $this->actingAs($user)->withSession(['pending_change_type' => 'password']);

        $this->get('/account/verify')->assertSee('change your <strong>password</strong>', false)
            ->assertSee('<strong>j*****e@example.com</strong>', false)->assertDontSee('<strong>jane.doe', false)->assertDontSee('Date.now() + 60000', false);
        $this->withSession(['status' => 'A new verification code was sent to your email.'])->get('/account/verify')
            ->assertSee('Date.now() + 60000', false);

        foreach (['j@example.com' => 'j*****@example.com', 'élodie@example.com' => 'é*****e@example.com', '"john@doe"@example.com' => '"*****"@example.com'] as $email => $masked) {
            $user->update(['email' => $email]);
            $this->get('/account/verify')->assertSee('<strong>' . e($masked) . '</strong>', false);
        }
    }
}
