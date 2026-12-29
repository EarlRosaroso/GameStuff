<?php

namespace Tests\Feature;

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
                ->assertSee('Counter-Strike 2, ★ Covert Knife')
                ->assertDontSee('value="7300"', false)
                ->assertSee('background: #a03038', false)
                ->assertSee('background: #4a434d', false);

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

            return trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('/<script>.*?<\/script>/s', '', $match[0] ?? ''))));
        };

        $this->assertSame('', $strip());
        $add('Ended', now()->subMinute());
        $this->assertSame('', $strip());

        $add('Fourth', now()->addDays(9));
        $add('Third', now()->addHours(51));
        $add('First', now()->addMinutes(312), ['highest_bidder_id' => $this->user()->id, 'current_bid' => 2350]);
        $add('Second', now()->addHours(20));
        $this->assertSame(
            'Ends in 5h 12m First Bid 2,350 Ends in 20h 0m Second Starting bid 10 Ends in 2d 3h Third Starting bid 10',
            $strip()
        );
        $this->get('/user/dashboard')->assertSee('href="' . route('user.view-auction-item', [730, 2, 3, 1]) . '" class="ending-item"', false);
    }

    public function test_the_menu_opens_the_market_sections_and_asks_for_steam(): void
    {
        $user = $this->user(2450, 300);
        $this->actingAs($user)->get('/user/dashboard')
            ->assertSee('href="' . route('user.dashboard') . '#auction"', false)
            ->assertSee('href="' . route('user.dashboard') . '#recommended"', false)
            ->assertSeeInOrder(['2,450', '300 on hold'])
            ->assertDontSee('showSteamLoginModal');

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

    public function test_the_sale_notification_opens_the_market_history(): void
    {
        $user = $this->user();
        preg_match('/<a href="([^"]+)" class="notif-link" data-type="purchase"/', $this->actingAs($user)->get('/user/dashboard')->getContent(), $link);

        $this->get($link[1])->assertOk()->assertViewIs('user.market-history');
        $this->get('/market-listings/market-history')->assertRedirect(route('user.dashboard')); // used a model that does not exist
    }
}
