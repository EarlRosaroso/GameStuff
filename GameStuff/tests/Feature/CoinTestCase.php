<?php

namespace Tests\Feature;

use App\Models\AuctionItem;
use App\Models\MarketItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

abstract class CoinTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeServers();
    }

    /**
     * Fake the chat server (3000) and the bots (3001, 3002); anything else fails the test.
     */
    protected function fakeServers($marketBot = null, $auctionBot = null): void
    {
        Http::swap(new Factory());
        Http::preventStrayRequests();
        Http::fake([
            'localhost:3000/*' => Http::response('OK'),
            'localhost:3001/*' => $marketBot ?? Http::response(['success' => true]),
            'localhost:3002/*' => $auctionBot ?? Http::response(['success' => true]),
        ]);
    }

    /**
     * Call an API route as one of the bots.
     */
    protected function botPost(string $uri, array $data)
    {
        return $this->postJson($uri, $data, ['X-Internal-Token' => 'test-internal-token']);
    }

    protected function admin(): User
    {
        return tap($this->user(), fn ($user) => $user->forceFill(['is_admin' => 1])->save());
    }

    protected function user(int $coins = 0, int $locked = 0): User
    {
        $user = User::factory()->create(['gs_coins' => $coins, 'locked_gscoins' => $locked]);
        $user->update(['steam_id' => "test-{$user->id}"]);

        return $user->fresh();
    }

    protected function auction(User $seller, array $attributes = []): AuctionItem
    {
        return AuctionItem::create($attributes + $this->itemAttributes($seller) + [
            'listing_status' => 1,
            'starting_bid'   => 10,
            'current_bid'    => 10,
            'end_time'       => now()->addDay(),
        ])->fresh();
    }

    protected function marketItem(User $seller, int $price): MarketItem
    {
        return MarketItem::create($this->itemAttributes($seller) + ['price' => $price])->fresh();
    }

    private function itemAttributes(User $seller): array
    {
        return [
            'user_id'        => $seller->id,
            'steam_asset_id' => '1',
            'classid'        => '2',
            'instanceid'     => '3',
            'name'           => 'AK-47',
            'appid'          => 730,
            'contextid'      => '2',
            'bot_status'     => 'holding',
        ];
    }

    protected function bid(User $user, AuctionItem $item, $amount)
    {
        return $this->actingAs($user->fresh())->postJson("/auction/{$item->id}/bid", ['amount' => $amount]);
    }

    protected function buy(User $user, MarketItem $item)
    {
        Cache::flush(); // skip the 3 second cooldown

        return $this->actingAs($user->fresh())
            ->postJson("/item/{$item->id}/buy", [], ['X-Requested-With' => 'XMLHttpRequest']);
    }

    protected function assertCoins(User $user, int $spendable, int $locked): void
    {
        $user = $user->fresh();
        $this->assertSame([$spendable, $locked], [$user->gs_coins, $user->locked_gscoins]);
    }

    protected function totalCoins(): int
    {
        return (int) User::sum('gs_coins') + (int) User::sum('locked_gscoins');
    }
}
