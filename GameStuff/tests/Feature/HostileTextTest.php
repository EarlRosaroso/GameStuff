<?php

namespace Tests\Feature;

use App\Models\AuctionBid;
use App\Models\AuctionTransaction;
use App\Models\CashOutRequest;
use App\Models\MarketTransaction;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Report;
use App\Models\TopUp;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

class HostileTextTest extends CoinTestCase
{
    private const HOSTILE = '"><img src=x onerror=alert(1)>\'-alert(1)-\'</script><script>alert(1)</script>\\';

    private function hostileUser(): User
    {
        $user = $this->user(100);
        $user->update(['username' => self::HOSTILE . $user->id]);
        $user->profile()->create(['profile_code' => $user->id, 'bio' => self::HOSTILE, 'location' => self::HOSTILE]);

        return $user->fresh();
    }

    private function assertHarmless(TestResponse $page, string $name): void
    {
        $this->assertSame(200, $page->status(), $name);
        $html = $page->getContent();

        // Booleans, because PHPUnit would print the whole page
        foreach (['<img src=x', '<script>alert(1)', "'-alert(1)-'"] as $raw) {
            $this->assertFalse(str_contains($html, $raw), "{$name} contains {$raw}");
        }
        $this->assertSame(1, preg_match('/(&lt;|\\\\u003C)img src=x/', $html), "{$name} does not show the text");

        // The JavaScript of a page may only use the helper after loading it
        if ($used = strpos($html, 'escapeHtml(')) {
            $loaded = strpos($html, 'js/escape-html.js');
            $this->assertTrue($loaded && $loaded < $used, "{$name} does not load escape-html.js in time");
        }
    }

    public function test_pages_show_hostile_text_escaped(): void
    {
        $hostile = $this->hostileUser();
        $user = $this->user(100);
        $admin = $this->admin();

        $item = ['name' => self::HOSTILE, 'icon_url' => self::HOSTILE, 'rarity' => self::HOSTILE, 'tags' => self::HOSTILE, 'lore' => self::HOSTILE,
            'trade_locked_until' => now()->subDay()];
        $market = $this->marketItem($hostile, 40);
        $market->update($item);
        $auction = $this->auction($hostile, $item);
        AuctionBid::create(['auction_item_id' => $auction->id, 'user_id' => $hostile->id, 'amount' => 20]);
        Message::create(['sender_id' => $hostile->id, 'receiver_id' => $user->id, 'message' => self::HOSTILE]);
        Report::create(['user_id' => $hostile->id, 'reported_user_id' => $hostile->id, 'type' => self::HOSTILE, 'description' => self::HOSTILE, 'status' => 0]);
        MarketTransaction::create(['market_item_id' => $market->id, 'buyer_id' => $user->id, 'seller_id' => $hostile->id, 'price' => 1, 'status' => 'completed']);
        AuctionTransaction::create(['auction_item_id' => $auction->id, 'buyer_id' => $user->id, 'seller_id' => $hostile->id, 'price' => 1, 'status' => 'completed']);
        TopUp::create(['user_id' => $hostile->id, 'amount' => 100, 'gs_coins' => 100, 'payment_method' => self::HOSTILE, 'status' => 'completed']);
        CashOutRequest::create(['user_id' => $hostile->id, 'amount' => 100, 'gcash_number' => '09123456789', 'status' => 'pending']);
        foreach ([$user, $admin] as $receiver) {
            foreach (['system', 'user_report', 'cashout_request', 'message', 'listing_taken_down', 'auction_cancelled', 'auction_ending'] as $type) {
                Notification::create(['user_id' => $receiver->id, 'type' => $type, 'is_read' => false,
                    'data' => ['message' => self::HOSTILE, 'from_id' => $hostile->id, 'link' => 'javascript:alert(1)']]);
            }
        }
        $hostile->update(['is_muted' => 1, 'mute_reason' => self::HOSTILE]);
        $ids = ['assetid' => self::HOSTILE, 'classid' => self::HOSTILE, 'instanceid' => self::HOSTILE];
        Http::fake(['steamcommunity.com/inventory/*' => Http::response(['success' => 1, 'assets' => [$ids],
            'descriptions' => [$ids + ['tradable' => 1, 'market_name' => self::HOSTILE, 'icon_url' => self::HOSTILE, 'type' => self::HOSTILE]]])]);

        $this->assertHarmless($this->get('/'), 'guest dashboard');

        $pages = [
            [$user, [
                '/user/dashboard', "/user/{$hostile->id}/message", '/notifications', '/user/auction-history', '/market/history',
                "/auction/{$auction->id}", '/item/730/2/3/1', '/auction-item/730/2/3/1',
                "/reports/create/user?reported_user_id={$hostile->id}",
            ]],
            [$hostile, ['/market-listings', '/user/auction-listings', '/user/profile']],
            [$admin, [
                '/admin/accounts', '/admin/reports', '/system-announcements', '/admin/gamestuff-inventory', '/bot-inventory',
                '/admin/user-transactions', '/admin/user-transactions?type=auction', '/view-topup-reports', '/view-topup-stats',
                '/admin/cashouts', '/notifications',
            ]],
        ];
        foreach ($pages as [$viewer, $uris]) {
            foreach ($uris as $uri) {
                $this->assertHarmless($this->actingAs($viewer->fresh())->get($uri), $uri);
            }
        }

        foreach (['market' => $market, 'auction' => $auction] as $type => $listing) {
            $this->actingAs($admin)->post(route('admin.listings.take-down', [$type, $listing->id]), ['takedown_reason' => self::HOSTILE])->assertSessionHas('success');
        }
        foreach ([[$admin, '/admin/gamestuff-inventory'], [$hostile, '/market-listings'], [$hostile, '/user/auction-listings'], [$hostile, '/notifications'], [$user, "/auction/{$auction->id}"]] as [$viewer, $uri]) {
            $this->assertHarmless($this->actingAs($viewer->fresh())->get($uri), "{$uri} after a takedown");
        }

        // A slash in the name never reaches the public profile
        $hostile->update(['username' => str_replace('/', '', $hostile->username)]);
        $this->assertHarmless($this->actingAs($user)->get('/profile/' . rawurlencode($hostile->username)), 'public profile');

        $this->actingAs($user)->get('/notifications')
            ->assertDontSee('javascript:alert(1)')->assertSee("/user/{$hostile->id}/message");

        // Pages without that text still need the helper
        foreach ([[$user, '/topup'], [$admin, '/admin/dashboard']] as [$viewer, $uri]) {
            $this->actingAs($viewer->fresh())->get($uri)->assertOk()->assertSeeInOrder(['js/escape-html.js', 'escapeHtml('], false);
        }
    }

    public function test_normal_names_are_not_escaped_twice(): void
    {
        $seller = $this->user();
        $seller->update(['username' => "Tom & Jerry's"]);
        $this->marketItem($seller, 40)->update(['trade_locked_until' => now()->subDay()]);

        $this->actingAs($this->user())->get('/user/dashboard')->assertSee("Tom & Jerry's")->assertDontSee('&amp;amp;', false);

        Report::create(['user_id' => $seller->id, 'type' => 'bugs', 'description' => "Tom & Jerry's", 'status' => 0]);
        $this->actingAs($this->admin())->get('/admin/reports')
            ->assertSee('data-description="Tom &amp; Jerry&#039;s"', false)->assertDontSee('&amp;amp;', false);

        // JSON for the pages stays plain text: they escape it
        $user = $this->user();
        Notification::create(['user_id' => $user->id, 'type' => 'system', 'is_read' => false, 'data' => ['message' => "Tom & Jerry's"]]);
        $this->actingAs($user)->getJson('/api/notifications')->assertJsonPath('0.message', "Tom & Jerry's");
    }

    public function test_the_winner_message_escapes_the_name(): void
    {
        $winner = $this->hostileUser();
        $auction = $this->auction($this->user(), ['highest_bidder_id' => $winner->id, 'current_bid' => 20, 'listing_status' => 0]);

        $this->assertSame(
            'Congratulations to <strong>' . e($winner->username) . '</strong> who won this item with a bid of 20 GSCoins!',
            $auction->winner_message
        );
    }

    public function test_new_usernames_cannot_contain_html(): void
    {
        $form = fn ($name) => ['username' => $name, 'email' => uniqid() . '@example.com', 'password' => 'password1', 'password_confirmation' => 'password1'];

        foreach (['<b>x</b>', 'a/b', 'a\\b'] as $name) {
            $this->post('/register', $form($name))->assertSessionHasErrors('username');
        }
        $this->post('/register', $form("Tom & Jerry's"))->assertSessionHasNoErrors()->assertRedirect('/register/verify');
    }

    public function test_uploads_cannot_be_served_as_a_web_page(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $user = $this->hostileUser();
        // Not UploadedFile::fake(): that guesses the type from the name instead of the content
        $files = []; // PHP deletes them when this test ends
        $upload = function ($name, $content) use (&$files) {
            fwrite($files[] = $file = tmpfile(), $content);

            return new UploadedFile(stream_get_meta_data($file)['uri'], $name, null, null, true);
        };
        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7') . '<script>alert(1)</script>';

        $this->actingAs($user)->post('/user/profile', ['profile_picture' => $upload('x.html', $gif)])
            ->assertRedirect('/user/profile')->assertSessionHasNoErrors();
        $this->assertStringEndsWith('.gif', $user->fresh()->profile->profile_picture);

        $svg = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
        $report = fn ($name, $content) => $this->post('/reports', [
            'type' => 'bugs', 'description' => 'x', 'image' => $upload($name, $content),
        ]);
        $report('x.svg', $svg)->assertSessionHasErrors('image');
        $report('x.gif', $gif)->assertSessionHasNoErrors();
    }

    public function test_logout_clears_the_session(): void
    {
        $this->actingAs($this->user())->withSession(['pending_change' => 'secret']);
        $this->get('/user/profile')->assertOk();
        [$id, $token] = [session()->getId(), session()->token()];

        $this->post('/logout')->assertRedirect('/')->assertSessionMissing('pending_change');

        $this->assertGuest();
        $this->assertNotSame($id, session()->getId());
        $this->assertNotSame($token, session()->token());
    }

    public function test_the_login_page_never_stores_the_password(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        preg_match_all('/(?:local|session)Storage\.setItem\([^)]*\)/', $html, $writes);
        $this->assertSame(["localStorage.setItem('rememberedEmail', email)"], $writes[0]);
        $this->assertStringContainsString("localStorage.removeItem('rememberedPassword')", $html);

        $user = $this->user();
        $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => 'on'])
            ->assertCookie(auth()->guard()->getRecallerName());
    }
}
