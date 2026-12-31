<?php

namespace Tests\Feature;

use App\Models\AuctionTransaction;
use App\Models\MarketTransaction;
use App\Models\Report;
use App\Models\TopUp;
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
        foreach (['/admin' => 'Dashboard', '/admin/dashboard' => 'Dashboard', '/admin/accounts' => 'Accounts', '/admin/reports' => 'Reports',
            '/admin/user-transactions' => 'Transactions', '/view-topup-reports' => 'Top-ups', '/view-topup-stats' => 'Top-up statistics',
            '/admin/cashouts' => 'Cash-outs', '/user/dashboard' => 'Market'] as $url => $current) {
            $this->assertSame([$areas, $current, false], $menu($this->admin(), $url));
        }
        $this->assertSame([['Market', 'Auctions', 'For you', 'My listings', 'My auctions', 'Wallet', 'Top-up history', 'Cash out',
            'Market history', 'Auction history', 'Profile', 'Reports'], 'Market', true], $menu($this->user(), '/user/dashboard'));

        foreach (['/admin', '/admin/dashboard', '/admin/accounts', '/admin/reports', '/admin/user-transactions', '/view-topup-reports', '/view-topup-stats', '/admin/cashouts'] as $url) {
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

    public function test_transactions_show_one_type_with_totals_over_every_page(): void
    {
        MarketTransaction::query()->delete();
        AuctionTransaction::query()->delete();
        $admin = $this->admin();
        $page = fn ($query = []) => $this->actingAs($admin)->get('/admin/user-transactions?' . http_build_query($query))->assertOk();
        $page()->assertSee('No market transactions');

        [$small, $big, $buyer] = [$this->user(), $this->user(), $this->user()];
        $item = $this->marketItem($small, 10);
        $trade = fn ($seller, $price, $status = 'completed', $itemId = null) => MarketTransaction::create(
            ['market_item_id' => $itemId ?? $item->id, 'buyer_id' => $buyer->id, 'seller_id' => $seller->id, 'price' => $price, 'status' => $status])->id;
        $ids = array_map(fn () => $trade($small, 10), range(1, 20)); // the same second: the id decides
        $ids[] = $trade($big, 1010, 'completed', $item->id + 1000);
        $trade($small, 5000, 'pending');
        $trade($small, 5000, 'failed');
        $dota = $this->auction($small, ['appid' => 570]);
        foreach (['completed' => 7, 'pending' => 900] as $status => $price) {
            AuctionTransaction::create(['auction_item_id' => $dota->id, 'buyer_id' => $buyer->id, 'seller_id' => $small->id, 'price' => $price, 'status' => $status]);
        }

        foreach ([[], ['type' => 'x'], ['type' => ['auction']]] as $query) {
            $data = $page($query)->assertSee('Market (21)')->assertSee('Auction (1)')->assertSee('Page 1 of 2')->assertSee('Item deleted')->original;
            $this->assertSame([1210, 1010, 730], [(int) $data['totals']->coins, (int) $data['totals']->highest, $data['topGame']]);
            $this->assertEqualsWithDelta(1210 / 21, $data['totals']->average, 0.001);
            $this->assertTrue($big->is($data['topSeller']));
            $this->assertSame(array_slice(array_reverse($ids), 0, 20), $data['transactions']->pluck('id')->all());
        }
        $this->assertSame([$ids[0]], $page(['page' => 2])->original['transactions']->pluck('id')->all());
        $page(['page' => 9])->assertSee('This page does not exist');
        $page(['type' => 'market'])->assertSee('type=market&amp;page=2', false);

        $data = $page(['type' => 'auction'])->assertSee('Completed auction trades')->assertSee('Dota 2')->original;
        $this->assertSame([7, 570, 1], [(int) $data['totals']->coins, $data['topGame'], $data['transactions']->total()]);

        $buyer->delete();
        $page()->assertSee('Unknown');
    }

    private function topUps(array $rows): array
    {
        TopUp::query()->delete();
        $user = $this->user();

        return array_map(fn ($row) => TopUp::forceCreate(['user_id' => $user->id, 'amount' => $row[1], 'gs_coins' => $row[1] * 2, 'status' => $row[0],
            'created_at' => $row[2] ?? now(), 'payment_method' => $row[3] ?? 'gcash'])->id, $rows);
    }

    public function test_top_up_reports_filter_and_count_completed_money_only(): void
    {
        $ids = $this->topUps([['completed', 100], ['success', 300], ['pending', 1000], ['failed', 2000], ['expired', 500], ...array_fill(0, 18, ['completed', 200])]);
        $admin = $this->admin();
        $page = fn ($query) => $this->actingAs($admin)->get('/view-topup-reports?' . http_build_query($query))->assertOk();
        $found = fn ($query) => $page($query)->viewData('topups')->map(fn ($topup) => array_search($topup->id, $ids))->all();

        $this->assertSame(range(22, 3), $found([]));
        $this->assertSame([2, 1, 0], $found(['page' => 2]));
        $this->assertSame([4, 3], $found(['status' => 'failed']));
        $this->assertSame([2], $found(['status' => 'pending']));
        $this->assertSame([0, ...range(5, 22), 1], $found(['status' => 'completed', 'sort' => 'amount_low']));
        $this->assertSame([3, 2, 4, 1], array_slice($found(['sort' => 'amount_high']), 0, 4));
        $this->assertSame(range(0, 19), $found(['sort' => 'oldest', 'status' => ['x']]));
        $page(['status' => 'x', 'sort' => ['x'], 'page' => ['x']])->assertSee('Page 1 of 2');
        $page(['sort' => 'oldest'])->assertSee('sort=oldest&amp;page=2', false);
        $page(['page' => 9])->assertSee('This page does not exist');

        // The totals stay the same with a filter. 100 + 300 + 18 * 200 = 4,000 in 20 top-ups
        $page(['status' => 'failed'])->assertSee('20 completed, 1 pending, 2 failed')->assertSee('>PHP 4,000.00<', false)
            ->assertSee('Average top-up: PHP 200.00')->assertSee('8,000')->assertSee('2 top-ups')->assertDontSee('Expired')->assertDontSee('>Completed</td>', false);
    }

    public function test_top_up_statistics_count_completed_money_only(): void
    {
        $this->topUps([]);
        $page = fn () => $this->actingAs($this->admin())->get('/view-topup-stats')->assertOk();
        $page()->assertSee('0 completed, 0 pending, 0 failed')->assertSee('Average top-up: PHP 0.00')->assertSee('No data available.');
        $this->get('/view-topup-reports')->assertOk()->assertSee('No top-ups found');

        $first = now()->subDays(29)->startOfDay();
        $this->topUps([['completed', 100, $first], ['completed', 900, $first->copy()->subSecond()], ['success', 50, now()->startOfDay()],
            ['completed', 25], ['pending', 1000], ['failed', 2000, null, 'paypal'], ['expired', 500]]);
        $data = $page()->assertSee('4 completed, 1 pending, 2 failed')->assertSee('>PHP 1,075.00<', false)->assertSee('Average top-up: PHP 268.75')
            ->assertSee('PHP 75.00')->original;

        $this->assertCount(30, $data['days']);
        $this->assertSame([$first->format('M j') => 100.0, now()->format('M j') => 75.0], $data['days']->filter()->all());
        $this->assertEquals(['GCash' => 6, 'PayPal' => 1], $data['methods']->all());
        $this->assertEquals(['Completed' => 4, 'Pending' => 1, 'Failed' => 2], $data['statuses']->all());
    }
}
