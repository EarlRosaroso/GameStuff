<?php

namespace Tests\Feature;

use App\Models\AuctionItem;
use App\Models\Notification;
use App\Models\User;
use App\Models\WatchlistItem;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class WatchlistTest extends CoinTestCase
{
    private function listed($item, array $attributes = [])
    {
        return tap($item->forceFill($attributes + ['trade_locked_until' => now()->subDay()]))->save();
    }

    private function watch(User $user, $item, $watch = 1)
    {
        return $this->actingAs($user->fresh())->postJson($this->url($item), ['watch' => $watch]);
    }

    private function url($item): string
    {
        return '/watchlist/' . ($item instanceof AuctionItem ? 'auction' : 'market') . "/{$item->id}";
    }

    /** What the buttons of an item do on a page: 1 adds, 0 removes */
    private function buttons(?User $user, string $page, $item): array
    {
        $user ? $this->actingAs($user->fresh()) : auth()->logout();
        $html = $this->get($page)->assertOk()->getContent();
        preg_match_all('/action="[^"]*' . preg_quote($this->url($item), '/') . '".*?name="watch" value="(\d)"/s', $html, $buttons);

        return $buttons[1];
    }

    /** Runs the command and returns who was notified in this run */
    private function notified(): array
    {
        $last = Notification::max('id') ?? 0;
        $this->artisan('app:notify-ending-auctions')->assertSuccessful();

        return Notification::where('id', '>', $last)->where('type', 'auction_ending')->pluck('user_id')->all();
    }

    public function test_a_user_adds_and_removes_items_of_both_kinds(): void
    {
        [$user, $other, $seller] = [$this->user(), $this->user(), $this->user()];
        $auction = $this->listed($this->auction($seller));
        $market = $this->listed($this->marketItem($seller, 10), ['id' => $auction->id]); // ids of the tables overlap

        $this->watch($user, $auction)->assertNoContent();
        $this->watch($user, $auction)->assertNoContent(); // a double click
        $this->watch($other, $auction)->assertNoContent();
        $this->assertSame([[null, $auction->id]], $user->watchlist()->get()->map(fn ($row) => [$row->market_item_id, $row->auction_item_id])->all());
        $this->assertSame([true, false], [$user->fresh()->watches($auction), $user->fresh()->watches($market)]);

        $this->watch($user, $market)->assertNoContent();
        $this->watch($user, $auction, 0)->assertNoContent();
        $this->watch($user, $auction, 0)->assertNoContent();
        $this->assertSame([false, true], [$user->fresh()->watches($auction), $user->fresh()->watches($market)]);
        $this->assertTrue($other->fresh()->watches($auction));
    }

    public function test_bad_requests_change_nothing(): void
    {
        $seller = $this->user();
        $auction = $this->auction($seller);

        $this->postJson($this->url($auction), ['watch' => 1])->assertUnauthorized();
        $this->get('/watchlist')->assertRedirect('/login');
        $this->watch($seller, $auction)->assertForbidden();
        $this->watch($this->user(), $auction, 'x')->assertUnprocessable();
        $this->postJson($this->url($auction))->assertUnprocessable();
        $this->postJson('/watchlist/auction/' . ($auction->id + 1), ['watch' => 1])->assertNotFound();
        $this->postJson("/watchlist/user/{$auction->id}", ['watch' => 1])->assertMethodNotAllowed(); // only the fallback route matches

        $this->assertSame(0, WatchlistItem::count());
    }

    public function test_cards_and_item_pages_have_the_button(): void
    {
        [$user, $seller] = [$this->user(), $this->user()];
        $auction = $this->listed($this->auction($seller));
        $market = $this->listed($this->marketItem($seller, 10));
        $profile = "/profile/{$seller->username}";
        $pages = [
            ['/user/dashboard', $auction, 2], // ending soon and the list
            ['/user/dashboard', $market, 1],
            [$profile, $auction, 1],
            [$profile, $market, 1],
            ['/auction-item/730/2/3/1', $auction, 1],
            ["/auction/{$auction->id}", $auction, 1],
            ['/item/730/2/3/1', $market, 1],
        ];

        foreach ([1, 0] as $value) {
            foreach ($pages as [$page, $item, $count]) {
                $this->assertSame(array_fill(0, $count, (string) $value), $this->buttons($user, $page, $item), $page);
                $this->assertSame([], $this->buttons($seller, $page, $item), "own item on {$page}");
                $this->assertSame([], $this->buttons($this->admin(), $page, $item), "admin on {$page}");
            }
            $this->watch($user, $auction);
            $this->watch($user, $market);
        }
        foreach (['/', $profile, '/auction-item/730/2/3/1', '/item/730/2/3/1'] as $page) {
            $this->assertSame([[], []], [$this->buttons(null, $page, $auction), $this->buttons(null, $page, $market)], "guest on {$page}");
        }
    }

    public function test_the_page_shows_watched_items_while_they_are_on_the_market(): void
    {
        [$user, $seller] = [$this->user(), $this->user()];
        $shown = fn () => $this->actingAs($user->fresh())->get('/watchlist')->assertOk()
            ->viewData('watched')->map(fn ($row) => ($row->marketItem ?? $row->auctionItem)->name)->all();

        $this->get('/')->assertDontSee(route('watchlist'));
        $this->assertSame([], $shown());
        $this->get('/watchlist')->assertSee('No watched items on sale')
            ->assertSee('href="' . route('watchlist') . '" class="menu-item"', false);

        $this->listed($this->marketItem($seller, 10), ['name' => 'Not watched']);
        $auction = $this->listed($this->auction($seller), ['name' => 'Auction']);
        $market = $this->listed($this->marketItem($seller, 10), ['name' => 'Market']);
        foreach ([$auction, $market] as $item) {
            $this->watch($user, $item);
        }
        $this->watch($this->user(), $auction);
        $this->assertSame(['Market', 'Auction'], $shown());

        foreach ([['bot_status' => 'delivered'], ['takedown_reason' => 'Fake'], ['trade_locked_until' => now()->addDay()]] as $hidden) {
            $old = $market->only(array_keys($hidden));
            $market->forceFill($hidden)->save();
            $this->assertSame(['Auction'], $shown(), key($hidden));
            $market->forceFill($old)->save();
        }
        $market->update(['bot_status' => 'trading']); // also on the market page
        foreach ([['listing_status' => 0], ['end_time' => now()->subMinute()], ['takedown_reason' => 'Fake'], ['bot_status' => 'returned']] as $hidden) {
            $old = $auction->only(array_keys($hidden));
            $auction->forceFill($hidden)->save();
            $this->assertSame(['Market'], $shown(), key($hidden));
            $auction->forceFill($old)->save();
        }
        $this->assertSame(['Market', 'Auction'], $shown()); // relisted
    }

    public function test_the_pages_do_not_query_for_each_item(): void
    {
        [$user, $seller] = [$this->user(), $this->user()];
        $add = function (int $count) use ($user, $seller) {
            foreach (range(1, $count) as $i) {
                $user->watchlist()->create(['auction_item_id' => $this->listed($this->auction($seller))->id]);
                $user->watchlist()->create(['market_item_id' => $this->listed($this->marketItem($seller, 10))->id]);
            }
        };
        $queries = function (string $page) use ($user) {
            $this->actingAs($user->fresh());
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($page)->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $add(3); // fills the auctions that end soon
        $few = [$queries('/watchlist'), $queries('/user/dashboard')];
        $add(10);
        $this->assertSame($few, [$queries('/watchlist'), $queries('/user/dashboard')]);

        $this->get('/watchlist')->assertSee('Page 1 of 2');
        $this->assertCount(2, $this->get('/watchlist?page=2')->viewData('watched'));
        $this->get('/watchlist?page=9')->assertRedirect('/watchlist?page=2');
    }

    public function test_watchers_are_notified_once_for_each_run_of_an_auction(): void
    {
        $this->travelTo(now()->startOfMinute());
        [$user, $other, $seller] = [$this->user(), $this->user(), $this->user()];
        $auction = $this->auction($seller, ['name' => 'Knife', 'end_time' => now()->addMinutes(61)]);
        $this->watch($user, $auction);
        $this->watch($other, $auction);

        $this->assertSame([], $this->notified());
        $this->travel(1)->minutes();
        $this->assertEqualsCanonicalizing([$user->id, $other->id], $this->notified());
        $this->assertSame([], $this->notified());
        $this->watch($user, $auction, false);
        $this->watch($user, $auction);
        $this->assertSame([], $this->notified());

        $notification = $user->notifications()->sole();
        $message = "The auction for 'Knife' on your watchlist ends at {$auction->end_time->format('g:i A')}.";
        $this->assertSame(['item' => 'Knife', 'item_id' => $auction->id, 'message' => $message], $notification->data);
        $this->app->terminate();
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/emit-auction')
            && $request->data() === ['userId' => $user->id, 'type' => 'auction_ending', 'payload' => $notification->data]);
        $this->actingAs($user)->get('/notifications')->assertOk()
            ->assertSeeInOrder(['data-type="auction_ending"', 'href="' . route('auction.show', $auction->id) . '"', 'Auction ending soon', e($message)], false);
        $this->getJson('/api/notifications')->assertJsonFragment(['type' => 'auction_ending', 'item_id' => $auction->id, 'message' => $message]);

        $auction->update(['end_time' => now()->addDay()]); // relisted
        $this->assertSame([], $this->notified());
        $this->travelTo($auction->end_time->subMinutes(30));
        $this->assertEqualsCanonicalizing([$user->id, $other->id], $this->notified());
    }

    public function test_nobody_is_notified_about_other_auctions(): void
    {
        [$user, $seller] = [$this->user(), $this->user()];
        $soon = ['end_time' => now()->addMinutes(30)];
        $this->auction($seller, $soon); // not watched
        $own = $this->auction($seller, $soon);
        $seller->watchlist()->create(['auction_item_id' => $own->id]);
        foreach ([['listing_status' => 0], ['takedown_reason' => 'Fake'], ['bot_status' => 'pending'], ['end_time' => now()->subMinute()]] as $state) {
            $auction = $this->auction($seller, $soon)->forceFill($state);
            $auction->save();
            $this->watch($user, $auction)->assertNoContent();
        }
        $this->watch($user, $this->marketItem($seller, 10));

        $this->assertSame([], $this->notified());
        $event = collect($this->app->make(Schedule::class)->events())->sole(fn ($event) => str_contains($event->command, 'app:notify-ending-auctions'));
        $this->assertSame('* * * * *', $event->expression);
    }
}
