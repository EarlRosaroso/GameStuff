<?php

namespace Tests\Feature;

use App\Models\BlockedUser;
use App\Models\Message;
use App\Models\Notification;
use App\Models\User;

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
        preg_match_all('/<div class="bubble (\w+)">(.*?)<\/div>/s', strstr($main, '<template', true), $bubbles, PREG_SET_ORDER);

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
        $this->assertSame(['You have been muted by the Admin. Please check your email from gamestuffcs@gmail.com to see the reason.', true, true, true, 'Block user'],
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

            return [$types[1], $filters[1], str_contains($main, 'class="empty-state"'), str_contains($main, 'No new user reports right now.')];
        };
        foreach ([[$this->user(), 'purchase', ['message', 'purchase', 'auction']], [$this->admin(), 'user_report', ['user_report']]] as [$viewer, $type, $filters]) {
            $admin = (bool) $viewer->is_admin;
            $this->assertSame([[$type], ['all', 'unread', ...$filters], false, $admin], $seen($viewer, false));
            $this->assertSame([[], ['all', 'unread', ...$filters], true, $admin], $seen($viewer, true));
        }
        $admin = $this->admin();
        $this->notify($admin, 'user_report');
        $this->assertStringContainsString('class="seller" href="' . route('admin.reports') . '"', $this->page('/notifications', $admin));
    }
}
