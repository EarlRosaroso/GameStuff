<?php

namespace Tests\Feature;

use App\Models\MarketItem;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Http;

class TakedownTest extends CoinTestCase
{
    private const AJAX = ['X-Requested-With' => 'XMLHttpRequest'];

    private function takeDown($item, $reason = 'Fake name', ?User $by = null)
    {
        $type = $item instanceof MarketItem ? 'market' : 'auction';

        return $this->actingAs($by ?? $this->admin())->from('/admin/gamestuff-inventory')
            ->post("/admin/gamestuff-inventory/{$type}/{$item->id}/take-down", ['takedown_reason' => $reason]);
    }

    private function messages(User $user): array
    {
        return Notification::where('user_id', $user->id)->whereIn('type', ['listing_taken_down', 'auction_cancelled'])->get()
            ->map(fn ($n) => [$n->type, $n->data['message']])->all();
    }

    public function test_a_market_item_goes_off_sale_and_back_to_the_seller(): void
    {
        [$seller, $buyer] = [$this->user(), $this->user(100)];
        $item = $this->marketItem($seller, 40);
        $item->update(['trade_locked_until' => now()->subDay(), 'name' => $name = uniqid('Knife')]);
        $page = '/item/730/2/3/1';
        $this->actingAs($buyer)->get('/user/dashboard')->assertSee($name);

        $this->takeDown($item)->assertRedirect('/admin/gamestuff-inventory')->assertSessionHas('success');
        $this->get('/admin/gamestuff-inventory')->assertSeeInOrder([$name, 'Status: Taken down', 'Reason: Fake name']);
        $this->assertSame([['listing_taken_down', "Your listing '{$name}' was taken down by an admin. You can take the item back on your listings page. Reason: Fake name"]], $this->messages($seller));
        $this->actingAs($seller)->get('/notifications')->assertSee('href="' . route('user.market-listings') . '">', false);
        $this->getJson('/api/notifications')->assertJsonPath('0.listing', 'market');

        $offSale = function () use ($seller, $buyer, $item, $name, $page) {
            $this->actingAs($buyer)->get('/user/dashboard')->assertDontSee($name);
            $this->get($page)->assertDontSee($name);
            $this->buy($buyer, $item)->assertStatus(400);
            $this->assertCoins($buyer, 100, 0);
            $this->actingAs($seller)->putJson(route('user.market-listings.update-price', $item->id), ['price' => 1], self::AJAX)->assertNotFound();
            $this->assertSame(40, $item->fresh()->price);
            $this->get('/market-listings')->assertSee('id="inactive-count">1<', false)->assertSee('Taken down by an admin. Reason: Fake name')
                ->assertSee('action="' . route('item.return', $item->id) . '"', false)->assertSee('Return item')->assertDontSee('Update price');
        };
        $offSale();
        auth()->logout();
        $this->get('/')->assertDontSee($name);

        foreach (['cancelled' => 'holding', 'returned' => 'returned'] as $answer => $status) {
            $this->actingAs($seller)->postJson("/item/{$item->id}/return", [], self::AJAX)->assertOk();
            $this->botPost('/api/bot/update-status', ['id' => $item->id, 'type' => 'return', 'status_override' => $answer])->assertOk();
            $this->assertSame($status, $item->fresh()->bot_status);
            if ($answer === 'cancelled') {
                $offSale();
            }
        }

        // The same item, listed again
        $this->marketItem($seller, 50)->update(['name' => $name]);
        $this->actingAs($buyer)->get($page)->assertSee($name)->assertSee('Purchase now');
    }

    public function test_an_auction_gives_the_bidder_exactly_the_held_coins_back_and_stays_closed(): void
    {
        [$seller, $a, $b] = [$this->user(), $this->user(100, 7), $this->user(100, 7)];
        $item = $this->auction($seller, ['trade_locked_until' => now()->subDay()]);
        $this->bid($a, $item, 20)->assertOk();
        $this->bid($b, $item, 30)->assertOk();
        $this->fakeServers();

        $this->takeDown($item)->assertSessionHas('success');
        $finished = Http::recorded(fn ($request) => str_ends_with($request->url(), '/emit-auction-finished'));
        $this->assertSame([['auctionId' => $item->id]], $finished->map(fn ($pair) => $pair[0]->data())->values()->all());
        $this->takeDown($item)->assertSessionHas('error');

        $this->assertCoins($a, 100, 7);
        $this->assertCoins($b, 100, 7);
        $this->assertSame([], $this->messages($a));
        $this->assertSame([['auction_cancelled', "The auction for 'AK-47' was taken down by an admin. Your 30 GSCoins were returned."]], $this->messages($b));
        $this->assertCount(1, $this->messages($seller));

        // Also when the end time would still allow it
        $item->fresh()->update(['end_time' => now()->addDay()]);
        $this->artisan('auction:unlock-tradable')->assertSuccessful();
        $item->fresh()->closeAuction();
        $this->bid($a, $item, 50)->assertStatus(422);
        $this->actingAs($seller)->putJson(route('user.auction-listings.update-starting-bid', $item->id), ['starting_bid' => 5], self::AJAX)->assertNotFound();
        $this->post("/user/auction/relist/{$item->id}", ['starting_bid' => 15, 'end_time' => now()->addDays(2)->toDateTimeString()])->assertSessionHas('error');
        $now = $item->fresh();
        $this->assertEquals([0, 0, null, 10, 10, 'Fake name'], [$now->listing_status, $now->processing, $now->highest_bidder_id, $now->starting_bid, $now->current_bid, $now->takedown_reason]);

        $this->get("/auction/{$item->id}")->assertSee('This auction was taken down by an admin.')->assertDontSee('Fake name');
        $this->get('/user/auction-listings')->assertSee('id="inactive-count">1<', false)->assertSee('Taken down by an admin. Reason: Fake name')
            ->assertDontSee('Update starting bid')->assertDontSee('open-relist-modal"', false);
        $this->postJson("/auction/{$item->id}/return", [], self::AJAX)->assertOk();
        $this->assertSame('trading', $item->fresh()->bot_status);
    }

    public function test_a_waiting_auction_never_starts_after_a_takedown(): void
    {
        $item = $this->auction($this->user(), ['listing_status' => 0, 'trade_locked_until' => now()->addHour()]);

        $this->takeDown($item)->assertSessionHas('success');
        $this->travel(2)->hours();
        $this->artisan('auction:unlock-tradable')->assertSuccessful();

        $this->assertEquals(0, $item->fresh()->listing_status);
    }

    public function test_a_refused_takedown_changes_nothing(): void
    {
        [$seller, $bidder] = [$this->user(), $this->user(100)];
        $market = $this->marketItem($seller, 40);
        $auction = $this->auction($seller);
        $this->bid($bidder, $auction, 30)->assertOk();
        $refused = function ($item, string $key, ...$arguments) use ($seller, $bidder) {
            $before = $item->fresh()->getAttributes();
            $this->takeDown($item, ...$arguments)->assertSessionHas($key);
            $this->assertSame($before, $item->fresh()->getAttributes());
            $this->assertCoins($bidder, 70, 30);
            $this->assertSame([[], []], [$this->messages($seller), $this->messages($bidder)]);
        };

        foreach ([null, '   ', str_repeat('x', 501)] as $reason) {
            $refused($market, 'errors', $reason);
            $refused($auction, 'errors', $reason);
        }
        foreach ([['bot_status' => 'trading'], ['bot_status' => 'holding', 'is_sold' => 1]] as $state) {
            foreach ([$market, $auction] as $item) {
                $item->fresh()->update($state);
                $refused($item, 'error');
            }
        }
        $auction->fresh()->update(['is_sold' => 0, 'processing' => 1]); // won, not claimed yet
        $refused($auction, 'error');
        $auction->fresh()->update(['processing' => 0, 'end_time' => now()->subSecond()]); // won, not closed yet
        $refused($auction, 'error');

        foreach ([$seller, $bidder] as $user) {
            $this->takeDown($market, 'x', $user)->assertForbidden();
        }
        auth()->logout();
        $this->post("/admin/gamestuff-inventory/market/{$market->id}/take-down", ['takedown_reason' => 'x'])->assertRedirect('/login');
        $this->assertNull($market->fresh()->takedown_reason);

        $market->fresh()->update(['is_sold' => 0]);
        $this->takeDown($market, str_repeat('x', 500))->assertSessionHas('success');
    }

    public function test_a_failing_notification_undoes_the_takedown(): void
    {
        [$seller, $bidder] = [$this->user(), $this->user(100)];
        $item = $this->auction($seller);
        $this->bid($bidder, $item, 30)->assertOk();
        $before = $item->fresh()->getAttributes();
        // The last one, after the coins and the listing
        Notification::created(fn ($n) => $n->type === 'listing_taken_down' && throw new \RuntimeException('No notification'));

        $this->takeDown($item)->assertStatus(500);

        $this->assertSame($before, $item->fresh()->getAttributes());
        $this->assertCoins($bidder, 70, 30);
        $this->assertSame([[], []], [$this->messages($seller), $this->messages($bidder)]);
    }
}
