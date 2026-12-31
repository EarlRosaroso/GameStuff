<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class AdminPagesTest extends CoinTestCase
{
    public function test_admins_have_their_own_menu_and_a_bell(): void
    {
        $menu = function (User $user, string $url) {
            $html = $this->actingAs($user)->get($url)->assertOk()
                ->assertSee('id="messagesDropdownBtn"', false)->assertDontSee('two_factor_email')->getContent();
            preg_match_all('/class="menu-item"\s+(aria-current="page")?\s*>.*?<\/svg>\s*([\w -]+?)\s*<\/a>/s', $html, $items);
            $wallet = str_contains($html, 'class="wallet"');
            $this->assertSame($wallet, str_contains($html, 'List an item'));

            return [$items[2], implode(array_keys(array_filter(array_combine($items[2], $items[1])))), $wallet];
        };
        $areas = ['Dashboard', 'Notifications', 'Accounts', 'Reports', 'Transactions', 'Top-ups', 'Top-up statistics', 'Cash-outs',
            'Bot inventory', 'User listings', 'Market', 'Announcements'];
        foreach (['/admin' => 'Dashboard', '/admin/dashboard' => 'Dashboard', '/admin/accounts' => 'Accounts', '/admin/reports' => 'Reports', '/user/dashboard' => 'Market'] as $url => $current) {
            $this->assertSame([$areas, $current, false], $menu($this->admin(), $url));
        }
        $this->assertSame([['Market', 'Auctions', 'For you', 'My listings', 'My auctions', 'Wallet', 'Top-up history', 'Cash out',
            'Market history', 'Auction history', 'Profile', 'Reports'], 'Market', true], $menu($this->user(), '/user/dashboard'));

        foreach (['/admin', '/admin/dashboard', '/admin/accounts', '/admin/reports'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_the_reports_page_shows_who_is_reported_and_a_filter_for_every_type(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        foreach (['cheating' => 0, 'inappropriate_content' => 1] as $type => $status) {
            Report::create(['user_id' => $user->id, 'reported_user_id' => $other->id, 'type' => $type, 'description' => 'x', 'status' => $status]);
        }
        $html = $this->actingAs($this->admin())->get('/admin/reports')->assertSee('<option value="cheating">Cheating</option>', false)
            ->assertSee('<option value="inappropriate_content">Inappropriate content</option>', false)->getContent();

        preg_match_all('/<tr data-type="(cheating|inappropriate_content)" data-status="(\w+)">.*?<\/tr>/s', $html, $rows);
        $this->assertEqualsCanonicalizing(['open', 'closed'], $rows[2]);
        foreach ($rows[0] as $i => $row) {
            $this->assertStringContainsString("<strong>{$other->username}</strong>", $row);
            $this->assertSame($rows[2][$i] === 'closed' ? 2 : 0, substr_count($row, ' disabled>'));
        }
    }

    public function test_a_reply_is_really_sent_or_the_page_says_why_not(): void
    {
        $user = $this->user();
        $report = Report::create(['user_id' => $user->id, 'type' => 'bugs', 'description' => 'x', 'status' => 0]);
        $sent = fn () => app('mailer')->getSymfonyTransport()->messages();
        $reply = fn ($text) => $this->post("/reports/{$report->id}/respond", ['report_id' => $report->id, 'message' => $text]);
        $this->actingAs($this->admin())->from('/admin/reports')->followingRedirects();

        // The page itself must send what the server reads, to the right address
        $html = $this->get('/admin/reports')->assertSee('<textarea class="filter-input" id="message" name="message"', false)->getContent();
        foreach (['reply' => 'reports.respond', 'close' => 'reports.resolve'] as $action => $route) {
            $this->assertMatchesRegularExpression('~data-action="' . $action . '" data-id="' . $report->id . '"\s+data-url="' . preg_quote(route($route, $report->id)) . '"~', $html);
            $this->assertMatchesRegularExpression('~id="' . $action . 'Form"[^>]*>\s*<input type="hidden" name="_token"~', $html);
        }

        $this->followingRedirects();
        $reply(' ')->assertSee('id="messageError">The message field is required.</p>', false);
        $this->assertCount(0, $sent());

        $this->followingRedirects();
        $reply('Fixed, <thanks>')->assertSee('Email sent to the submitter successfully.');
        $this->assertCount(1, $sent());
        $email = $sent()[0]->getOriginalMessage();
        $this->assertSame([$user->email, 'Fixed, <thanks>'], [$email->getTo()[0]->getAddress(), $email->getTextBody()]);

        Mail::shouldReceive('raw')->once()->andThrow(new \Exception('550 secret'));
        $this->followingRedirects();
        $reply('My <b>text')->assertOk()->assertSee('<p>The email could not be sent.', false)->assertDontSee('successfully')->assertDontSee('550 secret')
            ->assertSee('name="report_id" value="' . $report->id . '"', false)->assertSee('>My &lt;b&gt;text</textarea>', false);

        $report->update(['status' => 1]);
        $this->followingRedirects();
        $reply('Late')->assertSee('Cannot respond. Report is already resolved.');
    }

    public function test_every_account_can_be_found(): void
    {
        $tag = uniqid('acc');
        $users = User::factory()->count(23)->sequence(fn ($s) => ['username' => "{$tag}_{$s->index}", 'gs_coins' => intdiv($s->index, 2)])->create();
        $users[3]->update(['is_muted' => 1]);
        $users[4]->update(['trade_disabled' => 1]);
        $users[5]->update(['is_muted' => 1, 'trade_disabled' => 1]);
        $admin = $this->admin();
        $page = fn ($query) => $this->actingAs($admin)->get('/admin/accounts?' . http_build_query($query))->assertOk();
        $found = fn ($query) => $page($query)->viewData('users')->map(fn ($user) => $users->search(fn ($other) => $other->is($user)))->all();

        $this->assertSame(range(22, 3), $found(['search' => $tag]));
        $this->assertSame([2, 1, 0], $found(['search' => $tag, 'page' => 2]));
        $this->assertSame([20, 21, 22], $found(['search' => $tag, 'sort' => 'coins_low', 'page' => 2]));
        $this->assertSame(range(0, 19), $found(['search' => $tag, 'sort' => 'oldest']));
        $this->assertSame([5, 4], $found(['search' => $tag, 'status' => 'banned']));
        $this->assertSame([5, 3], $found(['search' => $tag, 'status' => 'muted']));
        $this->assertSame(range(22, 6), array_slice($found(['search' => $tag, 'status' => 'active']), 0, 17));
        $this->assertSame([7], $found(['search' => $users[7]->email]));
        $this->assertContains(8, $found(['search' => '#' . $users[8]->id]));
        $this->assertSame([], $found(['search' => "{$tag}%"]));
        $this->assertSame([], $found(['search' => str_replace('acc', 'ac_', $tag)]));

        $page(['search' => $tag, 'sort' => 'oldest'])->assertSee('Page 1 of 2')->assertSee('sort=oldest&amp;page=2', false);
        $page(['search' => $tag, 'page' => 9])->assertSee('This page does not exist');
        $page(['search' => ['x'], 'status' => ['x'], 'sort' => ['x'], 'page' => ['x']])->assertSee('Page 1 of');
        $page(['search' => "\xff", 'status' => 'x', 'sort' => 'x', 'page' => PHP_INT_MAX]);

        $this->from("/admin/accounts?search=$tag")->followingRedirects()
            ->post(route('admin.accounts.applyBan', $admin), ['ban_types' => ['mute']])
            ->assertSee('<p>You cannot ban yourself.</p>', false)->assertSee('value="' . $tag . '"', false);
    }
}
