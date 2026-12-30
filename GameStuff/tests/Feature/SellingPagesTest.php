<?php

namespace Tests\Feature;

use App\Models\AuctionTransaction;
use App\Models\MarketTransaction;
use App\Models\User;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

class SellingPagesTest extends CoinTestCase
{
    private const HOSTILE = '</script><b onclick="x">Tom & "Jerry"</b>\'';

    public function test_every_page_works_without_data(): void
    {
        $user = $this->user();
        $this->fakeSteam([]);

        $pages = [
            '/market-listings' => "You don't have any active listings",
            '/user/auction-listings' => 'All items are either active or inactive.',
            '/market/history' => 'No market history',
            '/user/auction-history' => 'No auction history',
            '/market/statistics' => 'No statistics available',
            '/user/auction-statistics' => 'No statistics available',
            '/steam/inventory' => 'You have no tradable Counter-Strike 2 or Dota 2 items.',
        ];
        foreach ($pages as $url => $text) {
            $this->page($url, $user)->assertSee($text);
        }
        $this->page('/market/history?filter=dota2', $user)->assertSee('No items for this game');
    }

    public function test_market_listings_show_each_state(): void
    {
        $seller = $this->user();
        $active = $this->marketItem($seller, 1234567);
        $locked = $this->marketItem($seller, 50);
        $locked->update(['trade_locked_until' => now()->addDays(3)]);

        $html = $this->page('/market-listings', $seller)
            ->assertSee('<strong class="listing-price">1,234,567</strong>', false)
            ->assertSee('id="active-count">1<', false)
            ->assertSee('id="inactive-count">1<', false)
            ->getContent();

        $card = $this->card($html, $active->id);
        $this->assertStringContainsString('Counter-Strike 2', $card);
        $this->assertStringContainsString('action="' . route('user.market-listings.update-price', $active->id) . '"', $card);
        $this->assertStringContainsString('name="_method" value="PUT"', $card);
        $this->assertStringContainsString('action="' . route('item.return', $active->id) . '"', $card);
        $this->assertSame(['Update price' => false, 'Cancel listing' => false], $this->buttons($card));

        $card = $this->card($html, $locked->id);
        $this->assertStringContainsString('Trade lock: ' . $locked->trade_locked_until->format('M j, Y H:i'), $card);
        $this->assertSame(['Update price' => true, 'Trade locked' => true], $this->buttons($card));
    }

    public function test_auction_listings_show_each_state(): void
    {
        $seller = $this->user();
        $active = $this->auction($seller, ['starting_bid' => 1500, 'current_bid' => 1777]);
        $withBid = $this->auction($seller, ['highest_bidder_id' => $this->user()->id]);
        $ended = $this->auction($seller, ['listing_status' => 0, 'starting_bid' => 2500, 'current_bid' => 2777]);
        $locked = $this->auction($seller, ['listing_status' => 0, 'trade_locked_until' => now()->addDay()]);
        $processing = $this->auction($seller, ['listing_status' => 0, 'processing' => 1]);

        $html = $this->page('/user/auction-listings', $seller)
            ->assertSee('id="active-count">2<', false)
            ->assertSee('id="inactive-count">2<', false)
            ->assertSee('id="processing-count">1<', false)
            ->assertSee('Asia/Manila time')
            ->getContent();

        $this->assertStringContainsString('End time: ' . $active->end_time->format('M j, Y H:i'), $this->card($html, $active->id));
        $this->assertSame(['Update starting bid' => false, 'Cancel listing' => false], $this->buttons($this->card($html, $active->id)));

        foreach ([[$active, 1500], [$ended, 2500]] as [$auction, $bid]) {
            $card = $this->card($html, $auction->id);
            $this->assertStringContainsString('<strong class="listing-price">' . number_format($bid) . '</strong>', $card);
            $this->assertStringNotContainsString((string) $auction->current_bid, str_replace(',', '', $card));
            $form = $this->form($card, route('user.auction-listings.update-starting-bid', $auction->id));
            $this->assertStringContainsString('name="_method" value="PUT"', $form);
            $this->assertMatchesRegularExpression('/<input type="number"[^>]* name="starting_bid"\s+value="' . $bid . '"/', $form);
            $this->form($card, route('auction.return', $auction->id));
        }
        $this->assertSame(1, preg_match('/<button[^>]*open-relist-modal[^>]*>/', $this->card($html, $ended->id), $button));
        $this->assertStringContainsString(' data-item-id="' . $ended->id . '"', $button[0]);
        $this->assertStringContainsString(' data-starting-bid="2500"', $button[0]);

        $this->assertStringContainsString('Bidding in progress', $this->card($html, $withBid->id));
        $this->assertStringNotContainsString('<form', $this->card($html, $withBid->id));

        $this->assertSame(['Update starting bid' => false, 'Return item' => false, 'Relist auction' => false], $this->buttons($this->card($html, $ended->id)));
        $this->assertSame(['Update starting bid' => false, 'Trade locked' => true, 'Relist auction' => true], $this->buttons($this->card($html, $locked->id)));

        $this->assertStringContainsString('Status: Processing', $this->card($html, $processing->id));
        $this->assertStringNotContainsString('<form', $this->card($html, $processing->id));
    }

    public function test_the_seller_sees_the_answer_to_a_relist(): void
    {
        $seller = $this->user();
        $auction = $this->auction($seller, ['listing_status' => 0]);
        $relist = fn ($endTime) => $this->actingAs($seller->fresh())->from('/user/auction-listings')->followingRedirects()
            ->post(route('auction.relist', $auction->id), ['item_id' => $auction->id, 'starting_bid' => 20, 'end_time' => $endTime->format('Y-m-d\TH:i')])
            ->assertOk();

        $this->assertMatchesRegularExpression('/role="alert">\s*<p>Auction must end at least 24 hours from now\./', $relist(now()->addHours(16))->getContent());
        // What the page fills in
        $relist(now()->addDay()->addMinutes(10))->assertSee('role="status">Auction relisted successfully.</p>', false);
        $this->assertMatchesRegularExpression('/role="alert">\s*<p>This item is already active\./', $relist(now()->addDays(2))->getContent());
    }

    public function test_market_history_totals_include_pending_trades(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        $this->marketTrade($user, $other, 1000, 'completed');
        $this->marketTrade($user, $other, 500, 'pending');
        $this->marketTrade($other, $user, 2000000, 'completed', 570);

        $page = $this->page('/market/history', $user)
            ->assertSee('These totals include pending trades.')
            ->assertSeeInOrder(['Purchased items', '1,500 GSCoins spent', 'Sold items', '2,000,000 GSCoins earned', '750', 'Average sale:', '2,000,000'])
            ->assertSee('id="purchased-count">2<', false)
            ->assertSee('id="sold-count">1<', false)
            ->assertSee('href="' . route('user.market-statistics') . '"', false)
            ->assertSee('href="' . route('profile.public', $other->username) . '"', false)
            ->assertSee('<th scope="col">Seller</th>', false)
            ->assertSee('<th scope="col">Buyer</th>', false);
        $this->assertSame(3, substr_count($page->getContent(), '<tr data-game="'), 'One row per trade');

        $page = $this->page('/market/history?filter=dota2', $user)->assertSee('<option value="dota2" selected>', false);
        $this->assertSame(1, substr_count($page->getContent(), '<tr data-game="dota2"'));
        $this->assertSame(0, substr_count($page->getContent(), '<tr data-game="cs2"'));
    }

    public function test_auction_history_totals_count_completed_trades_only(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        $this->auctionTrade($user, $other, 1000, 'completed');
        $this->auctionTrade($user, $other, 500, 'pending');

        $this->page('/user/auction-history', $user)
            ->assertSee('These totals count completed trades only.')
            ->assertSee('1,000 GSCoins spent')
            ->assertDontSee('1,500')
            ->assertSee('id="purchased-count">2<', false)
            ->assertSee('<td data-label="Status">Pending</td>', false)
            ->assertSee("You haven't sold any items yet.");
    }

    public function test_statistics_count_by_game_and_by_month(): void
    {
        foreach (['/market/statistics' => 'marketTrade', '/user/auction-statistics' => 'auctionTrade'] as $url => $trade) {
            [$user, $other] = [$this->user(), $this->user()];

            // On the 30th, because February has no such day
            $this->travelTo('2026-02-10');
            $this->$trade($other, $user, 300, 'completed', 570); // a month with only a sale
            $this->travelTo('2026-05-10');
            $this->$trade($user, $other, 1000, 'completed');
            $this->$trade($user, $other, 1000, 'completed');
            $this->$trade($user, $other, 9000, 'pending');
            $this->travelTo('2026-05-30');

            $html = $this->page($url, $user)
                ->assertSeeInOrder(['Purchased items', '2,000 GSCoins spent', 'Sold items', '300 GSCoins earned', 'Net loss', '1,700', '15.0%'])
                ->assertDontSee('Unknown Game')
                ->assertDontSee('Game Counter-Strike')
                ->assertSee('chart.js@4.4.9/', false)
                ->getContent();

            $this->assertRow(['Counter-Strike 2', '2', '0'], $html);
            $this->assertRow(['Dota 2', '0', '1'], $html);
            $this->assertRow(['101-500', '0', '1'], $html);
            // Newest first: month, bought, sold, spent, earned, bought so far, sold so far
            $this->assertRow(['May 2026', '2', '0', '2,000 GSCoins', '0 GSCoins', '2', '1'], $html);
            $this->assertRow(['Feb 2026', '0', '1', '0 GSCoins', '300 GSCoins', '0', '1'], $html);

            // Labels, purchased, sold
            foreach (["'monthlyActivityChart', 'bar', [Feb 2026,May 2026], [0,2], [1,0]", "'monthlyCoinsChart', 'bar', [Feb 2026,May 2026], [0,2000], [300,0]",
                "'timelineChart', 'line', [Feb 2026,May 2026], [0,2], [1,1]"] as $chart) {
                $this->assertStringContainsString('drawChart(' . str_replace("'", '', $chart) . ')', str_replace('"', '', $html));
            }
        }
    }

    public function test_inventory_shows_the_items_and_both_forms(): void
    {
        $user = $this->user();
        $this->fakeSteam([730 => ['AK-47 | Redline'], 570 => ['Arcana Hook']]);

        $page = $this->page('/steam/inventory', $user)
            ->assertSee('2 items')
            ->assertSee('<p class="item-game">Counter-Strike 2</p>', false)
            ->assertSee('<p class="item-game">Dota 2</p>', false)
            ->assertSee('In Asia/Manila time.')
            ->assertDontSee('Sold Out Sticker'); // not tradable

        $this->assertSame(1, preg_match('/data-item="([^"]*AK-47[^"]*)"/', $page->getContent(), $match));
        $fields = json_decode(html_entity_decode($match[1], ENT_QUOTES), true);
        $this->assertSame('AK-47 | Redline', $fields['raw_metadata']['market_name']);
        unset($fields['raw_metadata']);
        $this->assertSame([
            'steam_asset_id' => '9000', 'classid' => '100', 'instanceid' => '0', 'name' => 'AK-47 | Redline', 'icon_url' => 'icon', 'appid' => 730,
            'contextid' => 2, 'rarity' => 'Classified Rifle', 'lore' => 'First Second', 'tags' => 'Rifle, Red',
        ], $fields);
        $forms = [
            'marketplaceForm' => ['steam.items.store', ['price' => 'number']],
            'auctionForm' => ['auction.items.store', ['starting_bid' => 'number', 'buyout_price' => 'number', 'end_time' => 'datetime-local']],
        ];
        $hidden = array_fill_keys(['_token', ...array_keys($fields), 'raw_metadata', 'steam_id'], 'hidden');
        foreach ($forms as $id => [$route, $visible]) {
            $form = $this->form($page->getContent(), route($route));
            $this->assertStringContainsString('<form id="' . $id . '"', $form);
            $this->assertStringContainsString('<input type="hidden" name="steam_id" value="' . $user->steam_id . '">', $form);
            preg_match_all('/<input type="([^"]+)"[^>]*? name="([^"]+)"/', $form, $inputs);
            $this->assertEquals($hidden + $visible, array_combine($inputs[2], $inputs[1])); // name => type
            $this->assertCount(count($hidden + $visible), $inputs[2]);
        }
        $this->assertSame(['List item' => false], $this->buttons($this->content($page->getContent())));

        // What the script loads: JSON with the page in it
        $json = $this->getJson('/steam/inventory?search=hook&game=570&page=1', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJson(['success' => true, 'pagination' => ['totalItems' => 1]])->json('html');
        $this->assertStringContainsString('Arcana Hook', $this->content($json));
        $this->assertStringContainsString('1 item for "hook"', $this->content($json));
        $this->assertStringContainsString('value="hook"', $this->content($json));
    }

    public function test_inventory_pages_and_search_without_a_result(): void
    {
        $user = $this->user();
        $this->fakeSteam([730 => array_map(fn ($number) => "Item {$number}", range(1, 100))]);

        $this->page('/steam/inventory?game=730&page=2&search=Item', $user)
            ->assertSee('Page 2 of 3')
            ->assertSee('href="?game=730&amp;page=3&amp;search=Item" class="nav-btn">Next', false)
            ->assertSee('href="?game=730&amp;page=1&amp;search=Item" class="nav-btn">Previous', false)
            ->assertSee('href="?game=570&amp;page=1&amp;search=Item" class="nav-btn"', false);

        // Past the last page
        $html = $this->content($this->page('/steam/inventory?game=730&page=4&search=Item', $user)->getContent());
        $this->assertTabs($html);
        $this->assertStringContainsString('No items on this page', $html);
        $this->assertStringContainsString('<a href="?game=730&amp;page=1&amp;search=Item">Go to the first page</a>', $html);
        $this->assertStringNotContainsString('No items found', $html);

        $page = $this->page('/steam/inventory?search=' . urlencode(self::HOSTILE), $user)
            ->assertSeeInOrder(['No items match', self::HOSTILE, 'Try different keywords.'])
            ->assertDontSee('<b onclick', false);
        $this->assertTabs($page->getContent());
    }

    public function test_inventory_keeps_the_tabs_when_a_game_has_no_items_or_steam_fails(): void
    {
        $user = $this->user();
        $this->fakeSteam([730 => ['AK-47'], 570 => []]);

        $html = $this->content($this->page('/steam/inventory?game=570', $user)->getContent());
        $this->assertTabs($html);
        $this->assertStringContainsString('You have no tradable Dota 2 items.', $html);
        $this->assertStringNotContainsString('private', $html);

        $this->fakeSteam([730 => ['AK-47'], 570 => null]);
        $html = $this->content($this->page('/steam/inventory', $user)->getContent());
        $this->assertStringContainsString('We could not load your Dota 2 items from Steam.', $html);
        $this->assertStringContainsString('AK-47', $html);

        $html = $this->content($this->page('/steam/inventory?game=570', $user)->getContent());
        $this->assertTabs($html);
        $this->assertStringContainsString('We could not load your Dota 2 items from Steam.', $html);
        $this->assertStringNotContainsString('You have no tradable', $html);

        Http::swap(new Factory());
        Http::preventStrayRequests();
        Http::fake(['steamcommunity.com/*' => fn () => throw new \Exception('secret detail')]);
        $page = $this->page('/steam/inventory', $user)->assertDontSee('secret detail')->assertDontSee('App ID');
        $this->assertTabs($page->getContent());
        $page->assertSee('Counter-Strike 2 and Dota 2 items from Steam');
    }

    public function test_a_trade_banned_user_cannot_open_the_forms(): void
    {
        $user = $this->user();
        $user->update(['trade_disabled' => 1, 'trade_ban_reason' => self::HOSTILE, 'trade_ban_ends_at' => '2030-01-02 03:04:00']);
        $this->fakeSteam([730 => ['AK-47']]);

        $page = $this->page('/steam/inventory', $user)
            ->assertSee('You are trade banned.')
            ->assertSee('Reason: ' . self::HOSTILE)
            ->assertDontSee('<b onclick', false)
            ->assertSee('Ends: Jan 02, 2030 03:04');
        $this->assertSame(['List item' => true], $this->buttons($this->content($page->getContent())));

        $json = $this->get('/steam/inventory', ['X-Requested-With' => 'XMLHttpRequest'])->json('html');
        $this->assertSame(['List item' => true], $this->buttons($this->content($json)));
    }

    public function test_text_from_others_stays_escaped(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        $other->update(['username' => self::HOSTILE]);
        $text = ['name' => self::HOSTILE, 'rarity' => self::HOSTILE];
        $this->fakeSteam([730 => [self::HOSTILE]]);

        $this->marketItem($user, 5)->update($text);
        $this->auction($user, $text + ['listing_status' => 0]);
        $this->marketTrade($user, $other, 5, 'completed')->item->update($text);
        $this->auctionTrade($user, $other, 5, 'completed')->auctionItem->update($text);

        foreach (['/market-listings', '/user/auction-listings', '/market/history', '/user/auction-history', '/steam/inventory'] as $url) {
            $this->page($url, $user)->assertSee(self::HOSTILE)->assertDontSee('<b onclick', false)->assertDontSee(e(e(self::HOSTILE)), false);
        }
    }

    private function page(string $url, User $user): TestResponse
    {
        return $this->actingAs($user->fresh())->get($url)->assertOk()
            ->assertSee('css/app.css')->assertSee('class="side-nav"', false)->assertDontSee('<style', false);
    }

    /** @param array $games app id => item names, null when Steam refuses; every game also gets an item that cannot be traded */
    private function fakeSteam(array $games): void
    {
        $answer = function (int $appid) use ($games) {
            $names = array_key_exists($appid, $games) ? $games[$appid] : [];
            if ($names === null) {
                return Http::response(null, 403);
            }
            $assets = $descriptions = [];
            foreach ([...$names, 'Sold Out Sticker'] as $i => $name) {
                $assets[] = ['assetid' => (string) (9000 + $i), 'classid' => (string) (100 + $i), 'instanceid' => '0'];
                $descriptions[] = [
                    'classid' => (string) (100 + $i), 'instanceid' => '0', 'market_name' => $name, 'icon_url' => 'icon', 'type' => 'Classified Rifle',
                    'tradable' => $name === 'Sold Out Sticker' ? 0 : 1,
                    'descriptions' => [['value' => 'First'], ['value' => 'Second']],
                    'tags' => [['localized_tag_name' => 'Rifle'], ['localized_tag_name' => 'Red']],
                ];
            }

            return Http::response(['success' => 1, 'assets' => $assets, 'descriptions' => $descriptions]);
        };

        Http::swap(new Factory());
        Http::preventStrayRequests();
        Http::fake([
            'steamcommunity.com/inventory/*/730/*' => $answer(730),
            'steamcommunity.com/inventory/*/570/*' => $answer(570),
        ]);
    }

    private function marketTrade(User $buyer, User $seller, int $price, string $status, int $appid = 730): MarketTransaction
    {
        $item = $this->marketItem($seller, $price);
        $item->update(['appid' => $appid, 'bot_status' => 'delivered', 'is_sold' => 1]);

        return MarketTransaction::create(['market_item_id' => $item->id, 'buyer_id' => $buyer->id, 'seller_id' => $seller->id, 'price' => $price, 'status' => $status]);
    }

    private function auctionTrade(User $buyer, User $seller, int $price, string $status, int $appid = 730): AuctionTransaction
    {
        $item = $this->auction($seller, ['appid' => $appid, 'bot_status' => 'delivered', 'is_sold' => 1]);

        return AuctionTransaction::create(['auction_item_id' => $item->id, 'buyer_id' => $buyer->id, 'seller_id' => $seller->id, 'price' => $price, 'status' => $status]);
    }

    private function card(string $html, int $id): string
    {
        $this->assertSame(1, preg_match('/<article class="item-card" data-item-id="' . $id . '".*?<\/article>/s', $html, $match), "No card for item {$id}");

        return $match[0];
    }

    /** The one form that posts to this address */
    private function form(string $html, string $action): string
    {
        $this->assertSame(1, preg_match_all('/<form [^>]*action="' . preg_quote($action, '/') . '".*?<\/form>/s', $html, $matches), "Not one form to {$action}");

        return $matches[0][0];
    }

    /** The buttons of the item cards: text => disabled */
    private function buttons(string $html): array
    {
        preg_match_all('/<button type="(?:submit|button)" class="btn(?: list-btn| open-relist-modal)?"([^>]*)>\s*(.*?)\s*<\/button>/s', $html, $matches, PREG_SET_ORDER);

        return array_column(array_map(fn ($match) => [$match[2], (bool) preg_match('/\sdisabled\b/', $match[1])], $matches), 1, 0);
    }

    /** The part of the inventory page that the script replaces */
    private function content(string $html): string
    {
        $this->assertSame(1, preg_match('/<div id="inventoryContent".*?(?=<dialog)/s', $html, $match));

        return $match[0];
    }

    private function assertTabs(string $html): void
    {
        foreach (['all' => 'All games', '730' => 'Counter-Strike 2', '570' => 'Dota 2'] as $game => $name) {
            $this->assertMatchesRegularExpression("/<a href=\"\?game={$game}&amp;page=1[^>]*>{$name}<\/a>/", $html);
        }
    }

    private function assertRow(array $cells, string $html): void
    {
        // An amount with its coin reads as "300 GSCoins"
        $html = preg_replace('/<span class="coins">\s*<svg class="coin".*?<\/svg>\s*([\d,]+) <span class="visually-hidden">GSCoins<\/span><\/span>\s*/s', '$1 GSCoins', $html);
        $cells = array_map(fn ($cell) => '<td[^>]*>(?:<strong>)?' . preg_quote($cell, '/') . '(?:<\/strong>)?<\/td>\s*', $cells);
        $this->assertMatchesRegularExpression('/<tr>\s*' . implode('', $cells) . '<\/tr>/', $html);
    }
}
