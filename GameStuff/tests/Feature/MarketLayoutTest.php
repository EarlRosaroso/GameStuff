<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;

class MarketLayoutTest extends CoinTestCase
{
    public function test_market_and_guest_home_use_the_shared_layout(): void
    {
        $seller = $this->user();
        $listed = ['trade_locked_until' => now()->subDay()];
        $this->marketItem($seller, 1250)->update($listed + ['rarity' => '★ Covert Knife']);
        $this->auction($seller, $listed); // no rarity

        $pages = [
            [$this->get('/'), 1],
            [$this->actingAs($this->user(2450, 300))->get('/user/dashboard'), 2],
            [$this->actingAs($this->admin())->get('/user/dashboard'), 2],
        ];
        foreach ($pages as [$page, $filters]) {
            $page->assertOk()
                ->assertSee('css/app.css')
                ->assertDontSee('<style', false)
                ->assertSee('<link rel="icon" href="' . asset('favicon.svg') . '"', false)
                ->assertSee('<span>Game<b>Stuff</b></span>', false)
                ->assertSee('<span class="tag">CS2</span>', false)
                ->assertSee('class="item-rarity" style="--rarity: #d03a45">★ Covert Knife</p>', false)
                ->assertDontSee('value="7300"', false)
                ->assertSee('--rarity: #6a5f70', false)
                ->assertSeeInOrder(['class="coin"', '1,250 <span class="visually-hidden">GSCoins</span>'], false)
                ->assertSee('src="' . asset('no-picture.svg') . '"', false); // these items have no picture

            // The filters compare the option value with data-appid
            $html = $page->getContent();
            $this->assertSame($filters, substr_count($html, '<option value="730">Counter-Strike 2</option>'));
            $this->assertStringContainsString('data-appid="730"', $html);
        }
    }

    public function test_the_market_shows_the_three_auctions_ending_soonest(): void
    {
        $this->travelTo(now()->startOfMinute());
        $seller = $this->user();
        $add = fn ($name, $end, $more = []) => $this->auction($seller, $more + [
            'name' => $name, 'end_time' => $end, 'trade_locked_until' => now()->subDay(),
        ]);
        $strip = function () {
            $html = $this->actingAs($this->user())->get('/user/dashboard')->assertOk()->getContent();
            preg_match('/<section class="ending-soon".*?<\/section>/s', $html, $match);

            $this->assertSame((int) (bool) $match, substr_count($html, '<article class="feature"'));

            return trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('/<script>.*?<\/script>/s', '', $match[0] ?? ''))));
        };

        $this->assertSame('', $strip());
        $add('Ended', now()->subMinute());
        $this->assertSame('', $strip());

        $large = fn ($name, $bid, $time) => "Auction ending soon {$name} Counter-Strike 2 {$bid} GSCoins Ends in {$time} Place a bid";
        $add('Third', now()->addHours(51));
        $this->assertSame($large('Third', 'Starting bid 10', '2d 3h'), $strip());
        $add('Second', now()->addHours(20));
        $this->assertSame($large('Second', 'Starting bid 10', '20h 0m') . ' Ends in 2d 3h Third Starting bid 10 GSCoins', $strip());
        $add('First', now()->addMinutes(312), ['highest_bidder_id' => $this->user()->id, 'current_bid' => 2350]);
        $add('Fourth', now()->addDays(9));
        $this->assertSame(
            $large('First', 'Current bid 2,350', '5h 12m')
                . ' Ends in 20h 0m Second Starting bid 10 GSCoins Ends in 2d 3h Third Starting bid 10 GSCoins',
            $strip()
        );
        $url = route('user.view-auction-item', [730, 2, 3, 1]);
        $this->get('/user/dashboard')
            ->assertSee('href="' . $url . '" class="ending-item"', false)
            ->assertSee('href="' . $url . '" class="btn">Place a bid</a>', false);
    }

    public function test_the_market_and_guest_home_do_not_list_ended_auctions(): void
    {
        foreach (['Running' => now()->addMinute(), 'Ended' => now()->subMinute()] as $name => $end) {
            $this->auction($this->user(), ['name' => "$name auction", 'end_time' => $end, 'trade_locked_until' => now()->subDay()]);
        }

        foreach ([$this->get('/'), $this->actingAs($this->user())->get('/user/dashboard')] as $page) {
            $page->assertOk()->assertSee('Running auction')->assertDontSee('Ended auction');
        }
    }

    public function test_the_guest_home_opens_with_the_two_auctions_ending_soonest(): void
    {
        $this->get('/')->assertOk()->assertSee('class="feature welcome"', false)->assertDontSee('class="ending-item"', false);
        foreach (['Ended' => -1, 'Third' => 51, 'Second' => 20, 'First' => 5] as $name => $hours) {
            $this->auction($this->user(), ['name' => $name, 'end_time' => now()->addHours($hours), 'trade_locked_until' => now()->subDay()]);
        }
        preg_match_all('/<a href="' . preg_quote(route('login'), '/') . '" class="ending-item".*?class="ending-name">(\w+)</s', $this->get('/')->getContent(), $names);

        $this->assertSame(['First', 'Second'], $names[1]);
    }

    public function test_the_guest_home_has_a_description_and_a_preview_image_for_shared_links(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<title>CS2 and Dota 2 marketplace - GameStuff</title>', false)
            ->assertSee('<meta name="description" content="Buy, sell and bid on ', false)
            ->assertSee('<meta property="og:image" content="' . url('/preview.png') . '">', false);

        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('preview.png')), 0, 2));
    }

    public function test_the_guest_home_shows_the_most_expensive_item_with_a_picture(): void
    {
        foreach (['cheap' => 10, 'dear' => 90, '' => 500] as $icon => $price) {
            $this->marketItem($this->user(), $price)->forceFill(['icon_url' => $icon, 'trade_locked_until' => now()->subDay()])->save();
        }

        $this->get('/')->assertOk()->assertSeeInOrder(['class="feature welcome"', 'economy/image/dear"', 'Browse items'], false);
    }

    public function test_the_game_banners_count_and_show_the_items_on_the_market(): void
    {
        $listed = ['trade_locked_until' => now()->subDay()];
        $this->marketItem($this->user(), 10)->update($listed);
        $this->marketItem($this->user(), 10)->update($listed + ['icon_url' => 'cs-picture']);
        $this->marketItem($this->user(), 10); // still locked, so not on the market
        $this->marketItem($this->user(), 10)->update($listed + ['appid' => 570]);
        $this->auction($this->user(), $listed);

        $html = $this->actingAs($this->user())->get('/user/dashboard')->assertOk()->getContent();
        preg_match_all('/<button type="button" class="game-banner" data-game="(\d+)".*?<\/button>/s', $html, $banners);

        $this->assertSame(['730', '570'], $banners[1]);
        $this->assertStringContainsString('<span>2 items</span>', $banners[0][0]);
        $this->assertStringContainsString('economy/image/cs-picture"', $banners[0][0]);
        $this->assertStringContainsString('<span>1 item</span>', $banners[0][1]);
        $this->assertStringNotContainsString('<img', $banners[0][1]);
    }

    public function test_the_menu_opens_the_market_sections_and_asks_for_steam(): void
    {
        $user = $this->user(2450, 300);
        $this->actingAs($user)->get('/user/dashboard')
            ->assertSee('href="' . route('user.dashboard') . '#auction"', false)
            ->assertSee('href="' . route('user.dashboard') . '#recommended"', false)
            ->assertSeeInOrder(['2,450', '300 on hold'])
            ->assertSee('href="' . route('user.profile') . '" class="menu-item"', false)
            ->assertDontSee('href="' . route('user.notifications') . '" class="menu-item"', false) // the bell has it
            ->assertDontSee('showSteamLoginModal');

        $this->actingAs($this->admin())->get('/user/dashboard')
            ->assertDontSee('href="' . route('user.profile') . '"', false)
            ->assertSee('href="' . route('user.notifications') . '" class="menu-item"', false);

        $user->update(['steam_id' => null]);
        $this->actingAs($user->fresh())->get('/user/dashboard')
            ->assertSee('onclick="showSteamLoginModal(); return false"', false)
            ->assertSee('id="steamLoginModal"', false);
    }

    public function test_only_items_on_the_market_are_recommended(): void
    {
        $recommended = json_decode(file_get_contents(base_path('python/recommended_items.json')), true)['recommended_heroes'];
        $id = collect($recommended)->pluck('recommendedItemsList')->flatten(1)->firstWhere('type', 'market')['item_id'];
        $item = $this->marketItem($this->user(), 10);
        $item->forceFill(['id' => $id, 'trade_locked_until' => now()->subDay()])->save();
        $shown = fn () => $this->actingAs($this->user())->get('/user/dashboard')->assertOk()->viewData('RecommendedItems')->pluck('id')->all();

        $this->assertSame([(int) $id], $shown());

        $item->update(['bot_status' => 'delivered']);
        $this->assertSame([], $shown());
    }

    public function test_a_fresh_summary_shows_as_plain_text_with_its_date(): void
    {
        $this->travelTo('2026-03-15 12:00:00');
        $this->recommendations(['patch_date' => '2026-03-01 10:00:00', 'summary' => '**Pudge** leads <the> board']);

        $this->actingAs($this->user())->get('/user/dashboard')->assertOk()
            ->assertSee('Updated 1 March 2026')
            ->assertSee('<p class="recommendation-summary">Pudge leads &lt;the&gt; board</p>', false);
    }

    public function test_an_old_or_undated_summary_is_hidden(): void
    {
        $this->travelTo('2026-03-15 12:00:00');
        $user = $this->user();
        $page = function (array $data) use ($user) {
            $this->recommendations($data + ['summary' => 'Pudge leads the board']);

            return $this->actingAs($user)->get('/user/dashboard')->assertOk()->assertDontSee('Pudge leads the board');
        };

        $page(['patch_date' => '2026-02-01 10:00:00'])->assertSee('Updated 1 February 2026');
        foreach ([[], ['patch_date' => 'soon'], ['patch_date' => ['2026-03-01']]] as $data) {
            $page($data)->assertDontSee('Updated ');
        }
    }

    public function test_market_and_auction_items_with_the_same_id_keep_their_own_rank(): void
    {
        $listed = ['trade_locked_until' => now()->subDay()];
        $add = function ($item, int $id) use ($listed) {
            $item->forceFill($listed + ['id' => $id])->save();
        };
        foreach ([900001, 900002] as $id) {
            $add($this->marketItem($this->user(), 10), $id);
            $add($this->auction($this->user()), $id);
        }
        $hero = fn (int $rank, array ...$items) => [
            'investmentRank' => $rank,
            'recommendedItemsList' => array_map(fn ($item) => ['type' => $item[0], 'item_id' => (string) $item[1]], $items),
        ];
        $this->recommendations(['recommended_heroes' => [
            $hero(1, ['auction', 900001]),
            $hero(2, ['market', 900002]),
            $hero(3, ['market', 900001]),
        ]]);

        $shown = $this->actingAs($this->user())->get('/user/dashboard')->assertOk()->viewData('RecommendedItems');

        $this->assertSame(
            ['AuctionItem 900001', 'MarketItem 900002', 'MarketItem 900001'],
            $shown->map(fn ($item) => class_basename($item) . ' ' . $item->id)->all()
        );
    }

    private function recommendations(array $data): void
    {
        File::partialMock()->shouldReceive('json')->once()->with(base_path('python/recommended_items.json'))->andReturn($data);
    }

    public function test_the_sale_notification_opens_the_market_history(): void
    {
        $user = $this->user();
        preg_match('/<a href="([^"]+)" class="notif-link" data-type="purchase"/', $this->actingAs($user)->get('/user/dashboard')->getContent(), $link);

        $this->get($link[1])->assertOk()->assertViewIs('user.market-history');
        $this->get('/market-listings/market-history')->assertNotFound(); // used a model that does not exist
    }
}
