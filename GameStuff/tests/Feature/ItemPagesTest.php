<?php

namespace Tests\Feature;

use App\Models\AuctionBid;
use App\Models\AuctionTransaction;
use App\Models\MarketTransaction;
use App\Models\User;
use App\Models\UserRating;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;

class ItemPagesTest extends CoinTestCase
{
    private const HOSTILE = '</script><b onclick="x">Tom & "Jerry"</b>';

    public function test_item_page_shows_the_state_that_fits_the_visitor(): void
    {
        $seller = $this->user(5000);
        UserRating::create(['rater_id' => $this->user()->id, 'seller_id' => $seller->id, 'rating' => 4]);
        $item = $this->marketItem($seller, 1250);
        $item->update(['rarity' => '★ Covert Knife', 'tags' => 'Knife, Factory New', 'lore' => 'A sharp one.']);

        $this->page($this->itemUrl())
            ->assertSee('app-guest')
            ->assertSee('Sign in to purchase')
            ->assertSee('id="sellerLoginModal"', false)
            ->assertSeeInOrder(['★ Covert Knife', '1,250', $seller->username, '4.0/5 (1 rating)', '<li>Knife</li>', '<li>Factory New</li>', 'A sharp one.'], false)
            ->assertSeeInOrder(['<dt>Listed</dt>', now()->format('M j, Y')], false)
            ->assertSee('--rarity: #d03a45', false)
            ->assertDontSee('id="buyForm"', false)
            ->assertDontSee('Rate this seller');

        $buyer = $this->user(2000);
        $this->purchase($buyer, $seller);
        $page = $this->page($this->itemUrl(), $buyer)
            ->assertSee('action="' . route('item.buy', $item->id) . '"', false)
            ->assertSee('Balance after purchase: 750 GSCoins')
            ->assertSee('Rate this seller');
        $this->assertBuyButton($page, 'Purchase now', false);

        $page = $this->page($this->itemUrl(), $this->user(1000))
            ->assertSee('250 GSCoins')
            ->assertSee('4.0/5 (1 rating)')
            ->assertDontSee('Rate this seller')
            ->assertDontSee('item-rate-star')
            ->assertSee('href="' . route('topup.page') . '" class="btn"', false);
        $this->assertBuyButton($page, 'Not enough coins', true);

        $this->page($this->itemUrl(), $seller)
            ->assertSee('You cannot purchase your own listed item.')
            ->assertDontSee('id="buyForm"', false)
            ->assertDontSee('Rate this seller');

        $this->page($this->itemUrl(), $this->without('steam_id'))
            ->assertSee('Connect Steam')
            ->assertDontSee('id="buyForm"', false);

        $this->page($this->itemUrl(), $this->banned())
            ->assertSee('You are trade banned until an unknown time.')
            ->assertDontSee('id="buyForm"', false);

        $item->update(['bot_status' => 'trading']);
        $this->assertBuyButton($this->page($this->itemUrl(), $this->user(2000)), 'Item being traded', true);

        $item->update(['bot_status' => 'delivered']);
        foreach ([null, $this->user(2000)] as $visitor) {
            $this->page($this->itemUrl(), $visitor)
                ->assertSee('Item Sold')
                ->assertSee('id="exitCountdown"', false)
                ->assertDontSee('id="buyForm"', false);
        }
    }

    public function test_a_buyer_can_rate_the_seller_and_change_the_rating(): void
    {
        foreach ([false, true] as $auction) {
            [$buyer, $seller] = [$this->user(), $this->user()];
            $this->purchase($buyer, $seller, 'completed', $auction);

            foreach ([2, 5] as $rating) {
                $this->rate($buyer, $seller, $rating)->assertOk()->assertJson(['success' => true, 'rating' => $rating]);
                $this->assertSame([$rating], $seller->ratingsReceived()->pluck('rating')->all());
            }
        }
    }

    public function test_only_a_buyer_can_rate_the_seller(): void
    {
        [$visitor, $seller] = [$this->user(), $this->user()];
        $refused = fn () => $this->rate($visitor, $seller, 1)->assertStatus(403)
            ->assertExactJson(['success' => false, 'message' => 'You can only rate a seller after you buy something from them.']);

        $refused();
        foreach ([false, true] as $auction) {
            Cache::flush(); // skip the limit of 10 a minute
            foreach (['pending', 'failed'] as $status) {
                $this->purchase($visitor, $seller, $status, $auction);
                $refused();
            }
            $this->purchase($visitor, $this->user(), 'completed', $auction); // from another seller
            $refused();
            $this->purchase($this->user(), $seller, 'completed', $auction); // by another buyer
            $refused();
            $this->purchase($seller, $visitor, 'completed', $auction); // the other way around
            $refused();
        }
        $this->assertSame(0, $seller->ratingsReceived()->count());

        UserRating::create(['rater_id' => $visitor->id, 'seller_id' => $seller->id, 'rating' => 4]); // from before this rule
        $refused();
        $this->assertSame([4], $seller->ratingsReceived()->pluck('rating')->all());
    }

    public function test_ratings_have_a_limit_per_user(): void
    {
        [$buyer, $other, $seller] = [$this->user(), $this->user(), $this->user()];
        $this->purchase($buyer, $seller);
        $this->purchase($other, $seller);
        $rating = fn () => (int) UserRating::where('rater_id', $buyer->id)->sole()->rating;

        $this->freezeTime();
        for ($i = 0; $i < 10; $i++) {
            $this->rate($buyer, $seller, 2)->assertOk();
        }
        // As the page sends it: without a header that asks for JSON
        $this->call('POST', '/user/rate', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => '*/*'], json_encode(['seller_id' => $seller->id, 'rating' => 5]))
            ->assertStatus(429)->assertHeader('Retry-After', 60)
            ->assertExactJson(['success' => false, 'message' => 'You are rating too fast. Please wait a minute and try again.']);
        $this->assertSame(2, $rating());

        // Neither the other actions nor the other users are limited
        $this->postJson('/messages/store')->assertStatus(422);
        $this->postJson('/reports')->assertStatus(422);
        $this->rate($other, $seller, 4)->assertOk();

        $this->travel(61)->seconds();
        $this->rate($buyer, $seller, 5)->assertOk();
        $this->assertSame(5, $rating());
    }

    public function test_a_missing_item_shows_a_message(): void
    {
        foreach ([null, $this->user(100)] as $visitor) {
            $this->page('/item/730/9/9/9', $visitor, false)
                ->assertSee('Item Not Found')
                ->assertDontSee('id="buyForm"', false)
                ->assertDontSee('item:join')
                ->assertDontSee('socket.io');
        }
    }

    public function test_only_signed_in_visitors_join_the_viewers_of_an_item(): void
    {
        $item = $this->marketItem($seller = $this->user(), 5);
        $join = "socket.emit('item:join', { itemId: {$item->id} })";

        foreach ([$seller, $this->user(100)] as $visitor) {
            $this->page($this->itemUrl(), $visitor)
                ->assertSee($join, false)
                ->assertSeeInOrder(['socket.io.min.js', 'function connectChat()', 'connectChat()'], false)
                ->assertDontSee('view_session_id');
        }
        $this->page($this->itemUrl())->assertDontSee('item:join')->assertDontSee('socket.io');

        $item->update(['bot_status' => 'delivered']);
        $this->page($this->itemUrl(), $seller)->assertDontSee('item:join')->assertDontSee('socket.io');
    }

    public function test_the_old_viewer_routes_are_gone(): void
    {
        $this->actingAs($this->user());
        foreach (['join', 'leave', 'notify-trading'] as $action) {
            $this->postJson("/api/item-view/$action")->assertStatus(405); // only the GET fallback is left there
        }
        foreach (['viewer-count', 'active-viewers'] as $list) {
            $this->getJson("/api/item-view/$list/1")->assertRedirect(route('user.dashboard')); // the fallback route
        }
    }

    public function test_an_open_auction_offers_the_bid_form_only_to_bidders(): void
    {
        $this->travelTo(now()->startOfMinute());
        $seller = $this->user();
        $bidder = $this->user(100);
        $auction = $this->auction($seller, ['current_bid' => 2350, 'highest_bidder_id' => $bidder->id, 'end_time' => now()->addMinutes(312)]);
        AuctionBid::create(['auction_item_id' => $auction->id, 'user_id' => $bidder->id, 'amount' => 2350]);

        $this->page($this->auctionUrl(), $bidder)
            ->assertSeeInOrder(['Current bid', '2,350', 'Ends in', '5h 12m'])
            ->assertSee('action="' . route('auction.place-bid', $auction->id) . '"', false)
            ->assertSee('<span id="auction-current-bid">2,350</span> <span class="visually-hidden">GSCoins</span>', false) // a live update keeps the coin
            ->assertSee('min="2351"', false)
            ->assertSeeInOrder(['data-step="50"', 'data-step="100"', 'data-step="250"'], false)
            ->assertSee('I understand that this amount will be locked and cannot be used for other purchases.')
            ->assertSee('id="auction-confirmBidBtn" disabled', false)
            ->assertSee('class="auction-bid-entry your-bid"', false)
            ->assertSee('<meta name="csrf-token"', false)
            ->assertDontSee('Buy now');
        $this->page("/auction/{$auction->id}", $bidder);

        $this->page($this->auctionUrl(), $this->user())->assertDontSee('auction-bid-entry your-bid"', false);

        $blocked = [
            'Please sign in to place a bid.' => null,
            'You cannot bid on your own auction.' => $seller,
            'You need to link your GameStuff account to Steam before bidding.' => $this->without('steam_id'),
            'You are trade banned until an unknown time.' => $this->banned(),
        ];
        foreach ($blocked as $message => $visitor) {
            $this->page($this->auctionUrl(), $visitor)
                ->assertSee($message)
                ->assertSee('2,350')
                ->assertDontSee('id="auction-bidForm"', false);
        }
    }

    public function test_an_auction_shows_its_buyout_price_only_when_it_counts(): void
    {
        $bidder = $this->user(100);
        $auction = $this->auction($this->user(), ['buyout_price' => 4500]);

        $this->page($this->auctionUrl(), $bidder)
            ->assertSeeInOrder(['<dt>Starting bid</dt>', '<dt>Buyout price</dt>', '4,500'], false)
            ->assertSee('A bid of 4,500 GSCoins or more buys the item at once for 4,500 GSCoins.')
            ->assertSee('id="auction-buyoutModal"', false)
            ->assertSee('<strong>4,500 GSCoins</strong>', false)
            ->assertSee('<button type="submit" form="auction-bidForm" id="auction-buyoutBtn"', false)
            ->assertSee('const buyoutPrice = 4500;', false);

        $noDialog = fn ($page) => $page->assertDontSee('buys the item at once')->assertDontSee('id="auction-buyoutModal"', false);
        $noDialog($this->page($this->auctionUrl()))->assertSee('<dt>Buyout price</dt>', false); // a guest

        $auction->update(['listing_status' => 0]);
        $noDialog($this->page($this->auctionUrl(), $bidder))->assertSee('<dt>Buyout price</dt>', false);

        foreach ([[10, null], [4500, 4500], [5000, 4500]] as [$start, $buyout]) {
            $auction->update(['listing_status' => 1, 'starting_bid' => $start, 'current_bid' => $start, 'buyout_price' => $buyout]);
            $noDialog($this->page($this->auctionUrl(), $bidder))
                ->assertSee('id="auction-bidForm"', false)
                ->assertDontSee('Buyout price')
                ->assertSee('const buyoutPrice = null;', false);
        }
    }

    public function test_an_ended_auction_shows_its_result(): void
    {
        $winner = $this->user(100);
        $auction = $this->auction($this->user(), ['listing_status' => 0]);
        $this->page($this->auctionUrl(), $winner)
            ->assertSee('No bids were placed.')
            ->assertDontSee('id="auction-bidForm"', false);

        $auction->update(['highest_bidder_id' => $winner->id, 'current_bid' => 900]);
        $this->page($this->auctionUrl())
            ->assertSeeInOrder(['Winning bid', '900', 'Ended', $winner->username, 'No further bids can be placed.']);

        // Past its end time, but not closed yet by the hourly job
        $auction->update(['listing_status' => 1, 'end_time' => now()->subMinute()]);
        $this->page($this->auctionUrl(), $this->user(5000))
            ->assertSee('Auction ended')
            ->assertDontSee('id="auction-bidForm"', false);
    }

    public function test_only_the_winner_of_an_ended_auction_can_claim_the_item(): void
    {
        $seller = $this->user();
        $winner = $this->user();
        $auction = $this->auction($seller, ['current_bid' => 1234567, 'highest_bidder_id' => $winner->id]);
        $url = "/auction/{$auction->id}/receive";
        $neutral = fn ($visitor) => $this->page($url, $visitor)
            ->assertSee('href="' . route('auction.show', $auction->id) . '"', false)
            ->assertDontSee('You won this auction')
            ->assertDontSee('Auction Won')
            ->assertDontSee('auction-won-receiveForm');

        $neutral($winner); // still running

        $auction->update(['listing_status' => 0]);
        $neutral($seller);
        $neutral($this->user());

        $this->page($url, $winner)
            ->assertSeeInOrder(['You won this auction', '1,234,567', 'Receive item', 'Winner', 'Holding'])
            ->assertSee('action="' . route('auction.receive', $auction->id) . '"', false)
            ->assertSee('id="auction-won-receiveFailedModal"', false);

        $auction->update(['bot_status' => 'delivered']);
        $this->page($url, $winner)
            ->assertSee('Item already received')
            ->assertDontSee('auction-won-receiveForm');
        $neutral($this->user());
    }

    public function test_text_from_users_stays_escaped(): void
    {
        $text = array_fill_keys(['name', 'rarity', 'tags', 'lore'], self::HOSTILE);
        $seller = $this->user();
        $winner = $this->user(5000);
        $seller->update(['username' => self::HOSTILE]);
        $this->marketItem($seller, 5)->update($text);
        $auction = $this->auction($seller, $text + ['listing_status' => 0, 'highest_bidder_id' => $winner->id]);

        foreach ([$this->itemUrl(), $this->auctionUrl(), "/auction/{$auction->id}/receive"] as $url) {
            $html = $this->page($url, $winner)
                ->assertSee(self::HOSTILE)
                ->assertDontSee(self::HOSTILE, false)
                ->assertDontSee(e(e(self::HOSTILE)), false)
                ->getContent();
            $this->assertStringNotContainsString('<b onclick', $html);
        }
        $this->page($this->auctionUrl(), $seller->fresh())->assertDontSee('<b onclick', false); // the name is in its script
    }

    /** Every state of every page: shared layout, no copied styling, the right game name */
    private function page(string $url, ?User $visitor = null, bool $withItem = true): TestResponse
    {
        $visitor ? $this->actingAs($visitor->fresh()) : $this->app['auth']->logout();

        $page = $this->get($url)->assertOk()->assertSee('css/app.css')->assertDontSee('<style', false);

        return $withItem && !str_contains($page->getContent(), 'Item Sold') ? $page->assertSee('<dd>Counter-Strike 2</dd>', false) : $page;
    }

    private function rate(User $rater, User $seller, int $rating): TestResponse
    {
        return $this->actingAs($rater)->postJson('/user/rate', ['seller_id' => $seller->id, 'rating' => $rating]);
    }

    private function purchase(User $buyer, User $seller, string $status = 'completed', bool $auction = false): void
    {
        $purchase = ['buyer_id' => $buyer->id, 'seller_id' => $seller->id, 'price' => 5, 'status' => $status];
        $auction
            ? AuctionTransaction::create($purchase + ['auction_item_id' => $this->auction($seller)->id])
            : MarketTransaction::create($purchase + ['market_item_id' => 1]);
    }

    private function assertBuyButton(TestResponse $page, string $label, bool $disabled): void
    {
        $this->assertSame(1, preg_match('/<button[^>]*id="buyButton"[^>]*>\s*' . $label . '/', $page->getContent(), $match), "No button \"$label\"");
        $this->assertSame($disabled, (bool) preg_match('/\sdisabled\s/', $match[0]), $label);
    }

    private function itemUrl(): string
    {
        return route('user.view-item', [730, 2, 3, 1]);
    }

    private function auctionUrl(): string
    {
        return route('user.view-auction-item', [730, 2, 3, 1]);
    }

    private function without(string $field): User
    {
        return tap($this->user(5000))->update([$field => null]);
    }

    private function banned(): User
    {
        return tap($this->user(5000))->update(['trade_disabled' => 1]);
    }
}
