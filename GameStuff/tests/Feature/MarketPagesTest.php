<?php

namespace Tests\Feature;

class MarketPagesTest extends CoinTestCase
{
    /** Add items on sale; each next one is a minute older */
    private function add(string $type, int $count, array $attributes = []): void
    {
        static $minutes = 0;
        $seller = $this->user();

        foreach (range(1, $count) as $i) {
            $item = $type === 'market' ? $this->marketItem($seller, 10) : $this->auction($seller);
            $item->forceFill($attributes + ['trade_locked_until' => now()->subDay(), 'created_at' => now()->subMinutes(++$minutes)])->save();
        }
    }

    private function market(string $query = '')
    {
        return $this->actingAs($this->user())->get("/user/dashboard?{$query}")->assertOk();
    }

    /** The names on a page of a list, by the variable of the view */
    private function names($page, string $list = 'pages'): array
    {
        return $page->viewData($list)->pluck('name')->all();
    }

    public function test_the_guest_list_mixes_both_kinds_over_its_pages(): void
    {
        $this->add('market', 15);
        $this->add('auction', 15);
        $this->add('market', 1, ['name' => 'Oldest']);

        $first = $this->get('/')->assertOk()->assertSee('Page 1 of 2')->assertSee('<strong>31</strong> items available', false);
        $second = $this->get('/?page=2')->assertOk()->assertSee('Page 2 of 2')->assertSee('?page=1#items"', false);
        $keys = collect([$first, $second])->flatMap(fn ($page) => $page->viewData('pages')->map(fn ($item) => class_basename($item) . $item->id));

        $this->assertSame([24, 7], [count($this->names($first)), count($this->names($second))]);
        $this->assertSame([16, 15], [$keys->unique()->filter(fn ($key) => str_starts_with($key, 'Market'))->count(), $keys->unique()->filter(fn ($key) => str_starts_with($key, 'Auction'))->count()]);
        $this->assertSame('Oldest', last($this->names($second)));
    }

    public function test_items_listed_at_the_same_time_are_on_one_page_only(): void
    {
        $this->add('market', 20, ['created_at' => now()]);
        $this->add('auction', 20, ['created_at' => now()]);

        $keys = collect([1, 2])->flatMap(fn ($page) => $this->get("/?page={$page}")->viewData('pages')->map(fn ($item) => class_basename($item) . $item->id));

        $this->assertCount(40, $keys->unique());
    }

    public function test_the_guest_filters_cover_every_page(): void
    {
        $this->add('market', 30);
        $this->add('market', 1, ['name' => 'Arcana 50%', 'appid' => 570, 'price' => 300]);
        $this->add('auction', 1, ['name' => 'Bid on', 'starting_bid' => 20, 'current_bid' => 500, 'highest_bidder_id' => $this->user()->id]);
        $this->add('auction', 1, ['name' => 'No bids', 'starting_bid' => 2, 'current_bid' => 900]); // a bid counts only with a bidder
        $shown = fn ($query) => $this->names($this->get("/?{$query}")->assertOk());

        $this->assertSame(['Arcana 50%'], $shown('game=570'));
        $this->assertSame(['Bid on', 'No bids'], $shown('type=auction'));
        $this->assertCount(24, $shown('type=market'));
        $this->assertSame(['Arcana 50%', 'Bid on'], $shown('price=200-500'));
        $this->assertSame(['Bid on'], $shown('price=301-'));
        $this->assertSame(['Arcana 50%', 'Bid on'], $shown('price=200-5,000'));
        $this->assertSame(['No bids'], $shown('price=-9'));
        $this->assertSame(['Bid on', 'Arcana 50%', 'AK-47'], array_slice($shown('sort=price-high'), 0, 3));
        $this->assertSame(['No bids', 'AK-47'], array_slice($shown('sort=price-low'), 0, 2));
        $this->assertSame(['Arcana 50%', 'Bid on', 'No bids'], array_slice($shown('sort=name&page=2'), -3));
        $this->assertSame(['Arcana 50%'], $shown('search=ARCANA'));
        $this->assertSame(['Arcana 50%'], $shown('search=' . urlencode('%'))); // not a wildcard
        $this->assertSame([], $shown('search=arcana&game=730'));
        $this->assertCount(24, $shown('game=730&type=market&price=1-100&sort=name&search=ak'));

        $this->get('/?game=570')
            ->assertSee('Listed items (1 of 33)')
            ->assertSee('<strong>33</strong> items available', false)
            ->assertSee('aria-current="page" >Dota 2 items</a>', false);
        $this->get('/?search=nothing')->assertSee('No listed items match your filters')->assertSee('Clear filters');
    }

    public function test_the_guest_list_keeps_its_rules_with_filters(): void
    {
        $this->add('market', 1, ['name' => 'Trading', 'bot_status' => 'trading']);
        $this->add('market', 1, ['name' => 'Locked', 'trade_locked_until' => now()->addDay()]);
        $this->add('market', 1, ['name' => 'Taken down', 'takedown_reason' => 'Fake']);
        $this->add('auction', 1, ['name' => 'Ended', 'end_time' => now()->subMinute()]);
        $this->add('auction', 1, ['name' => 'Closed', 'listing_status' => 0]);

        foreach (['', 'type=market', 'type=auction', 'price=1-100&sort=price-low', 'search=e'] as $query) {
            $this->assertSame([], $this->names($this->get("/?{$query}")->assertOk()), $query);
        }
        $this->assertSame(['Trading'], $this->names($this->market(), 'ListedItems'));
    }

    public function test_the_two_lists_of_the_market_page_are_apart(): void
    {
        $this->add('market', 30);
        $this->add('market', 2, ['name' => 'Arcana', 'appid' => 570, 'price' => 300]);
        $this->add('auction', 25);
        $this->add('auction', 1, ['name' => 'Bid on', 'current_bid' => 500, 'highest_bidder_id' => $this->user()->id]);

        $page = $this->market('market_page=2&auction_price=400-&auction_sort=name');
        $this->assertSame([8, ['Bid on']], [count($this->names($page, 'ListedItems')), $this->names($page, 'AuctionItems')]);
        $page->assertSee('Auction items (1 of 26)')
            ->assertSee('?auction_price=400-&amp;auction_sort=name&amp;market_page=1#listed" rel="prev"', false)
            ->assertSee('<input type="hidden" name="market_page" value="2">', false) // in the auction form
            ->assertSee('<input type="hidden" name="auction_price" value="400-">', false);

        $page = $this->market('market_game=570&market_sort=price-high&auction_page=2');
        $this->assertSame([['Arcana', 'Arcana'], 2], [$this->names($page, 'ListedItems'), count($this->names($page, 'AuctionItems'))]);
        $page->assertSee('Market items (2 of 32)')->assertSee('market_page=1#listed', false);

        foreach (['market_price=250-350', 'market_search=arc', 'market_sort=price-high', 'market_sort=name&market_page=2'] as $query) {
            $this->assertContains('Arcana', $this->names($this->market($query), 'ListedItems'), $query);
        }
        foreach (['auction_search=bid', 'auction_sort=price-high', 'auction_page=2'] as $query) {
            $this->assertContains('Bid on', $this->names($this->market($query), 'AuctionItems'), $query);
        }
    }

    public function test_the_counts_and_the_top_of_the_market_page_cover_all_items(): void
    {
        $this->add('market', 30);
        $this->add('market', 1, ['icon_url' => 'old-picture']);
        $this->add('market', 26, ['appid' => 570]);
        $this->add('auction', 30);
        $this->add('auction', 1, ['name' => 'Soon', 'end_time' => now()->addHour()]);

        foreach (['', 'market_page=2', 'market_game=570&auction_game=570'] as $query) {
            $page = $this->market($query)->assertSee('<span>31 items</span>', false)->assertSee('<span>26 items</span>', false)->assertSee('economy/image/old-picture"', false);
            $this->assertSame('Soon', $page->viewData('endingSoon')->first()->name);
        }
        auth()->logout();
        $this->get('/?type=auction&price=900-')->assertSee('economy/image/old-picture"', false)->assertSee('Soon');
    }

    public function test_a_chosen_game_banner_links_back_to_all_games(): void
    {
        $chosen = '/data-game="570" href="[^"]*market_price=1-9&amp;market_page=1#listed"\s+aria-current="true"/';

        $this->assertMatchesRegularExpression($chosen, $this->market('market_price=1-9&market_game=570')->getContent());
        $this->assertDoesNotMatchRegularExpression('/data-game="730"[^>]*aria-current/', $this->market('market_game=570')->getContent());
    }

    public function test_bad_values_in_the_address_are_ignored(): void
    {
        $this->add('market', 30);
        $this->add('auction', 30);
        $bad = [ // one request for each row; the address can also hold arrays
            ['game' => '999', 'type' => 'x', 'sort' => 'id; DROP TABLE users', 'price' => 'abc', 'page' => 'abc'],
            ['game' => "730' OR 1=1", 'type' => '', 'sort' => '', 'price' => '-', 'page' => '-1'],
            ['game' => '', 'price' => '5', 'page' => '0'],
            ['price' => '1-2-3'],
            ['price' => '1-99999999999999999999'],
            array_fill_keys(['game', 'type', 'sort', 'price', 'search', 'page'], ['x']),
        ];

        foreach ($bad as $i => $values) {
            $query = fn ($prefix) => http_build_query(collect($values)->mapWithKeys(fn ($value, $name) => [$prefix . $name => $value])->all());
            auth()->logout();
            $guest = $this->get('/?' . $query(''))->assertOk()->viewData('pages');
            $this->assertSame([60, 1], [$guest->total(), $guest->currentPage()], "row {$i}");
            $market = $this->market($query('market_') . '&' . $query('auction_'));
            $this->assertSame([30, 30], [$market->viewData('ListedItems')->total(), $market->viewData('AuctionItems')->total()], "row {$i}");
        }

        auth()->logout();
        $this->get('/?search=%FF%FE')->assertOk();
        $this->get('/?search=' . str_repeat('a', 2000))->assertOk();
        $this->get('/?search=' . urlencode('"><script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)', false);
        $this->assertSame(3, $this->get('/?page=99')->assertOk()->viewData('pages')->currentPage()); // the last page
        $this->get('/?page=9223372036854775807')->assertOk();
    }
}
