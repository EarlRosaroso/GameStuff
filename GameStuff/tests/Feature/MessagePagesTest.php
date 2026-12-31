<?php

namespace Tests\Feature;

use App\Models\BlockedUser;
use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MessagePagesTest extends CoinTestCase
{
    private const HOSTILE = '</script><b onclick="x">Tom & "Jerry"</b>\'';

    /** The content of the page, which must be on the shared layout */
    private function page(string $url, User $user): string
    {
        $main = strstr($this->actingAs($user->fresh())->get($url)->assertOk()
            ->assertSee('css/app.css')->assertSee('class="side-nav"', false)
            ->assertDontSee('<style', false)->assertDontSee('googleapis')->assertDontSee('jquery')->getContent(), '<main');
        $this->assertSame(1, substr_count($main, '<h1>'));
        $this->assertDoesNotMatchRegularExpression('/ style="|class="fa[srb]? |console\.log|innerHTML/', $main);

        return $main;
    }

    private function message(User $from, User $to, string $text, array $more = []): void
    {
        (new Message)->forceFill(['sender_id' => $from->id, 'receiver_id' => $to->id, 'message' => $text] + $more)->save();
    }

    private function notify(User $user, string $type, array $data = [], bool $read = false): Notification
    {
        return Notification::create(['user_id' => $user->id, 'type' => $type, 'is_read' => $read, 'data' => $data + ['message' => "About $type"]]);
    }

    /** The messages in the list, without the templates: class, name, text and time */
    private function bubbles(string $main): array
    {
        preg_match_all('/<div class="bubble (\w+)"[^>]*>(.*?)<\/div>/s', strstr($main, '<template', true), $bubbles, PREG_SET_ORDER);

        return array_map(function ($bubble) {
            preg_match('/<\/span>([^<]*)<\/a>\s*<p class="bubble-text">([^<]*)<\/p>\s*<p class="bubble-time">(.*?)<\/p>/s', $bubble[2], $parts);

            return [$bubble[1], ...array_map(fn ($part) => trim(html_entity_decode(strip_tags($part), ENT_QUOTES)), array_slice($parts, 1))];
        }, $bubbles);
    }

    public function test_the_chat_shows_who_said_what_and_when(): void
    {
        $this->travelTo('2026-03-10 12:00');
        [$user, $other] = [$this->user(), $this->user()];
        $url = "/user/{$other->id}/message";
        $this->assertStringContainsString("Start a conversation with {$other->username}", $this->page($url, $user));

        $other->update(['username' => str_replace('/', '', self::HOSTILE)]);
        $this->message($other, $user, self::HOSTILE, ['created_at' => '2026-03-01 09:05']);
        $this->message($user, $other, "one\ntwo", ['created_at' => '2026-03-09 10:00', 'seen_at' => '2026-03-09 11:00']);
        $this->message($user, $other, 'three', ['created_at' => '2026-03-10 10:00', 'seen_at' => '2026-03-10 11:00']);
        $this->message($user, $other, 'four', ['created_at' => '2026-03-10 11:30']);
        $this->message($this->user(), $user, 'from somebody else');

        $main = $this->page($url, $user);
        $this->assertSame([
            ['received', $other->username, self::HOSTILE, 'Mar 01 09:05'],
            ['sent', 'You', "one\ntwo", 'Yesterday 10:00 · Seen at Mar 09 11:00'],
            ['sent', 'You', 'three', 'Today 10:00 · Seen at Today 11:00'],
            ['sent', 'You', 'four', 'Today 11:30'],
        ], $this->bubbles($main));
        $this->assertStringNotContainsString('<b onclick', $main);
        $this->assertStringNotContainsString('No messages yet', $main);
        $this->assertStringContainsString('for="messageInput"', $main);
        $this->assertStringContainsString('<a class="seller" href="' . e(route('profile.public', $other->username)) . '"', $main);
    }

    public function test_the_chat_loads_the_latest_messages_first(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        $url = "/user/{$other->id}/message";
        for ($i = 1; $i <= 50; $i++) {
            $this->message($i % 2 ? $user : $other, $i % 2 ? $other : $user, "m$i");
        }
        $texts = fn (string $main) => array_column($this->bubbles($main), 2);

        $main = $this->page($url, $user);
        $this->assertCount(50, $texts($main));
        $this->assertStringNotContainsString('id="olderBtn"', $main);
        $this->assertStringNotContainsString('Refresh', $main);

        $this->message($other, $user, 'm51');
        $main = $this->page($url, $user);
        $this->assertSame(array_map(fn ($i) => "m$i", range(2, 51)), $texts($main));
        $this->assertStringContainsString('id="olderBtn"', $main);
    }

    public function test_older_and_missed_messages_are_read_without_being_marked_seen(): void
    {
        [$user, $other, $third] = [$this->user(), $this->user(), $this->user()];
        $url = "/user/{$other->id}/messages";
        $this->get($url)->assertRedirect(route('login'));
        $this->getJson($url)->assertUnauthorized();

        // Other people's messages before, between and after theirs
        $others = function () use ($user, $other, $third) {
            $this->message($third, $user, 'not this chat');
            $this->message($other, $third, 'not yours');
            $this->message($third, $other, 'not yours either');
        };
        $others();
        for ($i = 1; $i <= 120; $i++) {
            $this->message($other, $user, "m$i");
            if ($i % 40 === 0) {
                $others();
            }
        }
        $ids = Message::where('sender_id', $other->id)->where('receiver_id', $user->id)->orderBy('id')->pluck('id');
        $load = function (string $query) use ($user, $url) {
            $data = $this->actingAs($user->fresh())->getJson("$url?$query")->assertOk()->json();

            return [array_column($data['messages'], 'text'), $data['more']];
        };
        $range = fn (int $from, int $to) => array_map(fn ($i) => "m$i", range($from, $to));

        $this->assertSame([$range(71, 120), true], $load(''));
        $this->assertSame([$range(21, 70), true], $load("before={$ids[70]}"));
        $this->assertSame([$range(1, 20), false], $load("before={$ids[20]}"));
        $this->assertSame([$range(1, 50), true], $load('after=0'));
        $this->assertSame([$range(111, 120), false], $load("after={$ids[109]}"));
        $this->assertSame([[], false], $load("after={$ids[119]}"));
        $this->actingAs($user)->getJson("$url?after=x")->assertStatus(422);
        $this->assertSame(0, Message::whereNotNull('seen_at')->count());
    }

    /** The rows of the messages page: link, name, tag, text and time */
    private function conversations(string $main): array
    {
        preg_match_all('/<li class="news-item( unread)?">\s*<a class="seller" href="([^"]*)">.*?<strong>([^<]*)<\/strong>(.*?)<p>([^<]*)<\/p>\s*<p class="muted">([^<]*)<\/p>\s*<\/div>\s*<\/a>\s*<\/li>/s', $main, $rows, PREG_SET_ORDER);

        return array_map(function ($row) {
            $this->assertSame($row[1] !== '', trim($row[4]) !== '');

            return array_map(fn ($part) => trim(html_entity_decode(strip_tags($part), ENT_QUOTES)), array_slice($row, 2));
        }, $rows);
    }

    public function test_the_messages_page_lists_only_your_conversations_newest_first(): void
    {
        $this->travelTo('2026-03-10 12:00');
        [$user, $first, $second, $stranger] = [$this->user(), $this->user(), $this->user(), $this->user()];
        $first->update(['username' => str_replace('/', '', self::HOSTILE)]);
        $second->profile()->create(['profile_code' => 'B2', 'profile_picture' => 'theirs.png']);
        $this->message($first, $user, 'old', ['created_at' => '2026-03-10 08:00', 'seen_at' => '2026-03-10 08:30']);
        $this->message($user, $user, 'to myself', ['created_at' => '2026-03-10 08:45', 'seen_at' => '2026-03-10 08:50']);
        $this->message($user, $second, str_repeat('a', 150), ['created_at' => '2026-03-10 09:00']);
        $this->message($first, $user, 'unread', ['created_at' => '2026-03-10 09:30']);
        $this->message($first, $user, self::HOSTILE, ['created_at' => '2026-03-10 10:00']);
        $this->message($stranger, $second, 'not yours', ['created_at' => '2026-03-10 11:00']);

        $main = $this->page('/messages', $user);
        $this->assertSame([
            [route('user.message', $first), $first->username, '2 new', self::HOSTILE, '2 hours ago · Mar 10, 2026 10:00 AM'],
            [route('user.message', $second), $second->username, '', 'You: ' . str_repeat('a', 100) . '...', '3 hours ago · Mar 10, 2026 9:00 AM'],
            [route('user.message', $user), $user->username, '', 'You: to myself', '3 hours ago · Mar 10, 2026 8:45 AM'],
        ], $this->conversations($main));
        $this->assertStringNotContainsString('<b onclick', $main);
        $this->assertStringContainsString('storage/theirs.png"', $main);
        $this->assertSame(2, Message::where('receiver_id', $user->id)->whereNull('seen_at')->count());
    }

    public function test_the_messages_page_can_be_empty_and_is_only_for_members(): void
    {
        $this->get('/messages')->assertRedirect(route('login'));

        $main = $this->page('/messages', $this->user());
        $this->assertStringContainsString('<h2>No messages yet</h2>', $main);
        $this->assertSame([], $this->conversations($main));
    }

    public function test_the_messages_page_has_pages_and_a_fixed_number_of_queries(): void
    {
        $user = $this->user();
        $load = function (string $url) use ($user) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $names = array_column($this->conversations($this->page($url, $user)), 1);
            DB::disableQueryLog();

            return [$names, count(DB::getQueryLog())];
        };
        $others = [];
        $add = function () use ($user, &$others) {
            $others[] = $other = $this->user();
            $this->message($other, $user, 'hi');
            $this->message($user, $other, 'hello');
        };
        $add();
        [, $queries] = $load('/messages');
        for ($i = 0; $i < 20; $i++) {
            $add();
        }

        $names = array_reverse(array_column($others, 'username'));
        $this->assertSame([array_slice($names, 0, 20), $queries], $load('/messages'));
        $this->assertSame([[$names[20]], $queries], $load('/messages?page=2'));
    }

    public function test_live_messages_show_the_same_pictures(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        $user->profile()->create(['profile_code' => 'A1', 'profile_picture' => 'mine.png']);
        $other->profile()->create(['profile_code' => 'B2', 'profile_picture' => 'theirs.png']);

        preg_match_all('/<template id="(\w+)">.*?bubble (\w+)".*?storage\/([\w.]+)"/s', $this->page("/user/{$other->id}/message", $user), $templates, PREG_SET_ORDER);
        $this->assertSame([['sentTemplate', 'sent', 'mine.png'], ['receivedTemplate', 'received', 'theirs.png']],
            array_map(fn ($template) => array_slice($template, 1), $templates));
    }

    public function test_blocked_and_muted_users_cannot_type(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        $url = "/user/{$other->id}/message";
        // The notice, whether each field is disabled, and the text of the block button
        $state = function (string $main) {
            preg_match('/id="blockNotice"[^>]*>([^<]*)/', $main, $notice);
            preg_match('/id="blockBtn"([^>]*)>([^<]*)/', $main, $block);
            preg_match('/id="messageInput"([^>]*)>/', $main, $input);
            preg_match('/id="sendBtn"([^>]*)>/', $main, $send);

            return [trim($notice[1] ?? ''), str_contains($input[1], 'disabled'), str_contains($send[1], 'disabled'), str_contains($block[1], 'disabled'), trim($block[2])];
        };
        $toggle = fn (User $blocked) => $this->actingAs($user)->from("/user/{$blocked->id}/message")->followingRedirects()
            ->post('/block-user', ['blocked_id' => $blocked->id])->assertOk();

        $this->assertSame(['', false, false, false, 'Block user'], $state($this->page($url, $user)));

        $toggle($other)->assertSee('<p class="notice" role="status">User blocked.</p>', false);
        $this->assertSame(['You blocked this user.', true, true, false, 'Unblock user'], $state($this->page($url, $user)));

        BlockedUser::create(['user_id' => $other->id, 'blocked_id' => $user->id, 'active' => 1]);
        $this->assertSame(['You are blocked by this user.', true, true, false, 'Unblock user'], $state($this->page($url, $user)));

        $toggle($other)->assertSee('<p class="notice" role="status">User unblocked.</p>', false);
        $user->forceFill(['is_muted' => 1])->save();
        $this->assertSame(['You have been muted by an admin. Check your email for the reason, or write to gamestuff.support@gmail.com.', true, true, true, 'Block user'],
            $state($this->page($url, $user)));

        $toggle($user)->assertSee('<p>You cannot block yourself.</p>', false);
    }

    public function test_each_notification_links_to_its_page(): void
    {
        $user = $this->user();
        $item = ['appid' => 730, 'classid' => '1', 'instanceid' => '2', 'steam_asset_id' => '3'];
        $cases = [
            ['message', ['from_id' => 7], '/user/7/message', 'Message'],
            ['message', [], '#', 'Message'],
            ['purchase', [], '/market/history', 'Purchase'],
            ['auction_bid', $item, '/auction-item/730/1/2/3', 'New bid'],
            ['auction_outbid', $item, '/auction-item/730/1/2/3', 'Outbid'],
            ['auction_won', ['item_id' => 5], '/auction/5/receive', 'Auction won'],
            ['auction_won', ['id' => 6], '/auction/6/receive', 'Auction won'],
            ['auction_won', [], '/user/auction-history', 'Auction won'],
            ['auction_lost', [], '/user/auction-history', 'Auction lost'],
            ['auction_closed', [], '/user/auction-history', 'Auction closed'],
            ['auction_end', [], '/user/auction-history', 'Auction ended'],
            ['auction_end_seller', [], '/user/auction-history', 'Auction ended'],
            ['auction_purchase', [], '/user/auction-history', 'Auction purchase'],
            ['system_news', ['link' => 'javascript:alert(1)'], '#', 'System news'],
        ];
        foreach ($cases as [$type, $data, $link, $label]) {
            $user->myNotifications()->delete();
            $this->notify($user, $type, $data);
            $main = $this->page('/notifications', $user);
            preg_match('/<li class="news-item unread" data-type="(\w+)".*?href="(?:http:\/\/[^\/]+)?([^"]*)".*?<strong>([^<]*)<.*?<p>([^<]*)</s', $main, $row);
            $this->assertSame([$type, $link, $label, "About $type"], array_slice($row, 1));
            $this->assertStringNotContainsString('javascript:', $main);
        }
    }

    public function test_unread_notifications_stand_out_and_none_can_be_deleted(): void
    {
        $user = $this->user();
        $this->travelTo('2026-03-10 12:00');
        $this->notify($user, 'purchase', ['message' => self::HOSTILE]);
        $this->notify($user, 'purchase', read: true);
        $this->travelTo('2026-03-10 14:00');

        $main = $this->page('/notifications', $user);
        $this->assertSame([2, 1, 1, 1], array_map(fn ($text) => substr_count($main, $text),
            ['class="news-item', 'news-item unread', '<span class="tag">New</span>', '>Mark as read</button>']));
        $this->assertStringContainsString('2 hours ago · Mar 10, 2026 12:00 PM', $main);
        $this->assertStringContainsString('<p>' . e(self::HOSTILE) . '</p>', $main);
        $this->assertStringNotContainsStringIgnoringCase('delete', $main);
        $this->assertStringContainsString('class="empty-state hidden"', $main);
    }

    public function test_admins_see_reports_and_users_see_the_rest(): void
    {
        $seen = function (User $viewer, bool $empty) {
            $viewer->myNotifications()->delete();
            foreach ($empty ? [$viewer->is_admin ? 'purchase' : 'user_report'] : ['purchase', 'user_report'] as $type) {
                $this->notify($viewer, $type);
            }
            $main = $this->page('/notifications', $viewer);
            preg_match_all('/data-type="(\w+)"/', $main, $types);
            preg_match_all('/data-filter="(\w+)"/', $main, $filters);

            return [$types[1], $filters[1], str_contains($main, 'class="empty-state"'), str_contains($main, 'No new user reports or cash-out requests right now.')];
        };
        foreach ([[$this->user(), 'purchase', ['message', 'purchase', 'auction']], [$this->admin(), 'user_report', ['user_report', 'cashout_request']]] as [$viewer, $type, $filters]) {
            $admin = (bool) $viewer->is_admin;
            $this->assertSame([[$type], ['all', 'unread', ...$filters], false, $admin], $seen($viewer, false));
            $this->assertSame([[], ['all', 'unread', ...$filters], true, $admin], $seen($viewer, true));
        }
        $admin = $this->admin();
        $this->notify($admin, 'user_report');
        $this->assertStringContainsString('class="seller" href="' . route('admin.reports') . '"', $this->page('/notifications', $admin));
    }
}
