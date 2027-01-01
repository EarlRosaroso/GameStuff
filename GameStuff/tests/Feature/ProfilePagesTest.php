<?php

namespace Tests\Feature;

use App\Models\MarketTransaction;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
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
                preg_match('/^(\d{6})$/m', Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage()->getTextBody(), $code);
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

    public function test_the_owner_can_remove_the_picture(): void
    {
        Storage::fake('public');
        [$user, $other] = [$this->user(), $this->user()];
        foreach ([[$user, 'mine'], [$other, 'theirs']] as [$owner, $name]) {
            Storage::disk('public')->put("profile-pictures/$name.png", $name);
            $owner->profile()->create(['profile_code' => $name, 'profile_picture' => "profile-pictures/$name.png", 'bio' => 'My bio', 'location' => 'Manila']);
        }
        $url = '/user/profile/picture';
        $remove = fn () => $this->actingAs($user->fresh())->followingRedirects()->delete($url, ['user_id' => $other->id, 'profile_picture' => 'profile-pictures/theirs.png']);
        $letter = '/avatar" aria-hidden="true">\s*' . preg_quote(mb_strtoupper(mb_substr($user->username, 0, 1)), '/') . '\s*<\/span>/';

        $this->delete($url)->assertRedirect('/login');
        $this->actingAs($user)->get($url)->assertNotFound();
        Storage::disk('public')->assertExists('profile-pictures/mine.png');
        $this->get("/profile/$other->username")->assertSee('theirs.png')->assertDontSee('Remove picture');
        $main = $this->main($this->get('/user/profile'));
        $this->assertDoesNotMatchRegularExpression($letter, $main);
        $this->assertMatchesRegularExpression('/<form[^>]+action="' . preg_quote(route('user.profile.remove-picture'), '/') . '">\s*<input[^>]+name="_token"[^>]*>\s*<input[^>]+name="_method" value="DELETE">/', $main);
        $this->assertStringContainsString("getElementById('removePictureModal')", $main);
        $this->assertStringContainsString('<dialog id="removePictureModal"', $main);

        $page = $remove()->assertDontSee('mine.png')->assertDontSee('Remove picture');
        $this->assertShownOnce('Your profile picture was removed.', $page);
        $this->assertMatchesRegularExpression($letter, $this->main($page));
        Storage::disk('public')->assertMissing('profile-pictures/mine.png');
        Storage::disk('public')->assertExists('profile-pictures/theirs.png');
        $this->assertSame([null, 'My bio', 'Manila'], array_values($user->fresh()->profile->only('profile_picture', 'bio', 'location')));
        $this->assertSame('profile-pictures/theirs.png', $other->fresh()->profile->profile_picture);

        $this->assertShownOnce('You have no profile picture to remove.', $remove());

        $user->fresh()->profile->update(['profile_picture' => 'profile-pictures/gone.png']); // the file is already missing
        $this->assertShownOnce('Your profile picture was removed.', $remove());
        $this->assertNull($user->fresh()->profile->profile_picture);
    }

    public function test_an_owner_without_a_profile_has_no_picture_to_remove(): void
    {
        $user = $this->user();
        foreach (['/user/profile', "/profile/$user->username"] as $url) {
            $this->assertStringNotContainsString('Remove picture', $this->main($this->actingAs($user)->get($url)));
        }
    }

    public function test_a_failed_save_keeps_the_picture_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile-pictures/mine.png', 'x');
        $user = $this->user();
        $user->profile()->create(['profile_code' => 'A1', 'profile_picture' => 'profile-pictures/mine.png']);
        Profile::saving(fn () => throw new \RuntimeException('The save failed'));

        $this->actingAs($user)->delete('/user/profile/picture')->assertStatus(500);
        Storage::disk('public')->assertExists('profile-pictures/mine.png');
    }

    public function test_a_picture_file_that_cannot_be_deleted_is_logged(): void
    {
        Storage::shouldReceive('disk->delete')->once()->with('profile-pictures/locked.png')->andReturn(false);
        Log::spy();
        $user = $this->user();
        $user->profile()->create(['profile_code' => 'A1', 'profile_picture' => 'profile-pictures/locked.png']);

        $this->actingAs($user)->delete('/user/profile/picture')->assertRedirect('/user/profile');
        $this->assertNull($user->fresh()->profile->profile_picture);
        Log::shouldHaveReceived('error')->once()->withArgs(fn ($message, $context) => $context === ['path' => 'profile-pictures/locked.png']);
    }

    public function test_emails_are_masked(): void
    {
        foreach (['j@example.com' => 'j*****@example.com', 'élodie@example.com' => 'é*****e@example.com', '<b>x@example.com' => '<*****x@example.com', '' => '***'] as $email => $masked) {
            $this->blade('<x-masked-email :email="$email" />', ['email' => $email ?: null])->assertSee('<strong>' . e($masked) . '</strong>', false);
        }
    }

    public function test_a_profile_lists_only_what_is_on_sale(): void
    {
        $seller = $this->user();
        $past = ['trade_locked_until' => now()->subDay()];
        $market = fn (string $name, array $change = [], $owner = null) => $this->marketItem($owner ?? $seller, 10)->update($change + $past + ['name' => $name]);
        $auction = fn (string $name, array $change = []) => $this->auction($seller, $change + $past + ['name' => $name]);

        $this->get("/profile/{$seller->username}")->assertOk()->assertSee('No items listed')->assertSee('id="guestLoginModal"', false);

        $market('Shown market');
        $auction('Shown auction');
        $market('Hidden sold', ['is_sold' => true]);
        $market('Hidden trading', ['bot_status' => 'trading']);
        $market('Hidden locked', ['trade_locked_until' => now()->addDay()]);
        $market('Hidden stranger', [], $this->user());
        $this->marketItem($seller, 10)->forceFill($past + ['name' => 'Hidden taken down', 'takedown_reason' => 'x'])->save();
        $auction('Hidden ended', ['end_time' => now()->subMinute()]);
        $auction('Hidden closed', ['listing_status' => 0]);
        $auction('Hidden locked auction', ['trade_locked_until' => now()->addDay()]);

        foreach ([null, $seller] as $viewer) {
            $viewer && $this->actingAs($viewer);
            $this->get("/profile/{$seller->username}")->assertOk()->assertSeeInOrder(['Shown market', 'Shown auction'])
                ->assertDontSee('Hidden')->assertDontSee('No items listed');
        }
        $this->get('/user/profile')->assertOk()->assertSee('Shown market')->assertSee('Shown auction')->assertDontSee('Hidden');
    }
}
