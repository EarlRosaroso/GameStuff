<?php

namespace Tests\Feature;

use App\Models\AuctionItem;
use App\Models\MarketItem;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ListingTest extends CoinTestCase
{
    private const TYPES = ['market', 'auction'];

    private function list(User $seller, string $type, array $attributes = [])
    {
        [$uri, $price] = $type === 'market'
            ? ['/steam/items/store', ['price' => 40]]
            : ['/auction/items/store', ['starting_bid' => 10, 'end_time' => now()->addDays(2)->toDateTimeString()]];

        return $this->actingAs($seller)->postJson($uri, $attributes + $price + [
            'steam_asset_id' => '1', 'classid' => '2', 'instanceid' => '3', 'name' => 'AK-47', 'icon_url' => 'icon',
            'appid' => 730, 'contextid' => '2',
        ]);
    }

    private function existing(User $seller, string $type, string $status): void
    {
        $item = $type === 'market' ? $this->marketItem($seller, 40) : $this->auction($seller);
        $item->update(['bot_status' => $status]);
    }

    private function rows(User $seller): int
    {
        return MarketItem::where('user_id', $seller->id)->count() + AuctionItem::where('user_id', $seller->id)->count();
    }

    private function offers(): int
    {
        return Http::recorded(fn ($request) => str_ends_with($request->url(), '/send-offer'))->count();
    }

    public function test_an_open_listing_blocks_another_one_for_the_same_item(): void
    {
        foreach (['pending', 'trading', 'holding'] as $status) {
            foreach (self::TYPES as $old) {
                foreach (self::TYPES as $new) {
                    $seller = $this->user();
                    $this->existing($seller, $old, $status);

                    $this->list($seller, $new)->assertStatus(409)
                        ->assertExactJson(['success' => false, 'message' => 'This item is already listed.']);
                    $this->assertSame(1, $this->rows($seller), "{$status} {$old}, {$new}");
                }
            }
        }

        $this->assertSame(0, $this->offers());
    }

    public function test_closed_listings_and_other_items_do_not_block(): void
    {
        foreach (self::TYPES as $old) {
            foreach (self::TYPES as $new) {
                foreach (['cancelled', 'returned', 'delivered'] as $status) {
                    $seller = $this->user();
                    $this->existing($seller, $old, $status);
                    $this->list($seller, $new)->assertOk();
                }

                $seller = $this->user();
                $this->existing($seller, $old, 'holding');
                $this->list($this->user(), $new)->assertOk();
                $this->list($seller, $new, ['appid' => 570])->assertOk();
                $this->list($seller, $new, ['steam_asset_id' => '9'])->assertOk();
            }
        }
    }

    public function test_a_listing_is_cancelled_when_no_offer_is_sent(): void
    {
        $bots = [
            Http::response(['error' => 'Bad request'], 400),
            Http::response(['error' => 'Failed to send offer'], 500),
            fn () => throw new ConnectionException('cURL error 7: Connection refused'),
        ];

        foreach (self::TYPES as $type) {
            foreach ($bots as $bot) {
                $seller = $this->user();
                $this->fakeServers($bot, $bot);
                $response = $this->list($seller, $type)->assertOk()->assertJson([
                    'success' => true,
                    'trade'   => ['success' => false],
                    'item'    => ['bot_status' => 'cancelled', 'steam_asset_id' => '1_c'],
                ]);
                $item = ($type === 'market' ? MarketItem::class : AuctionItem::class)::find($response->json('item.id'));
                $this->assertSame(
                    ['cancelled', '1_c', '2_c', '3_c'],
                    [$item->bot_status, $item->steam_asset_id, $item->classid, $item->instanceid]
                );

                $this->fakeServers();
                $this->list($seller, $type)->assertOk()->assertJson(['trade' => ['success' => true]]);
            }
        }
    }

    public function test_the_longest_accepted_ids_can_still_be_cancelled(): void
    {
        $bot = Http::response(['error' => 'Bad request'], 400);
        $this->fakeServers($bot, $bot);
        $ids = fn (int $length) => array_fill_keys(['steam_asset_id', 'classid', 'instanceid'], str_repeat('1', $length));

        foreach (self::TYPES as $type) {
            $this->list($this->user(), $type, $ids(254))->assertJsonValidationErrors(array_keys($ids(254)));
            $this->list($this->user(), $type, $ids(253))->assertOk()->assertJson(['item' => ['bot_status' => 'cancelled']]);
        }
    }

    public function test_a_timeout_keeps_the_listing_pending(): void
    {
        $bot = fn () => throw new ConnectionException('cURL error 28: Operation timed out');
        $this->fakeServers($bot, $bot);

        foreach (self::TYPES as $type) {
            $seller = $this->user();
            $this->list($seller, $type)->assertOk()
                ->assertJson(['item' => ['bot_status' => 'pending', 'steam_asset_id' => '1']]);
            $this->list($seller, $type)->assertStatus(409);
        }
    }

    public function test_simultaneous_requests_make_one_listing_and_one_offer(): void
    {
        // Land the second request right after the first has read the seller inside its transaction
        [$second, $status, $level] = [null, null, DB::transactionLevel()];
        User::retrieved(function () use (&$second, &$status, $level) {
            if ($second && DB::transactionLevel() > $level) {
                [$request, $second] = [$second, null];
                $status = $request()->status();
            }
        });

        foreach (self::TYPES as $first) {
            foreach (self::TYPES as $then) {
                $seller = $this->user();
                $this->fakeServers();
                $status = null;
                $second = fn () => $this->list($seller, $then);

                $statuses = [$this->list($seller, $first)->status(), $status];

                $this->assertEqualsCanonicalizing([200, 409], $statuses, "{$first}, {$then}");
                $this->assertSame([1, 1], [$this->rows($seller), $this->offers()]);
            }
        }
    }

    public function test_the_seller_is_locked_before_the_listings_are_checked(): void
    {
        $seller = $this->user();
        DB::enableQueryLog();
        $this->list($seller, 'market')->assertOk();
        $queries = array_column(DB::getQueryLog(), 'query');

        $this->assertStringContainsString('from `users`', $queries[0]);
        $this->assertStringContainsString('for update', $queries[0]);
        $this->assertStringContainsString('from `market_items`', $queries[1]);
    }
}
