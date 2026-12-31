<?php

namespace Tests\Feature;

use App\Models\AuctionBid;
use App\Models\AuctionItem;
use App\Models\AuctionTransaction;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

class AuctionCoinsTest extends CoinTestCase
{
    private function botReports(AuctionItem $item, ?string $status = null)
    {
        return $this->botPost('/api/auction-bot/update-status-auction', [
            'id' => $item->id, 'type' => 'buy', 'status_override' => $status,
        ]);
    }

    private function claim(User $winner, AuctionItem $item)
    {
        return $this->actingAs($winner->fresh())
            ->postJson("/auction/{$item->id}/receive", [], ['X-Requested-With' => 'XMLHttpRequest']);
    }

    private function notificationCount(AuctionItem $item, string $type): int
    {
        return Notification::where('type', $type)->get()
            ->filter(fn ($n) => json_decode($n->data, true)['item_id'] === $item->id)
            ->count();
    }

    public function test_outbid_returns_exactly_the_reserved_coins(): void
    {
        [$seller, $a, $b] = [$this->user(), $this->user(100), $this->user(100)];
        $item = $this->auction($seller);

        $this->bid($a, $item, 40)->assertOk()
            ->assertJson(['new_balance' => 60, 'gs_coins' => 60, 'locked_gscoins' => 40]);
        $this->assertCoins($a, 60, 40);

        $this->bid($b, $item, 50)->assertOk();
        $this->assertCoins($a, 100, 0);
        $this->assertCoins($b, 50, 50);
    }

    public function test_full_auction_conserves_coins_and_the_winner_pays_once(): void
    {
        [$seller, $a, $b, $c] = [$this->user(5), $this->user(100), $this->user(200), $this->user(300)];
        $item = $this->auction($seller);
        $total = $this->totalCoins();

        $this->bid($a, $item, 20)->assertOk();
        $this->bid($b, $item, 30)->assertOk();
        $this->bid($a, $item, 40)->assertOk();
        $this->bid($c, $item, 150)->assertOk();
        $this->assertSame($total, $this->totalCoins());

        $item->closeAuction();
        $this->assertSame($total, $this->totalCoins());
        $this->assertCoins($c, 150, 150);

        $this->claim($c, $item)->assertOk();
        $this->botReports($item)->assertOk();
        $this->botReports($item)->assertOk(); // the bot may report twice

        $this->assertCoins($seller, 155, 0);
        $this->assertCoins($a, 100, 0);
        $this->assertCoins($b, 200, 0);
        $this->assertCoins($c, 150, 0);
        $this->assertSame($total, $this->totalCoins());
        $this->assertSame('delivered', $item->fresh()->bot_status);
        $this->assertTrue($item->fresh()->is_sold);
        $this->assertSame(['completed'], AuctionTransaction::where('auction_item_id', $item->id)->pluck('status')->all());
    }

    public function test_raising_your_own_bid_only_reserves_the_new_amount(): void
    {
        [$seller, $a] = [$this->user(), $this->user(100)];
        $item = $this->auction($seller);

        $this->bid($a, $item, 60)->assertOk();
        $this->bid($a, $item, 100)->assertOk();
        $this->assertCoins($a, 0, 100);

        $this->bid($a, $item, 101)->assertStatus(422);
        $this->assertCoins($a, 0, 100);
    }

    public function test_bid_is_refused_without_enough_spendable_coins(): void
    {
        [$seller, $a, $b] = [$this->user(), $this->user(100, 500), $this->user(100)];
        $item = $this->auction($seller);

        $this->bid($b, $item, 20)->assertOk();
        $this->bid($a, $item, 101)->assertStatus(422);
        $this->bid($a, $item, 50.5)->assertStatus(422);

        $this->assertCoins($a, 100, 500);
        $this->assertCoins($b, 80, 20); // the refused bid released nothing
    }

    public function test_a_bid_error_is_shown_only_if_it_is_written_for_users(): void
    {
        [$bidder, $item] = [$this->user(100), $this->auction($this->user())];
        $refused = fn ($amount, $message) => $this->bid($bidder, $item, $amount)->assertStatus(422)
            ->assertExactJson(['success' => false, 'message' => $message]);

        $refused(10, 'Bid must be higher than the current bid.');
        $refused(101, 'Insufficient GSCoins.');
        $refused('x', 'The amount field must be an integer.');

        AuctionBid::creating(fn () => throw new \Exception('SQLSTATE secret'));
        $refused(50, 'Your bid could not be placed. Please try again later.');
        $this->assertCoins($bidder, 100, 0);
    }

    public function test_inactive_auctions_reject_bids(): void
    {
        [$seller, $a] = [$this->user(), $this->user(100)];

        foreach ([
            ['listing_status' => 0],
            ['listing_status' => null],
            ['end_time' => now()->subMinute()],
            ['bot_status' => 'trading'],
            ['bot_status' => 'pending'],
        ] as $attributes) {
            $this->bid($a, $this->auction($seller, $attributes), 50)->assertStatus(422);
        }

        $this->assertCoins($a, 100, 0);
    }

    public function test_buyout_closes_and_settles(): void
    {
        [$seller, $a, $b] = [$this->user(), $this->user(100), $this->user(100)];
        $item = $this->auction($seller, ['buyout_price' => 80]);

        $this->bid($a, $item, 20)->assertOk();
        $this->bid($b, $item, 80)->assertOk()->assertJson(['closed' => true]);
        $this->bid($a, $item, 90)->assertStatus(422);
        $item->closeAuction(); // already closed

        $this->assertCoins($a, 100, 0);
        $this->assertCoins($b, 20, 80);
        $this->assertSame(1, AuctionTransaction::where('auction_item_id', $item->id)->count());
        $this->assertSame(1, $this->notificationCount($item, 'auction_won'));

        $this->botReports($item)->assertOk();
        $this->assertCoins($b, 20, 0);
        $this->assertCoins($seller, 80, 0);
    }

    public function test_a_bid_above_the_buyout_price_pays_only_the_buyout_price(): void
    {
        [$seller, $a, $b] = [$this->user(), $this->user(100), $this->user(100)];
        $item = $this->auction($seller, ['buyout_price' => 80]);
        $total = $this->totalCoins();

        $this->bid($a, $item, 20)->assertOk();
        $this->bid($b, $item, 500)->assertOk() // more than the buyer has
            ->assertJson(['closed' => true, 'amount' => 80, 'gs_coins' => 20, 'locked_gscoins' => 80]);

        $this->assertCoins($a, 100, 0);
        $this->assertCoins($b, 20, 80);
        $this->assertEquals(80, $item->fresh()->current_bid);
        $this->assertEquals([20, 80], $item->bids()->orderBy('id')->pluck('amount')->all());
        $this->assertEquals([80], AuctionTransaction::where('auction_item_id', $item->id)->pluck('price')->all());

        $amounts = Notification::whereIn('user_id', [$seller->id, $a->id, $b->id])->orderBy('id')->get()
            ->map(fn ($n) => [$n->type, json_decode($n->data, true)])
            ->map(fn ($n) => [$n[0], $n[1]['new_amount'] ?? $n[1]['amount']])->all();
        $this->assertEqualsCanonicalizing([
            ['auction_bid', 20], ['auction_outbid', 80], ['auction_bid', 80], ['auction_won', 80],
            ['auction_end_seller', 80], ['auction_lost', 80], ['auction_end', 80], ['auction_end', 80],
        ], $amounts);

        $this->botReports($item)->assertOk();
        $this->assertCoins($b, 20, 0);
        $this->assertCoins($seller, 80, 0);
        $this->assertSame($total, $this->totalCoins());
    }

    public function test_a_buyout_price_not_above_the_starting_bid_is_ignored(): void
    {
        $seller = $this->user();

        foreach ([80, 100] as $buyout) {
            $bidder = $this->user(200);
            $item = $this->auction($seller, ['starting_bid' => 100, 'current_bid' => 100, 'buyout_price' => $buyout]);

            $this->bid($bidder, $item, 150)->assertOk()->assertJson(['closed' => false, 'amount' => 150]);
            $this->assertCoins($bidder, 50, 150);
            $this->assertTrue($item->fresh()->is_active);
        }
    }

    public function test_closing_twice_does_nothing_the_second_time(): void
    {
        [$seller, $a, $b] = [$this->user(), $this->user(100), $this->user(100)];
        $item = $this->auction($seller);
        $this->bid($a, $item, 20)->assertOk();
        $this->bid($b, $item, 30)->assertOk();

        $stale = AuctionItem::find($item->id); // loaded before the first close, like a racing request
        $item->closeAuction();
        $stale->closeAuction();

        $this->assertSame(1, AuctionTransaction::where('auction_item_id', $item->id)->count());
        foreach (['auction_won', 'auction_end_seller', 'auction_lost'] as $type) {
            $this->assertSame(1, $this->notificationCount($item, $type), $type);
        }
        $this->assertCoins($a, 100, 0);
        $this->assertCoins($b, 70, 30);
    }

    public function test_only_admins_can_end_an_auction_on_both_routes(): void
    {
        [$seller, $a] = [$this->user(), $this->user(100)];
        $web = $this->auction($seller);
        $api = $this->auction($seller);
        $this->bid($a, $web, 20)->assertOk();
        $this->bid($a, $api, 30)->assertOk();

        foreach ([$seller, $a] as $user) {
            $this->actingAs($user)->postJson("/auction/{$web->id}/end")->assertForbidden();
            Sanctum::actingAs($user);
            $this->postJson("/api/auction/{$api->id}/end")->assertForbidden();
        }
        $this->assertEquals(1, $web->fresh()->listing_status);
        $this->assertEquals(1, $api->fresh()->listing_status);

        $admin = $this->admin();
        $this->actingAs($admin, 'web')->postJson("/auction/{$web->id}/end")->assertOk()
            ->assertJsonStructure(['success', 'message', 'winner_message', 'auction' => ['id', 'user', 'highest_bidder']])
            ->assertJsonPath('winner_message', "Congratulations to <strong>{$a->username}</strong> who won this item with a bid of 20 GSCoins!");
        Sanctum::actingAs($admin);
        $this->postJson("/api/auction/{$api->id}/end")->assertOk()->assertExactJson(['success' => true]);

        foreach ([$web, $api] as $item) {
            $this->assertEquals(0, $item->fresh()->listing_status);
            $this->assertSame(1, AuctionTransaction::where('auction_item_id', $item->id)->where('status', 'pending')->count());
            $this->assertSame(1, $this->notificationCount($item, 'auction_won'));
            $this->assertSame(1, $this->notificationCount($item, 'auction_end_seller'));
        }
    }

    public function test_scheduled_command_closes_only_expired_auctions(): void
    {
        [$seller, $a] = [$this->user(), $this->user(100)];
        $expired = $this->auction($seller);
        $running = $this->auction($seller);
        $this->bid($a, $expired, 20)->assertOk();
        $expired->update(['end_time' => now()->subMinute()]);

        $this->artisan('app:close-expired-auctions')->assertSuccessful();
        $this->artisan('app:close-expired-auctions')->assertSuccessful(); // the next minute

        $this->assertEquals(0, $expired->fresh()->listing_status);
        $this->assertSame(1, AuctionTransaction::where('auction_item_id', $expired->id)->count());
        $this->assertSame(1, $this->notificationCount($expired, 'auction_won'));
        $this->assertEquals(1, $running->fresh()->listing_status);

        $scheduled = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_ends_with($event->command, ' app:close-expired-auctions'));
        $this->assertSame(['* * * * *'], $scheduled->pluck('expression')->values()->all());
    }

    private function runScheduledUnlock(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->sole(fn ($event) => str_contains($event->command, 'unlock-tradable'));

        // Run the name the scheduler uses, so a mismatch with the command fails here
        $this->artisan(Str::afterLast($event->command, ' '))->assertSuccessful();
    }

    public function test_scheduled_unlock_opens_only_items_whose_trade_lock_expired(): void
    {
        [$seller, $a] = [$this->user(), $this->user(100)];
        $locked = ['listing_status' => 0, 'processing' => 0, 'trade_locked_until' => now()->subMinute()];
        $unlocked = $this->auction($seller, $locked);
        $closed = [
            'still locked' => $this->auction($seller, ['trade_locked_until' => now()->addHour()] + $locked),
            'processing'   => $this->auction($seller, ['processing' => 1] + $locked),
            'returning'    => $this->auction($seller, ['bot_status' => 'trading'] + $locked),
            'ended'        => $this->auction($seller, ['end_time' => now()->subMinute()] + $locked),
        ];

        $this->runScheduledUnlock();

        $this->bid($a, $unlocked, 20)->assertOk();
        foreach ($closed as $case => $item) {
            $this->assertEquals(0, $item->fresh()->listing_status, $case);
        }
    }

    public function test_scheduled_unlock_never_reopens_an_auction_ended_early(): void
    {
        $item = $this->auction($this->user(), ['processing' => 0, 'trade_locked_until' => now()->subMinute()]);
        $item->closeAuction();

        $this->runScheduledUnlock();

        $this->assertEquals(0, $item->fresh()->listing_status);
    }

    public function test_closing_an_expired_auction_keeps_its_end_time(): void
    {
        $item = $this->auction($this->user(), ['end_time' => now()->subHour()]);
        $endTime = $item->end_time;

        $item->closeAuction();

        $this->assertEquals($endTime, $item->fresh()->end_time);
    }

    public function test_deposit_stores_the_trade_lock_as_the_same_moment(): void
    {
        $this->freezeSecond();
        $sent = now()->addDays(3)->timestamp;

        foreach ([[$sent, $sent], [null, now()->addDays(7)->timestamp]] as [$lock, $expected]) {
            $item = $this->auction($this->user(), ['bot_status' => 'pending', 'listing_status' => 0]);
            $this->botPost('/api/auction-bot/update-status-auction', [
                'id' => $item->id, 'type' => 'deposit', 'trade_locked_until' => $lock,
            ])->assertOk();
            $this->assertSame($expected, $item->fresh()->trade_locked_until->timestamp);
        }
    }

    public function test_cancelled_trade_keeps_the_reservation_and_can_be_claimed_again(): void
    {
        [$seller, $a] = [$this->user(), $this->user(100)];
        $item = $this->auction($seller);
        $this->bid($a, $item, 40)->assertOk();
        $item->closeAuction();

        $this->claim($a, $item)->assertOk();
        $this->botReports($item, 'cancelled')->assertOk();
        $this->assertCoins($a, 60, 40);
        $this->assertSame('holding', $item->fresh()->bot_status);
        $this->assertSame('pending', AuctionTransaction::where('auction_item_id', $item->id)->value('status'));

        $this->claim($a, $item)->assertOk();
        $this->botReports($item)->assertOk();
        $this->botReports($item, 'cancelled')->assertOk(); // a late report changes nothing
        $this->assertCoins($a, 60, 0);
        $this->assertCoins($seller, 40, 0);
        $this->assertSame('delivered', $item->fresh()->bot_status);
    }

    private function offersSent(): int
    {
        return Http::recorded(fn ($request) => str_ends_with($request->url(), ':3002/send-offer'))->count();
    }

    public function test_only_the_winner_of_a_closed_auction_can_claim_and_only_once(): void
    {
        [$seller, $a, $b] = [$this->user(), $this->user(100), $this->user(100)];
        $item = $this->auction($seller);
        $total = $this->totalCoins();
        $this->bid($b, $item, 20)->assertOk();
        $this->bid($a, $item, 40)->assertOk();

        $this->claim($a, $item)->assertStatus(400)->assertJson(['success' => false]); // still running
        $this->assertSame('holding', $item->fresh()->bot_status);
        $this->assertSame(0, $this->offersSent());

        $item->closeAuction();
        $this->claim($b, $item)->assertStatus(403);
        $this->assertSame(0, $this->offersSent());
        $this->claim($a, $item)->assertOk()->assertJson(['success' => true]);
        $this->claim($a, $item)->assertStatus(404);
        $this->assertSame(1, $this->offersSent());

        $this->botReports($item)->assertOk();
        $this->assertCoins($a, 60, 0);
        $this->assertCoins($b, 100, 0);
        $this->assertCoins($seller, 40, 0);
        $this->assertSame($total, $this->totalCoins());
    }

    public function test_claim_and_return_can_be_retried_when_no_offer_is_sent(): void
    {
        [$seller, $a] = [$this->user(), $this->user(100)];
        $won = $this->auction($seller);
        $this->bid($a, $won, 40)->assertOk();
        $won->closeAuction();
        $unsold = $this->auction($seller);
        $return = fn () => $this->actingAs($seller)
            ->postJson("/auction/{$unsold->id}/return", [], ['X-Requested-With' => 'XMLHttpRequest']);

        foreach ([400, 500] as $status) {
            $this->fakeServers(null, Http::response(['error' => 'Failed to send offer'], $status));
            $this->claim($a, $won)->assertStatus(500);
            $return()->assertStatus(500);
            $this->assertSame('holding', $won->fresh()->bot_status);
            $this->assertSame('holding', $unsold->fresh()->bot_status);
            $this->assertCoins($a, 60, 40);
        }

        // On a timeout the offer may still go out, so the item stays in trading
        $this->fakeServers(null, fn () => throw new ConnectionException('cURL error 28: Operation timed out'));
        $this->claim($a, $won)->assertOk();
        $return()->assertOk();
        $this->assertSame('trading', $won->fresh()->bot_status);
        $this->assertSame('trading', $unsold->fresh()->bot_status);

        $this->botReports($won)->assertOk();
        $this->assertCoins($a, 60, 0);
        $this->assertCoins($seller, 40, 0);
    }

    public function test_delivery_report_without_a_transaction_changes_nothing(): void
    {
        [$seller, $a] = [$this->user(), $this->user(100)];
        $item = $this->auction($seller);
        $this->bid($a, $item, 40)->assertOk();
        $before = $item->fresh()->getAttributes();

        $this->botReports($item);

        $this->assertSame($before, $item->fresh()->getAttributes());
        $this->assertCoins($a, 60, 40);
        $this->assertCoins($seller, 0, 0);
    }

    public function test_settling_an_old_unreserved_win_never_goes_negative(): void
    {
        [$seller, $a] = [$this->user(), $this->user(100, 10)];
        $item = $this->auction($seller, ['listing_status' => 0, 'bot_status' => 'trading', 'highest_bidder_id' => $a->id]);
        AuctionTransaction::create([
            'auction_item_id' => $item->id, 'buyer_id' => $a->id, 'seller_id' => $seller->id,
            'price' => 150, 'status' => 'pending',
        ]);

        $this->botReports($item)->assertStatus(500);
        $this->assertCoins($a, 100, 10);
        $this->assertCoins($seller, 0, 0);
        $this->assertSame('trading', $item->fresh()->bot_status);

        $a->update(['gs_coins' => 150]);
        $this->botReports($item)->assertOk();
        $this->assertCoins($a, 0, 10);
        $this->assertCoins($seller, 150, 0);
    }

    public function test_seller_cannot_take_the_item_back_from_a_bidder(): void
    {
        [$seller, $a] = [$this->user(), $this->user(100)];
        $item = $this->auction($seller);
        $return = fn () => $this->actingAs($seller)
            ->postJson("/auction/{$item->id}/return", [], ['X-Requested-With' => 'XMLHttpRequest']);

        $this->bid($a, $item, 40)->assertOk();
        $return()->assertStatus(400);
        $this->assertSame('holding', $item->fresh()->bot_status);

        $item->fresh()->update(['highest_bidder_id' => null]);
        $return()->assertOk();
        $this->assertSame('trading', $item->fresh()->bot_status);
    }

    public function test_a_trade_locked_auction_cannot_be_returned_or_relisted_until_the_lock_ends(): void
    {
        $this->travelTo('2027-01-04 15:00:00');
        $seller = $this->user();
        $item = $this->auction($seller, ['listing_status' => 0, 'trade_locked_until' => '2027-01-05 15:00:00']);
        $before = $item->getAttributes();
        $return = fn (User $user) => $this->actingAs($user)
            ->postJson("/auction/{$item->id}/return", [], ['X-Requested-With' => 'XMLHttpRequest']);
        $message = fn ($action) => "Steam still has this item trade-locked. You can {$action} after Jan 5, 2027 15:00.";

        $return($this->user())->assertStatus(404); // not theirs
        $return($seller)->assertStatus(400)->assertExactJson(['success' => false, 'message' => $message('take it back')]);
        $this->post("/auction/{$item->id}/return")->assertRedirect()->assertSessionHas('error', $message('take it back'));
        $this->post("/user/auction/relist/{$item->id}", ['starting_bid' => 15, 'end_time' => '2027-01-08 15:00:00'])
            ->assertSessionHas('error', $message('relist it'));

        Http::assertNothingSent();
        $this->assertSame($before, $item->fresh()->getAttributes());

        $this->travelTo('2027-01-05 15:00:00'); // the moment the lock ends
        $return($seller)->assertOk();
        $this->assertSame('trading', $item->fresh()->bot_status);
    }

    public function test_auction_without_bids_can_be_relisted(): void
    {
        $seller = $this->user();
        $item = $this->auction($seller);
        $item->closeAuction();
        $this->assertSame(1, $this->notificationCount($item, 'auction_end_seller'));

        $this->actingAs($seller)->post("/user/auction/relist/{$item->id}", [
            'starting_bid' => 15, 'end_time' => now()->addDays(2)->toDateTimeString(),
        ])->assertSessionHas('success');
        $this->assertTrue($item->fresh()->is_active);
    }

    public function test_double_submitted_relist_cannot_overwrite_a_bid(): void
    {
        [$seller, $a, $b] = [$this->user(), $this->user(100), $this->user(100)];
        $item = $this->auction($seller, ['listing_status' => 0]);

        // The first relist and a bid land right after the second relist has read the item
        $raced = false;
        AuctionItem::retrieved(function () use (&$raced, $a, $item) {
            if (!$raced) {
                $raced = true;
                AuctionItem::whereKey($item->id)->update(['listing_status' => 1]);
                $this->bid($a, $item, 40)->assertOk();
            }
        });

        $this->actingAs($seller)->post("/user/auction/relist/{$item->id}", [
            'starting_bid' => 15, 'end_time' => now()->addDays(2)->toDateTimeString(),
        ])->assertSessionHas('error');

        $this->assertTrue($raced);
        $this->assertSame(40, $item->fresh()->current_bid);
        $this->bid($b, $item, 50)->assertOk();
        $this->assertCoins($a, 100, 0);
    }

    public function test_a_new_starting_bid_counts_for_the_first_bid_and_is_refused_after_it(): void
    {
        $seller = $this->user();
        $bidder = $this->user(1000);
        $item = $this->auction($seller);
        $change = fn ($bid) => $this->actingAs($seller)->from('/user/auction-listings')
            ->put(route('user.auction-listings.update-starting-bid', $item->id), ['starting_bid' => $bid]);

        $change(500)->assertSessionHas('success');
        $this->bid($bidder, $item, 11)->assertStatus(422);
        $this->bid($bidder, $item, 501)->assertOk();

        $change(20)->assertSessionHas('error');
        $this->assertEquals([500, 501], [$item->fresh()->starting_bid, $item->fresh()->current_bid]);
    }

    public function test_the_sale_notification_links_to_the_auction(): void
    {
        $seller = $this->user();
        $item = $this->auction($seller, ['buyout_price' => 100]);
        $this->bid($this->user(100), $item, 100)->assertOk();
        $this->botPost('/api/auction-bot/update-status-auction', ['id' => $item->id, 'type' => 'buy'])->assertOk();

        $sale = collect($this->actingAs($seller)->getJson('/api/notifications')->json())->firstWhere('type', 'auction_purchase');
        $this->assertSame($item->id, $sale['item_id']);
    }
}
