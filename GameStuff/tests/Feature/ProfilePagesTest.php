<?php

namespace Tests\Feature;

use App\Models\MarketTransaction;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Testing\TestResponse;

class ProfilePagesTest extends CoinTestCase
{
    private const HOSTILE = '</script><b onclick="x">Tom & "Jerry"</b>\'';

    private function user2fa(): User
    {
        return tap($this->user())->update(['email' => 'viewer@example.com', 'two_factor_enabled' => true, 'two_factor_email' => 'second@example.com', 'two_factor_recovery_codes' => ['Aaaaaaaaaa-1111111111']]);
    }

    /** The content without the layout, which holds the viewer's own data for the notifications */
    private function main(TestResponse $page): string
    {
        return strstr($page->assertOk()->getContent(), '<main');
    }

    private function assertShownOnce(string $text, TestResponse $page): void
    {
        $this->assertSame(1, substr_count($this->main($page), e($text)), $text);
    }

    public function test_the_pages_use_the_shared_layout(): void
    {
        $this->actingAs($this->user2fa());
        foreach (['/user/profile', '/user/two-factor/setup'] as $url) {
            $main = $this->main($this->get($url)->assertSee('css/app.css')->assertSee('class="side-nav"', false)
                ->assertDontSee('<style', false)->assertDontSee('bg-element')->assertDontSee('googleapis')->assertDontSee('jquery'));
            $this->assertSame(1, substr_count($main, '<h1>'));
            $this->assertDoesNotMatchRegularExpression('/ style="(?!width: 0%")|class="fa[srb]? |alert\(|console\.log|innerHTML|https:\/\/(?!steamcommunity)/', $main);

            preg_match_all('/\sid="([^"]+)"/', $main, $ids);
            $this->assertSame(array_unique($ids[1]), $ids[1]);
            preg_match_all('/<(?:input(?! type="hidden")|textarea)[^>]*?\sid="(\w+)"/', $main, $fields);
            $this->assertSame(preg_match_all('/<(?:input(?! type="hidden")|textarea)/', $main), count($fields[1]));
            foreach ($fields[1] as $id) {
                $this->assertStringContainsString("for=\"$id\"", $main);
            }
            preg_match_all('/<button type="submit"(?![^>]*(?:data-busy|id="sendButton"))/', $main, $stuck);
            $this->assertSame([], $stuck[0]);
        }
    }

    public function test_the_forms_keep_their_actions_and_fields(): void
    {
        $this->actingAs($this->user2fa());
        $forms = [
            '/user/profile' => [
                ['user.profile.update', 'profile_picture', 'bio', 'location'],
                ['account.change-email', 'new_email', 'new_email_confirmation', 'current_password'],
                ['account.change-password', 'current_password', 'new_password', 'new_password_confirmation'],
                ['two-factor.recovery-codes'],
                ['two-factor.disable', '_method', 'password'],
            ],
            '/user/two-factor/setup' => [['two-factor.send-code', 'email'], ['two-factor.enable', 'code']],
        ];
        foreach ($forms as $url => $expected) {
            preg_match_all('/<form class="\w+" method="POST" action="([^"]+)".*?<\/form>/s', $this->main($this->get($url)), $found, PREG_SET_ORDER);
            $this->assertSame(array_map(fn ($form) => [route($form[0]), '_token', ...array_slice($form, 1)], $expected), array_map(function ($form) {
                preg_match_all('/<(?:input|textarea)[^>]*\sname="(\w+)"/', $form[0], $names);

                return [$form[1], ...$names[1]];
            }, $found));
        }
        $this->get('/user/profile')->assertSee('enctype="multipart/form-data"', false)->assertSee('name="_method" value="DELETE"', false);
    }

    public function test_a_steam_account_without_a_real_email_needs_no_password_to_set_one(): void
    {
        $user = tap($this->user())->update(['email' => '76500000000000001@steam']);
        $form = fn () => strstr(strstr($this->main($this->actingAs($user)->get('/user/profile')), 'account/change-email'), '</form>', true);
        $this->assertStringContainsString('name="new_email"', $form());
        $this->assertStringNotContainsString('name="current_password"', $form());

        $user->update(['email' => 'real@example.com']);
        $this->assertStringContainsString('name="current_password"', $form());
    }

    public function test_an_account_without_a_password_sets_one_without_the_current_one(): void
    {
        $user = tap($this->user())->update(['needs_password' => true]);
        $form = fn () => strstr(strstr($this->main($this->actingAs($user)->get('/user/profile')), 'account/change-password'), '</form>', true);
        $this->assertSame(2, substr_count($form(), 'Set password')); // title and button
        $this->assertStringContainsString('name="new_password"', $form());
        $this->assertStringNotContainsString('name="current_password"', $form());

        $user->update(['needs_password' => false]);
        $this->assertSame(2, substr_count($form(), 'Change password'));
        $this->assertStringContainsString('name="current_password"', $form());
    }

    public function test_a_password_reset_hides_only_the_current_password_of_the_password_form(): void
    {
        $user = $this->user();
        $page = fn (int $seconds) => $this->main($this->actingAs($user)->withSession(['password_reset_permission' => [
            'user_id' => $user->id, 'expires_at' => now()->addSeconds($seconds)->timestamp,
        ]])->get('/user/profile'));
        $form = fn (string $main, string $type) => strstr(strstr($main, "account/change-$type"), '</form>', true);
        $open = '[data-section="settings"]\').click()';

        $main = $page(60);
        $this->assertStringContainsString('name="new_password"', $form($main, 'password'));
        $this->assertStringNotContainsString('name="current_password"', $form($main, 'password'));
        $this->assertStringContainsString('name="current_password"', $form($main, 'email'));
        $this->assertStringContainsString($open, $main);

        $main = $page(0);
        $this->assertStringContainsString('name="current_password"', $form($main, 'password'));
        $this->assertStringNotContainsString($open, $main);
    }

    public function test_an_account_change_ends_with_its_message(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        $changes = [
            ['email', ['new_email' => 'changed@example.com', 'new_email_confirmation' => 'changed@example.com'], 'Email successfully changed and verified!'],
            ['password', ['new_password' => 'password2', 'new_password_confirmation' => 'password2'], 'Password successfully changed and verified!'],
        ];
        foreach ($changes as [$type, $fields, $message]) {
            $this->post("/account/change-$type", $fields + ['current_password' => 'password'])->assertRedirect('/account/verify');
            $steps = $type === 'email' ? ['A new verification code was sent to your new email.', $message] : [$message];
            foreach ($steps as $shown) {
                preg_match('/code is: (\d{6})/', Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage()->getTextBody(), $code);
                $this->assertShownOnce($shown, $this->from('/account/verify')->followingRedirects()->post('/account/verify', ['code' => $code[1]]));
            }
        }
        $this->assertSame('changed@example.com', $user->fresh()->email);
    }

    public function test_every_message_shows_once(): void
    {
        $this->actingAs($this->user());
        $this->assertShownOnce('No pending account changes found.', $this->followingRedirects()->get('/account/verify'));
        $this->assertShownOnce('The new email confirmation field must match new email.', $this->from('/user/profile')->followingRedirects()
            ->post('/account/change-email', ['new_email' => 'a@example.com', 'new_email_confirmation' => 'b@example.com', 'current_password' => 'x']));

        $errors = (new ViewErrorBag)->put('default', new MessageBag(['a' => 'Same text', 'b' => self::HOSTILE . 1]));
        $page = $this->withSession(['status' => 'All good', 'success' => 'All good', 'error' => 'Same text', 'errors' => $errors,
            '_old_input' => ['bio' => self::HOSTILE . 2, 'location' => self::HOSTILE . 3, 'current_password' => 'my-secret']])->get('/user/profile');
        foreach (['role="status">All good' => 'All good', 'role="alert">' => 'Same text', '<p>' => self::HOSTILE . 1, 'name="bio"' => self::HOSTILE . 2, 'value="' => self::HOSTILE . 3] as $tag => $text) {
            $this->assertShownOnce($text, $page->assertSee($tag, false));
        }
        $page->assertDontSee(self::HOSTILE, false)->assertDontSee('my-secret');
    }

    public function test_only_the_owner_gets_the_forms_and_private_data(): void
    {
        $viewer = $this->user2fa();
        $other = tap($this->user())->update(['steam_id' => null]); // without a profile
        MarketTransaction::create(['market_item_id' => 1, 'buyer_id' => $viewer->id, 'seller_id' => $other->id, 'price' => 5, 'status' => 'completed']);
        $url = '/profile/' . rawurlencode($other->username);
        $private = ['id="edit"', 'id="settings"', '<form', 'viewer@', 'v*****r@', 'second@', 'Aaaaaaaaaa', $other->email];

        $guest = $this->main($this->get($url)->assertSeeInOrder(['No profile code', 'Not linked', 'No location set', 'No bio yet']));
        $seen = $this->main($this->actingAs($viewer)->get($url));
        foreach ($private as $text) {
            $this->assertStringNotContainsString($text, $guest);
            $this->assertStringNotContainsString($text, $seen);
        }
        foreach (['Report user', 'Rate this seller', 'average-rating', route('user.message', $other->id)] as $text) {
            $this->assertStringNotContainsString($text, $guest);
            $this->assertStringContainsString($text, $seen);
        }

        $own = $this->main($this->get('/user/profile')->assertSeeInOrder(['View profile', 'Edit profile', 'Account settings']));
        foreach (['id="edit"', 'id="settings"', 'v*****r@example.com', 's*****d@example.com', 'Aaaaaaaaaa-1111111111'] as $text) {
            $this->assertStringContainsString($text, $own);
        }
        foreach (['viewer@', 'second@', 'Rate this seller', 'Report user'] as $text) {
            $this->assertStringNotContainsString($text, $own);
        }
    }

    public function test_emails_are_masked(): void
    {
        foreach (['j@example.com' => 'j*****@example.com', 'élodie@example.com' => 'é*****e@example.com', '<b>x@example.com' => '<*****x@example.com', '' => '***'] as $email => $masked) {
            $this->blade('<x-masked-email :email="$email" />', ['email' => $email ?: null])->assertSee('<strong>' . e($masked) . '</strong>', false);
        }
    }
}
