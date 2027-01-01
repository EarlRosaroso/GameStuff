<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AvatarAndChatTest extends CoinTestCase
{
    private function seller(string $picture): User
    {
        return tap($this->user(), fn ($user) => $user->profile()->create(['profile_code' => "p{$user->id}", 'profile_picture' => $picture]));
    }

    private function visit(string $url, ?User $user = null): string
    {
        $user ? $this->actingAs($user->fresh()) : auth()->logout();

        return $this->get($url)->assertOk()->getContent();
    }

    public function test_the_picture_of_another_user_is_shown(): void
    {
        $seller = $this->seller('theirs.png');
        $this->marketItem($seller, 100)->update(['trade_locked_until' => now()->subDay()]);
        $this->auction($seller, ['trade_locked_until' => now()->subDay()]);
        $viewer = $this->user();

        foreach ([
            ['/', null],
            ['/user/dashboard', $viewer],
            [route('user.view-item', [730, 2, 3, 1]), $viewer],
            [route('user.view-auction-item', [730, 2, 3, 1]), $viewer],
            ['/admin/accounts?search=' . urlencode($seller->username), $this->admin()],
        ] as [$url, $user]) {
            $this->assertStringContainsString('storage/theirs.png', $this->visit($url, $user), $url);
        }
    }

    public function test_more_sellers_do_not_add_queries_to_the_market(): void
    {
        $viewer = $this->user();
        $add = function () {
            $this->marketItem($this->seller('a.png'), 100)->update(['trade_locked_until' => now()->subDay()]);
            $this->auction($this->seller('b.png'), ['trade_locked_until' => now()->subDay()]);
        };
        $count = function (string $url, ?User $user) {
            $user ? $this->actingAs($user->fresh()) : auth()->logout();
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($url)->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };
        $counts = fn () => [$count('/', null), $count('/user/dashboard', $viewer)];

        $add();
        $before = $counts();
        $add();
        $add();

        $this->assertSame($before, $counts());
    }

    public function test_the_top_bar_counts_my_unread_messages(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        $send = fn (User $from, User $to, array $more = []) => (new Message)
            ->forceFill(['sender_id' => $from->id, 'receiver_id' => $to->id, 'message' => 'hi'] + $more)->save();
        $send($user, $other);
        $send($other, $user, ['seen_at' => now()]);
        $send($other, $this->user());
        $badge = '<span class="notification-badge" aria-hidden="true">';

        $page = $this->visit('/user/profile', $user);
        $this->assertStringContainsString('aria-label="Messages"', $page);
        $this->assertStringNotContainsString($badge, $page);

        $send($other, $user);
        $send($other, $user);
        $page = $this->visit('/user/profile', $user);
        $this->assertStringContainsString('aria-label="Messages, 2 unread"', $page);
        $this->assertStringContainsString($badge . '2</span>', $page);
    }

    public function test_only_another_member_can_message_the_seller(): void
    {
        $seller = $this->user();
        $this->marketItem($seller, 100);
        $this->auction($seller);
        $link = 'href="' . route('user.message', $seller->id) . '">Message seller</a>';

        foreach (['user.view-item', 'user.view-auction-item'] as $route) {
            $url = route($route, [730, 2, 3, 1]);
            $this->assertStringContainsString($link, $this->visit($url, $this->user()), $route);
            $this->assertStringNotContainsString('Message seller', $this->visit($url, $seller), $route);
            $this->assertStringNotContainsString('Message seller', $this->visit($url), $route);
        }
    }

    public function test_an_auction_card_shows_the_current_bid_only_with_a_bidder(): void
    {
        $item = $this->auction($this->user(), ['starting_bid' => 40, 'current_bid' => 40, 'trade_locked_until' => now()->subDay()]);
        $card = function () {
            preg_match('/<div class="item-card".*?<\/a>\s*<\/div>\s*<\/div>/s', $this->visit('/'), $match);

            return $match[0];
        };

        $this->assertStringContainsString('40 <span class="visually-hidden">GSCoins', $card());
        $this->assertStringContainsString('Starting bid', $card());
        $this->assertStringNotContainsString('Current bid', $card());

        $item->update(['highest_bidder_id' => $this->user()->id, 'current_bid' => 75]);
        $this->assertStringContainsString('75 <span class="visually-hidden">GSCoins', $card());
        $this->assertStringContainsString('Current bid', $card());
        $this->assertStringNotContainsString('Starting bid', $card());
    }

    public function test_an_ended_trade_lock_is_not_shown(): void
    {
        $seller = $this->user();
        $item = $this->marketItem($seller, 100);
        $item->update(['trade_locked_until' => now()->addDay()]);
        $this->assertStringContainsString('Trade lock:', $this->visit('/market-listings', $seller));

        $item->update(['trade_locked_until' => now()->subMinute()]);
        $this->assertStringNotContainsString('Trade lock:', $this->visit('/market-listings', $seller));
    }
}
