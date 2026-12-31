<?php

namespace Tests\Feature;

use App\Models\AuctionItem;
use App\Models\BlockedUser;
use App\Models\MarketItem;
use App\Models\Message;
use App\Models\Report;
use App\Services\ChatServer;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

class AccessControlTest extends CoinTestCase
{
    /** Data of the events sent to the chat server */
    private function emitted(string $event): array
    {
        return Http::recorded(fn ($request) => str_ends_with($request->url(), ":3000/{$event}")
            && $request->hasHeader('X-Internal-Token', 'test-internal-token'))
            ->map(fn ($pair) => $pair[0]->data())->values()->all();
    }

    private function listing(array $extra = []): array
    {
        return $extra + [
            'steam_asset_id' => '11', 'classid' => '22', 'instanceid' => '0', 'name' => 'AK-47', 'icon_url' => 'icon',
            'appid' => '730', 'contextid' => '2', 'rarity' => 'Rifle', 'tags' => '', 'lore' => '', 'raw_metadata' => '{}',
        ];
    }

    public function test_bot_routes_need_the_internal_token(): void
    {
        $seller = $this->user();
        $this->marketItem($seller, 40);
        $this->auction($seller);

        $calls = [
            ['GET', '/api/bot/item-by-assetid/1'],
            ['GET', '/api/bot/item-by-class/2/3'],
            ['POST', '/api/bot/update-status'],
            ['GET', '/api/auction-bot/item-by-assetid/1'],
            ['GET', '/api/auction-bot/item-by-class/2/3'],
            ['POST', '/api/auction-bot/update-status-auction'],
        ];

        foreach ($calls as [$method, $uri]) {
            $this->json($method, $uri)->assertUnauthorized();
            $this->json($method, $uri, [], ['X-Internal-Token' => 'wrong'])->assertUnauthorized();
        }

        $this->getJson('/api/bot/item-by-assetid/1', ['X-Internal-Token' => 'test-internal-token'])->assertOk();
        $this->getJson('/api/auction-bot/item-by-class/2/3', ['X-Internal-Token' => 'test-internal-token'])->assertOk();

        // Without a configured token nothing matches, not even an empty header
        foreach (['', null] as $empty) {
            config(['services.internal.token' => $empty]);
            foreach ($calls as [$method, $uri]) {
                $this->json($method, $uri)->assertUnauthorized();
                $this->json($method, $uri, [], ['X-Internal-Token' => ''])->assertUnauthorized();
            }
        }
    }

    public function test_pages_can_still_poll_the_trade_status_and_nothing_more(): void
    {
        $seller = $this->user();

        $this->getJson('/api/steam/trade-status/db/' . $this->marketItem($seller, 40)->id)
            ->assertOk()->assertExactJson(['status' => 'accepted']);
        $this->getJson('/api/auction-bot/trade-status/db/' . $this->auction($seller)->id)
            ->assertOk()->assertExactJson(['status' => 'accepted']);
    }

    public function test_page_polling_does_not_use_up_the_requests_of_the_bots(): void
    {
        $seller = $this->user();
        [$item, $auction] = [$this->marketItem($seller, 40), $this->auction($seller)];

        foreach ([
            ["/api/steam/trade-status/db/{$item->id}", '/api/bot/item-by-assetid/1', '/api/bot/update-status', $item],
            ["/api/auction-bot/trade-status/db/{$auction->id}", '/api/auction-bot/item-by-assetid/1', '/api/auction-bot/update-status-auction', $auction],
        ] as [$poll, $lookup, $report, $listing]) {
            Cache::flush(); // both routes share one limit
            config(['services.internal.token' => 'test-internal-token']);

            for ($i = 0; $i < 60; $i++) {
                $this->getJson($poll)->assertOk();
            }
            $this->getJson($poll)->assertStatus(429);

            $this->getJson($lookup, ['X-Internal-Token' => 'test-internal-token'])->assertOk();
            $this->botPost($report, ['id' => $listing->id, 'type' => 'return'])->assertOk();
            $this->assertSame('returned', $listing->fresh()->bot_status);

            $this->getJson($lookup)->assertStatus(429);
            $this->getJson($lookup, ['X-Internal-Token' => 'wrong'])->assertStatus(429);
            foreach (['', null] as $empty) {
                config(['services.internal.token' => $empty]);
                $this->getJson($lookup)->assertStatus(429);
                $this->getJson($lookup, ['X-Internal-Token' => ''])->assertStatus(429);
            }
        }
    }

    public function test_offers_carry_the_token_and_the_deposit_is_set_by_the_server(): void
    {
        $user = $this->user();
        $forged = [
            'user_id' => $this->user()->id, 'steam_id' => 'someone-else', 'bot_status' => 'holding', 'is_sold' => 1,
            'trade_locked_until' => '2020-01-01', 'listing_status' => 1, 'processing' => 1,
        ];

        $this->actingAs($user)->postJson('/steam/items/store', $this->listing($forged + ['price' => '40']))
            ->assertOk()->assertJson(['success' => true, 'trade' => ['success' => true]]);
        $this->postJson('/auction/items/store', $this->listing($forged + [
            'steam_asset_id' => '12', 'starting_bid' => '10', 'buyout_price' => '', 'end_time' => now()->addDays(8)->toDateTimeString(),
        ]))->assertOk()->assertJson(['success' => true, 'trade' => ['success' => true]]);

        foreach ([MarketItem::where('user_id', $user->id), AuctionItem::where('user_id', $user->id)] as $query) {
            $item = $query->sole();
            $this->assertSame(['pending', false, null], [$item->bot_status, $item->is_sold, $item->trade_locked_until]);
        }
        $this->assertEquals([0, 0], [$item->listing_status, $item->processing]);

        $offers = Http::recorded(fn ($request) => str_ends_with($request->url(), '/send-offer'));
        $this->assertCount(2, $offers);
        foreach ($offers as [$request]) {
            $this->assertSame($user->steam_id, $request['steam_id']);
            $this->assertTrue($request->hasHeader('X-Internal-Token', 'test-internal-token'));
        }
    }

    public function test_listing_needs_a_linked_steam_account_and_valid_fields(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        foreach ([null, 0, -5, 1.5, 'free'] as $price) {
            $this->postJson('/steam/items/store', $this->listing(['price' => $price]))->assertJsonValidationErrors('price');
        }
        $this->postJson('/steam/items/store', ['price' => 5])
            ->assertJsonValidationErrors(['steam_asset_id', 'classid', 'instanceid', 'name', 'appid', 'contextid']);

        $user->update(['steam_id' => null]);
        $auction = ['starting_bid' => 10, 'end_time' => now()->addDays(8)->toDateTimeString(), 'steam_id' => 'x'];
        $this->postJson('/steam/items/store', $this->listing(['price' => 5, 'steam_id' => 'x']))->assertForbidden();
        $this->postJson('/auction/items/store', $this->listing($auction))->assertForbidden();

        $this->assertSame(0, MarketItem::where('user_id', $user->id)->count() + AuctionItem::where('user_id', $user->id)->count());
        Http::assertNothingSent();
    }

    public function test_pending_item_lists_are_gone(): void
    {
        $this->actingAs($this->user());
        $this->get('/bot/pending-items')->assertRedirect(route('user.dashboard')); // the fallback route
        $this->getJson('/api/auction-items/pending')->assertRedirect(route('user.dashboard'));
    }

    public function test_messages_are_sent_as_the_logged_in_user_and_delivered_by_the_server(): void
    {
        [$ann, $bob, $eve] = [$this->user(), $this->user(), $this->user()];

        $this->actingAs($eve)->postJson('/messages/store', [
            'sender_id' => $ann->id, 'receiver_id' => $bob->id, 'message' => 'hi',
        ])->assertOk();

        $this->assertSame($eve->id, Message::where('receiver_id', $bob->id)->sole()->sender_id);
        $this->assertSame([[
            'senderId' => $eve->id, 'senderUsername' => $eve->username, 'receiverId' => $bob->id, 'message' => 'hi',
        ]], $this->emitted('emit-chat-message'));
    }

    public function test_blocked_and_muted_users_cannot_send_messages(): void
    {
        [$ann, $bob, $muted] = [$this->user(), $this->user(), $this->user()];
        BlockedUser::create(['user_id' => $bob->id, 'blocked_id' => $ann->id, 'active' => 1]);
        $muted->forceFill(['is_muted' => 1])->save();

        // Neither the blocked user nor the one who blocked
        foreach ([[$ann, $bob], [$bob, $ann], [$muted, $bob]] as [$sender, $receiver]) {
            $this->actingAs($sender)->postJson('/messages/store', ['receiver_id' => $receiver->id, 'message' => 'hi'])->assertForbidden();
        }

        $this->assertSame(0, Message::whereIn('sender_id', [$ann->id, $bob->id, $muted->id])->count());
        $this->assertSame([], $this->emitted('emit-chat-message'));
    }

    public function test_messages_have_a_limit_per_user(): void
    {
        [$ann, $bob] = [$this->user(), $this->user()];
        $send = fn ($from, $to) => $this->actingAs($from)->postJson('/messages/store', ['receiver_id' => $to->id, 'message' => 'hi']);
        $sent = fn () => Message::where('sender_id', $ann->id)->count();

        Cache::put('chat-server-down', true); // the test app would send the events of all earlier requests again each time
        $this->freezeTime();
        for ($i = 0; $i < 30; $i++) {
            $send($ann, $bob)->assertOk();
        }
        $send($ann, $bob)->assertStatus(429)->assertHeader('Retry-After', 60)->assertHeader('X-RateLimit-Limit', 30)
            ->assertExactJson(['success' => false, 'error' => 'You are sending messages too fast. Please wait a minute and try again.']);
        $this->assertSame(30, $sent());

        // Neither the other actions nor the other users are limited
        $this->postJson('/user/rate')->assertStatus(422);
        $this->postJson('/reports')->assertStatus(422);
        $send($bob, $ann)->assertOk();

        $this->travel(61)->seconds();
        $send($ann, $bob)->assertOk();
        $this->assertSame(31, $sent());
    }

    public function test_only_the_receiver_can_mark_messages_as_seen(): void
    {
        [$ann, $bob, $eve] = [$this->user(), $this->user(), $this->user()];
        $message = Message::create(['sender_id' => $ann->id, 'receiver_id' => $bob->id, 'message' => 'hi']);

        $this->actingAs($eve)->postJson('/messages/mark-seen', ['userId' => $bob->id, 'otherUserId' => $ann->id])->assertOk();
        $this->assertNull($message->fresh()->seen_at);

        $this->actingAs($bob)->postJson('/messages/mark-seen', ['otherUserId' => $ann->id])->assertOk();
        $this->assertNotNull($message->fresh()->seen_at);

        // Unique, because the one application of a test repeats earlier after-response work with each request
        $seenBy = array_unique(array_column($this->emitted('emit-chat-seen'), 'seenBy'));
        $this->assertSame([$eve->id, $bob->id], array_values($seenBy));
    }

    public function test_chat_token_is_for_the_logged_in_user(): void
    {
        $this->getJson('/chat-token')->assertUnauthorized();

        $user = $this->user();
        $token = $this->actingAs($user)->getJson('/chat-token?id=1')->assertOk()->json('token');
        $claims = json_decode(base64_decode(strtr(explode('.', $token)[0], '-_', '+/')), true);

        $this->assertSame([$user->id, $user->username], [$claims['id'], $claims['username']]);
        $this->assertEqualsWithDelta(time() + 300, $claims['exp'], 5);

        config(['services.internal.token' => null]);
        $this->getJson('/chat-token')->assertOk()->assertExactJson(['token' => null]);
    }

    public function test_pages_do_not_expose_the_private_data_of_other_users(): void
    {
        [$seller, $bidder, $viewer] = [$this->user(), $this->user(100), $this->user()];
        $item = $this->auction($seller);
        $this->bid($bidder, $item, 20)->assertOk();

        $pages = [
            $this->actingAs($viewer)->get("/auction/{$item->id}")->assertOk()->assertSee('connectChat()', false),
            $this->get("/user/{$seller->id}/message")->assertOk()->assertSee('connectChat()', false),
        ];

        foreach ($pages as $page) {
            foreach ([$seller, $bidder] as $user) {
                $page->assertDontSee($user->email, false)->assertDontSee($user->steam_id, false);
            }
        }
    }

    public function test_a_bid_is_announced_after_it_is_saved_and_answered(): void
    {
        [$seller, $a] = [$this->user(), $this->user(100)];
        $item = $this->auction($seller);
        $level = DB::transactionLevel();
        $levels = [];

        Http::swap(new Factory());
        Http::fake(function () use (&$levels) {
            $levels[] = DB::transactionLevel();
            return Http::response('OK');
        });

        $answered = false;
        Event::listen(RequestHandled::class, function () use (&$answered, &$levels) {
            $answered = true;
            $this->assertSame([], $levels);
        });

        $this->bid($a, $item, 5)->assertStatus(422); // refused: nobody hears about it
        $this->assertSame([], $levels);

        $response = $this->bid($a, $item, 20)->assertOk();

        $this->assertTrue($answered);
        // Tells the browser that the answer is complete while the events are still being sent
        $response->assertHeader('Content-Length', strlen($response->getContent()));
        $this->assertSame([$level, $level], $levels); // seller notification and bid update, both after the commit
        $urls = Http::recorded()->map(fn ($pair) => basename($pair[0]->url()))->all();
        $this->assertSame(['emit-auction', 'emit-bid'], $urls);
        $this->assertCount(1, $this->emitted('emit-bid'));
        $this->assertSame(
            ['auctionId' => $item->id, 'newBid' => 20, 'bidderName' => $a->username],
            array_slice($this->emitted('emit-bid')[0], 0, 3)
        );
    }

    public function test_events_of_a_failed_transaction_are_not_sent(): void
    {
        rescue(fn () => DB::transaction(function () {
            ChatServer::emit('emit-bid', []);
            throw new \Exception();
        }), report: false);
        $this->app->terminate();
        Http::assertNothingSent();

        ChatServer::emit('emit-bid', []);
        $this->app->terminate();
        Http::assertSentCount(1);
    }

    public function test_console_commands_send_their_events(): void
    {
        [$seller, $a] = [$this->user(), $this->user(100)];
        $item = $this->auction($seller);
        $this->bid($a, $item, 20)->assertOk();
        $item->fresh()->update(['end_time' => now()->subMinute()]);
        $this->fakeServers();

        // The same two steps as the artisan file
        $kernel = $this->app->make(Kernel::class);
        $status = $kernel->handle($input = new ArrayInput(['command' => 'app:close-expired-auctions']), new NullOutput());
        $this->assertSame([], $this->emitted('emit-auction-finished'));
        $kernel->terminate($input, $status);

        $this->assertSame([['auctionId' => $item->id]], $this->emitted('emit-auction-finished'));
        $this->assertContains($a->id, array_column($this->emitted('emit-auction'), 'userId'));
    }

    public function test_a_stopped_or_broken_chat_server_does_not_fail_requests(): void
    {
        [$seller, $a, $b] = [$this->user(), $this->user(100), $this->user(100)];

        foreach ([
            fn () => throw new ConnectionException('cURL error 7: Connection refused'),
            fn () => Http::response(['error' => 'Unauthorized'], 401),
        ] as $chat) {
            Http::swap(new Factory());
            Http::fake(['localhost:3000/*' => $chat]);
            cache()->flush();

            $item = $this->auction($seller, ['buyout_price' => 80]);
            $this->bid($a, $item, 20)->assertOk();
            $this->bid($b, $item, 80)->assertOk()->assertJson(['closed' => true]);
            $this->actingAs($a)->postJson('/messages/store', ['receiver_id' => $b->id, 'message' => 'hi'])->assertOk();

            $this->assertCoins($a, 100, 0);
            $this->assertCoins($b, 20, 80);
            $item->fresh()->update(['listing_status' => 0]);
            $b->fresh()->releaseCoins(80);
        }

        $this->assertSame(2, Message::where('receiver_id', $b->id)->count());
    }

    public function test_only_admins_can_resolve_reports(): void
    {
        $user = $this->user();
        $report = Report::create(['user_id' => $user->id, 'type' => 'bugs', 'description' => 'x', 'status' => 0]);

        $this->actingAs($user)->post("/reports/{$report->id}/resolve")->assertForbidden();
        $this->post("/{$report->id}/resolve")->assertStatus(405); // only the GET fallback is left there
        $this->assertEquals(0, $report->fresh()->status);

        $this->actingAs($this->admin())->post("/reports/{$report->id}/resolve")->assertSessionHas('success');
        $this->assertEquals(1, $report->fresh()->status);
    }

    public function test_only_admins_can_open_report_images(): void
    {
        Storage::fake('local');
        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
        Storage::disk('local')->put('reports/proof.gif', $gif);
        $user = $this->user();
        $image = fn (?string $path) => route('admin.reports.image', Report::create([
            'user_id' => $user->id, 'type' => 'bugs', 'description' => 'x', 'image_url' => $path, 'status' => 0,
        ])->id);
        $url = $image('reports/proof.gif');

        $this->get($url)->assertRedirect('/login');
        $this->actingAs($user)->get($url)->assertForbidden(); // also the one who sent it
        $this->actingAs($this->user())->get($url)->assertForbidden();

        $answer = $this->actingAs($this->admin())->get($url)->assertOk()
            ->assertHeader('Content-Type', 'image/gif')->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', 'sandbox');
        $this->assertSame($gif, $answer->getContent());
        foreach (['private', 'no-store'] as $directive) {
            $this->assertTrue($answer->headers->hasCacheControlDirective($directive), $directive);
        }

        $this->get($image(null))->assertNotFound();
        $this->get($image('reports/gone.gif'))->assertNotFound();
    }

    public function test_bids_need_a_csrf_token(): void
    {
        [$seller, $a] = [$this->user(), $this->user(100)];
        $item = $this->auction($seller);
        $this->app['env'] = 'production'; // the CSRF check is skipped while testing

        $this->bid($a, $item, 20)->assertStatus(419);
        $this->assertCoins($a, 100, 0);

        $this->withSession(['_token' => 'abc'])->actingAs($a)
            ->postJson("/auction/{$item->id}/bid", ['amount' => 20], ['X-CSRF-TOKEN' => 'abc'])->assertOk();
    }

    public function test_the_gmail_test_route_is_gone(): void
    {
        $this->actingAs($this->user())->get('/test-gmail-2fa')->assertRedirect(route('user.dashboard'));
    }

    public function test_the_xendit_demo_pages_and_webhook_are_gone(): void
    {
        $this->actingAs($this->user());

        foreach (['checkout/blade', 'invoice/template', 'invoice/generate', 'invoice/download'] as $page) {
            $this->get("/xendivel/{$page}")->assertRedirect(route('user.dashboard')); // the fallback route
        }
        foreach (['/pay-with-card', '/pay-with-card-email-invoice', '/pay-via-ewallet', '/xendit/webhook'] as $uri) {
            $this->post($uri, [], ['x-callback-token' => ''])->assertStatus(405); // only the GET fallback is left there
        }
    }
}
