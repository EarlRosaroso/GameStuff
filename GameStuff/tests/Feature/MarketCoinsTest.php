<?php

namespace Tests\Feature;

use App\Models\MarketItem;
use App\Models\MarketTransaction;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

class MarketCoinsTest extends CoinTestCase
{
    private function botReports(MarketItem $item, ?string $status = null)
    {
        return $this->botPost('/api/bot/update-status', [
            'id' => $item->id, 'type' => 'buy', 'status_override' => $status,
        ]);
    }

    private function statuses(MarketItem $item): array
    {
        return MarketTransaction::where('market_item_id', $item->id)->orderBy('id')->pluck('status')->all();
    }

    public function test_buying_reserves_the_coins_and_settles_once(): void
    {
        [$seller, $buyer] = [$this->user(), $this->user(100)];
        $item = $this->marketItem($seller, 70);
        $total = $this->totalCoins();

        $this->buy($buyer, $item)->assertOk();
        $this->assertCoins($buyer, 30, 70);
        $this->assertSame('trading', $item->fresh()->bot_status);

        $this->botReports($item)->assertOk();
        $this->botReports($item)->assertOk();
        $this->botReports($item, 'cancelled')->assertOk(); // a late report changes nothing

        $this->assertCoins($buyer, 30, 0);
        $this->assertCoins($seller, 70, 0);
        $this->assertSame($total, $this->totalCoins());
        $this->assertSame(['completed'], $this->statuses($item));
        $this->assertSame('delivered', $item->fresh()->bot_status);
    }

    public function test_buying_contacts_only_the_bot(): void
    {
        $broadcasts = [];
        Event::listen('*', function ($name, $payload) use (&$broadcasts) {
            if (($payload[0] ?? null) instanceof ShouldBroadcast) $broadcasts[] = $name;
        });

        $this->buy($this->user(100), $this->marketItem($this->user(), 70))->assertOk();

        $this->assertSame([], $broadcasts);
        $this->assertSame(['http://localhost:3001/send-offer'], Http::recorded()->map(fn ($pair) => $pair[0]->url())->all());
    }

    public function test_an_unexpected_error_while_buying_is_not_shown(): void
    {
        MarketTransaction::creating(fn () => throw new \Exception('SQLSTATE secret'));
        [$buyer, $item] = [$this->user(100), $this->marketItem($this->user(), 70)];

        $this->buy($buyer, $item)->assertStatus(500)
            ->assertExactJson(['success' => false, 'message' => 'The purchase could not be started. Please try again later.']);

        $this->assertCoins($buyer, 100, 0);
        $this->assertSame('holding', $item->fresh()->bot_status);
    }

    public function test_the_same_coins_cannot_pay_twice(): void
    {
        [$seller, $buyer] = [$this->user(), $this->user(100)];
        [$first, $second] = [$this->marketItem($seller, 70), $this->marketItem($seller, 70)];

        $this->buy($buyer, $first)->assertOk();
        $this->buy($buyer, $second)->assertStatus(400);

        $this->assertCoins($buyer, 30, 70);
        $this->assertSame('holding', $second->fresh()->bot_status);
        $this->assertSame([], $this->statuses($second));
    }

    public function test_cancelled_offer_releases_the_coins_once(): void
    {
        // 50 more coins are locked elsewhere: a second release would take them
        [$seller, $buyer] = [$this->user(), $this->user(100, 50)];
        $item = $this->marketItem($seller, 40);

        $this->buy($buyer, $item)->assertOk();
        $this->botReports($item, 'cancelled')->assertOk();
        $this->botReports($item, 'cancelled')->assertOk();

        $this->assertCoins($buyer, 100, 50);
        $this->assertSame(['failed'], $this->statuses($item));
        $this->assertSame('holding', $item->fresh()->bot_status);

        $this->buy($buyer, $item)->assertOk();
        $this->assertCoins($buyer, 60, 90);
    }

    public function test_coins_are_released_when_no_offer_is_sent(): void
    {
        [$seller, $buyer] = [$this->user(), $this->user(100)];
        $item = $this->marketItem($seller, 40);

        foreach ([
            fn () => throw new ConnectionException('cURL error 7: Connection refused'),
            Http::response(['error' => 'Failed to send offer'], 500),
        ] as $bot) {
            $this->fakeServers($bot);
            $this->buy($buyer, $item)->assertStatus(500);
            $this->assertCoins($buyer, 100, 0);
            $this->assertSame('holding', $item->fresh()->bot_status);
        }

        $this->assertSame(['failed', 'failed'], $this->statuses($item));
    }

    public function test_coins_stay_reserved_when_the_bot_times_out(): void
    {
        [$seller, $buyer] = [$this->user(), $this->user(100)];
        $item = $this->marketItem($seller, 40);
        $this->fakeServers(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

        $this->buy($buyer, $item)->assertOk();
        $this->assertCoins($buyer, 60, 40);

        $this->botReports($item)->assertOk(); // the queued offer was sent and accepted after all
        $this->assertCoins($buyer, 60, 0);
        $this->assertCoins($seller, 40, 0);
    }

    public function test_return_is_refused_when_a_purchase_lands_first(): void
    {
        [$seller, $buyer] = [$this->user(), $this->user(100)];
        $item = $this->marketItem($seller, 40);

        // Buy right after the return request has read the item as 'holding'
        $bought = false;
        MarketItem::retrieved(function () use (&$bought, $buyer, $item) {
            if (!$bought) {
                $bought = true;
                $this->buy($buyer, $item)->assertOk();
            }
        });

        $this->actingAs($seller)
            ->postJson("/item/{$item->id}/return", [], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(404);

        $this->assertTrue($bought);
        $offers = Http::recorded(fn ($request) => str_ends_with($request->url(), '/send-offer'));
        $this->assertSame(['buy'], $offers->map(fn ($pair) => $pair[0]['type'])->all());
        $this->assertCoins($buyer, 60, 40);
    }

    public function test_a_trade_locked_item_cannot_be_bought_or_returned_until_the_lock_ends(): void
    {
        $this->travelTo('2027-01-04 15:00:00');
        [$seller, $buyer] = [$this->user(), $this->user(100)];
        [$item, $other] = [$this->marketItem($seller, 40), $this->marketItem($seller, 40)];
        $item->update(['trade_locked_until' => '2027-01-05 15:00:00']);
        $other->update(['trade_locked_until' => '2027-01-05 15:00:00']);
        $ajax = ['X-Requested-With' => 'XMLHttpRequest'];

        foreach ([[$buyer, 'buy', 'buy it'], [$seller, 'return', 'take it back']] as [$user, $route, $action]) {
            $message = "Steam still has this item trade-locked. You can {$action} after Jan 5, 2027 15:00.";
            $this->actingAs($user);
            Cache::flush(); // skip the 3 second cooldown
            $this->postJson("/item/{$item->id}/{$route}", [], $ajax)->assertStatus(400)
                ->assertExactJson(['success' => false, 'message' => $message]);
            Cache::flush();
            $this->post("/item/{$item->id}/{$route}")->assertRedirect()->assertSessionHas('error', $message);
        }
        $this->actingAs($buyer)->postJson("/item/{$item->id}/return", [], $ajax)->assertStatus(404); // not theirs

        Http::assertNothingSent();
        $this->assertCoins($buyer, 100, 0);
        $this->assertSame([], $this->statuses($item));
        $this->assertSame('holding', $item->fresh()->bot_status);

        $this->travelTo('2027-01-05 15:00:00'); // the moment the lock ends
        $this->buy($buyer, $item)->assertOk();
        $this->actingAs($seller)->postJson("/item/{$other->id}/return", [], $ajax)->assertOk();
    }

    public function test_settling_an_old_unreserved_purchase_never_goes_negative(): void
    {
        [$seller, $buyer] = [$this->user(), $this->user(30)];
        $item = $this->marketItem($seller, 40);
        $item->update(['bot_status' => 'trading']);
        MarketTransaction::create([
            'market_item_id' => $item->id, 'buyer_id' => $buyer->id, 'seller_id' => $seller->id,
            'price' => 40, 'status' => 'pending',
        ]);

        $this->botReports($item)->assertStatus(500);
        $this->assertCoins($buyer, 30, 0);
        $this->assertSame(['pending'], $this->statuses($item));

        $buyer->update(['gs_coins' => 50]);
        $this->botReports($item)->assertOk();
        $this->assertCoins($buyer, 10, 0);
        $this->assertCoins($seller, 40, 0);
    }

    public function test_deposit_stores_the_trade_lock_as_the_same_moment(): void
    {
        $this->freezeSecond();
        $sent = now()->addDays(3)->timestamp;

        foreach ([[$sent, $sent], [null, now()->addDays(7)->timestamp]] as [$lock, $expected]) {
            $item = $this->marketItem($this->user(), 40);
            $this->botPost('/api/bot/update-status', [
                'id' => $item->id, 'type' => 'deposit', 'trade_locked_until' => $lock,
                'steam_asset_id' => '10', 'context_id' => '2', 'appid' => 730,
            ])->assertOk()->assertJsonPath('data.trade_locked_until', $expected);
            $this->assertSame($expected, $item->fresh()->trade_locked_until->timestamp);
        }
    }
}
