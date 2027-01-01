<?php

namespace Tests\Feature;

use App\Models\AuctionItem;
use App\Models\AuctionTransaction;
use App\Models\CashOutRequest;
use App\Models\MarketItem;
use App\Models\MarketTransaction;
use App\Models\Notification;
use App\Models\Report;
use App\Models\TopUp;
use App\Models\User;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdminPagesTest extends CoinTestCase
{
    public function test_admins_have_their_own_menu_and_a_bell(): void
    {
        Http::fake(['steamcommunity.com/inventory/*' => Http::response(['success' => 1])]);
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
            '/admin/cashouts' => 'Cash-outs', '/bot-inventory' => 'Bot inventory', '/admin/gamestuff-inventory' => 'User listings',
            '/system-announcements' => 'Announcements', '/user/dashboard' => 'Market'] as $url => $current) {
            $this->assertSame([$areas, $current, false], $menu($this->admin(), $url));
        }
        $this->assertSame([['Market', 'Auctions', 'Popular hero items', 'Watchlist', 'My listings', 'My auctions', 'Wallet', 'Top-up history', 'Cash out',
            'Market history', 'Auction history', 'Messages', 'Profile', 'Reports'], 'Market', true], $menu($this->user(), '/user/dashboard'));

        foreach (['/admin', '/admin/dashboard', '/admin/accounts', '/admin/reports', '/admin/user-transactions', '/view-topup-reports', '/view-topup-stats', '/admin/cashouts',
            '/bot-inventory', '/admin/gamestuff-inventory', '/system-announcements'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_members_and_admins_get_a_menu_button_and_guests_do_not(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('id="menuBtn"', false);

        foreach ([[$this->user(), '/user/dashboard'], [$this->admin(), '/admin']] as [$user, $url]) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/id="menuBtn"[^>]*aria-expanded="false"[^>]*aria-controls="sideMenu"/', $html);
            $this->assertStringContainsString('id="sideMenu"', $html);
        }
    }

    public function test_the_dashboard_shows_pending_cash_outs_and_the_last_7_days(): void
    {
        $this->travelTo(now()->addYear()); // no other rows are this new
        CashOutRequest::query()->delete();
        $admin = $this->admin();
        $numbers = function () use ($admin) {
            $html = $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->getContent();
            preg_match_all('~<strong class="stat-value">([^<]*)</strong>\s*([^<]*?)\s*<~', $html, $shown);
            $this->assertStringContainsString('<a href="' . route('admin.cashouts') . '">View cash-outs</a>', $html);

            return array_map(null, $shown[1], $shown[2]);
        };
        $this->assertSame([['0', 'PHP 0.00 in total.'], ['1', 'In the last 7 days'], ['0', 'PHP 0.00 in the last 7 days']], $numbers());

        $old = $this->user();
        $old->forceFill(['created_at' => now()->subDays(8)])->save();
        $new = $this->user();
        foreach (['pending' => 1000, 'completed' => 500, 'rejected' => 200] as $status => $amount) {
            foreach ([$old, $new] as $user) {
                CashOutRequest::create(['user_id' => $user->id, 'gcash_number' => '09123456789', 'amount' => $amount, 'status' => $status]);
            }
        }
        foreach ([['completed', 1000.5, 6], ['success', 200, 0], ['completed', 5000, 8], ['pending', 5000, 0], ['failed', 5000, 0]] as [$status, $amount, $days]) {
            TopUp::create(['user_id' => $old->id, 'amount' => $amount, 'gs_coins' => 1, 'status' => $status])
                ->forceFill(['created_at' => now()->subDays($days)])->save();
        }
        $this->assertSame([['2', 'PHP 2,000.00 in total.'], ['2', 'In the last 7 days'], ['2', 'PHP 1,200.50 in the last 7 days']], $numbers());
    }

    public function test_the_reports_page_shows_who_is_reported_and_a_filter_for_every_type(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        foreach (['cheating' => 0, 'inappropriate_content' => 1] as $type => $status) {
            Report::create(['user_id' => $user->id, 'reported_user_id' => $other->id, 'type' => $type, 'description' => 'x', 'status' => $status]);
        }
        $html = $this->actingAs($this->admin())->get('/admin/reports')->assertSee('<option value="cheating">Cheating / exploits</option>', false)
            ->assertSee('<option value="inappropriate_content">Inappropriate content</option>', false)->getContent();

        preg_match_all('/<tr data-type="(cheating|inappropriate_content)" data-status="(\w+)">.*?<\/tr>/s', $html, $rows);
        $this->assertEqualsCanonicalizing(['open', 'closed'], $rows[2]);
        foreach ($rows[0] as $i => $row) {
            $this->assertStringContainsString("<strong>{$other->username}</strong>", $row);
            $this->assertSame($rows[2][$i] === 'closed' ? 2 : 0, substr_count($row, ' disabled>'));
        }
    }

    public function test_the_reports_page_links_to_the_private_image(): void
    {
        $report = Report::create(['user_id' => $this->user()->id, 'type' => 'bugs', 'description' => 'x', 'image_url' => 'reports/proof.gif', 'status' => 0]);

        $this->actingAs($this->admin())->get('/admin/reports')->assertDontSee('storage/reports')
            ->assertSee('<a href="' . route('admin.reports.image', $report->id) . '" target="_blank" rel="noopener">View image</a>', false);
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
        $this->assertSame($user->email, $email->getTo()[0]->getAddress());
        $this->assertStringContainsString("\n\nFixed, <thanks>\n\n", $email->getTextBody());

        Event::listen(MessageSending::class, fn () => throw new \Exception('550 secret'));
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
            ->assertSee('Average top-up: PHP&nbsp;200.00', false)->assertSee('8,000')->assertSee('2 top-ups')->assertDontSee('Expired')->assertDontSee('>Completed</td>', false);
    }

    public function test_top_up_statistics_count_completed_money_only(): void
    {
        $this->topUps([]);
        $page = fn () => $this->actingAs($this->admin())->get('/view-topup-stats')->assertOk();
        $page()->assertSee('0 completed, 0 pending, 0 failed')->assertSee('Average top-up: PHP&nbsp;0.00', false)->assertSee('No data available.');
        $this->get('/view-topup-reports')->assertOk()->assertSee('No top-ups found');

        $first = now()->subDays(29)->startOfDay();
        $this->topUps([['completed', 100, $first], ['completed', 900, $first->copy()->subSecond()], ['success', 50, now()->startOfDay()],
            ['completed', 25], ['pending', 1000], ['failed', 2000, null, 'paypal'], ['expired', 500]]);
        $data = $page()->assertSee('4 completed, 1 pending, 2 failed')->assertSee('>PHP 1,075.00<', false)->assertSee('Average top-up: PHP&nbsp;268.75', false)
            ->assertSee('PHP 75.00')->original;

        $this->assertCount(30, $data['days']);
        $this->assertSame([$first->format('M j') => 100.0, now()->format('M j') => 75.0], $data['days']->filter()->all());
        $this->assertEquals(['GCash' => 6, 'PayPal' => 1], $data['methods']->all());
        $this->assertEquals(['Completed' => 4, 'Pending' => 1, 'Failed' => 2], $data['statuses']->all());
    }

    public function test_an_announcement_reaches_every_user_once_and_the_page_says_so(): void
    {
        Notification::query()->delete();
        [$ann, $bob, $admin, $other] = [$this->user(), $this->user(), $this->admin(), $this->admin()];
        $received = fn () => array_map(fn ($user) => Notification::where('user_id', $user->id)->count(), [$ann, $bob, $admin, $other]);

        $html = $this->actingAs($admin)->get('/system-announcements')->assertSee('No announcements have been sent yet.')
            ->assertSee('data-busy="Sending..."', false)->assertSee('js/sign-in.js')->getContent();
        $this->assertSame(1, preg_match('~<form class="panel" action="([^"]+)" method="POST".*?name="_token".*?<textarea[^>]* name="(\w+)"[^>]* maxlength="255"~s', $html, $form));
        $send = fn ($text) => $this->from('/system-announcements')->followingRedirects()->post($form[1], [$form[2] => $text])->assertOk();

        $long = str_repeat('x', 256);
        foreach ([' ' => 'The message field is required.', $long => 'must not be greater than 255 characters.'] as $text => $error) {
            $this->assertSame(1, substr_count($send($text)->getContent(), $error));
        }
        $send($long)->assertSee(">{$long}</textarea>", false)->assertDontSee('System announcement sent!');
        $this->assertSame([0, 0, 0, 0], $received());

        $this->travelTo(now()->startOfSecond()); // the same second: the id decides
        $send('First')->assertSee('System announcement sent!')->assertSee('Sent announcements (1)');
        $this->assertSame([1, 1, 1, 0], $received());
        Notification::create(['user_id' => $admin->id, 'type' => 'system', 'data' => ['message' => 'An array'], 'is_read' => false]);
        Notification::create(['user_id' => $admin->id, 'type' => 'system', 'data' => [], 'is_read' => false]);
        $this->get('/system-announcements')->assertSee('Sent announcements (3)')
            ->assertSeeInOrder(['>No message</td>', '>An array</td>', '>First</td>'], false);
    }

    public function test_user_listings_are_in_the_right_section_without_the_account_of_the_seller(): void
    {
        MarketItem::query()->delete();
        AuctionItem::query()->delete();
        $seller = $this->user(987654);
        $seller->update(['is_muted' => 1, 'mute_reason' => 'private reason']);
        $market = fn ($name, $values = []) => $this->marketItem($seller, 1500)->update(['name' => $name] + $values);
        $locked = ['trade_locked_until' => now()->addDay()];
        $market('Free');
        $market('Unlocked', ['trade_locked_until' => now()->subDay(), 'bot_status' => 'trading']);
        $market('Bought', ['is_sold' => 1]);
        $market('Waiting', $locked);
        $market('Gone', ['bot_status' => 'delivered']);
        $this->auction($seller, ['name' => 'Running', 'starting_bid' => 20, 'current_bid' => 30, 'appid' => 570]);
        $this->auction($seller, ['name' => 'Running locked'] + $locked);
        $this->auction($seller, ['name' => 'Ended', 'listing_status' => 0]);
        $this->auction($seller, ['name' => 'Won', 'listing_status' => 0, 'is_sold' => 1]);

        $html = $this->actingAs($this->admin())->get('/admin/gamestuff-inventory')->assertOk()
            ->assertDontSee($seller->email)->assertDontSee('private reason')->assertDontSee('987654')->getContent();
        $found = $details = [];
        foreach (array_slice(explode('<section id="', $html), 1) as $section) {
            $id = strtok($section, '"');
            preg_match_all('~<h3 class="item-name">(.*?)</h3>\s*<p>Status: (\w+)</p>.*?data-name="(.*?)" data-details="(.*?)"~s', $section, $cards, PREG_SET_ORDER);
            $found[$id] = array_column($cards, 2, 1);
            $this->assertStringContainsString("<span id=\"{$id}-count\">" . count($cards) . '</span>', $html);
            foreach ($cards as [, $name, $status, $title, $json]) {
                $details[$name] = json_decode(html_entity_decode($json), true);
                $this->assertSame([$name, $status], [$title, $details[$name]['Status']]);
            }
        }
        $this->assertSame([
            'marketTradable' => ['Free' => 'Available', 'Unlocked' => 'Available', 'Bought' => 'Sold'],
            'marketLocked' => ['Waiting' => 'Locked'],
            'auctionListed' => ['Running' => 'Active', 'Running locked' => 'Inactive'],
            'auctionNotListed' => ['Ended' => 'Inactive', 'Won' => 'Sold'],
        ], $found);

        $item = MarketItem::firstWhere('name', 'Unlocked');
        $date = $item->created_at->format('M j, Y g:i A');
        $this->assertSame(['ID' => $item->id, 'Steam asset ID' => '1', 'Class ID' => '2', 'Instance ID' => '3', 'Bot status' => 'Trading', 'Status' => 'Available',
            'Price' => '1,500 GSCoins', 'Listed by' => "{$seller->username} #{$seller->id}", 'Created' => $date, 'Updated' => $date], $details['Unlocked']);
        $this->assertSame('20 GSCoins', $details['Running']['Starting bid']);
        $this->assertArrayNotHasKey('Price', $details['Running']);
    }

    public function test_the_bot_inventory_shows_what_steam_returned_and_names_what_failed(): void
    {
        $asset = fn ($id) => ['assetid' => "asset{$id}", 'classid' => "class{$id}", 'instanceid' => "instance{$id}"];
        $items = fn ($ids, $more = []) => Http::response(['success' => 1, 'assets' => array_map($asset, $ids), 'descriptions' => array_map(
            fn ($id) => $asset($id) + ['tradable' => (int) ($id !== 3), 'market_name' => "Item {$id}", 'icon_url' => 'x', 'type' => 'Covert'], $ids)] + $more);
        [$market, $auction] = ['steamcommunity.com/inventory/76561199049590322', 'steamcommunity.com/inventory/76561198436212213'];
        Http::fake([
            "{$market}/730/2?l=english&count=1000" => $items([1, 3], ['more_items' => 1, 'last_assetid' => '55']),
            "{$market}/730/2?l=english&count=1000&start_assetid=55" => $items([2], ['more_items' => 1, 'last_assetid' => '77']),
            "{$market}/730/2?l=english&count=1000&start_assetid=77" => $items([], ['more_items' => 1, 'last_assetid' => '55']), // an earlier page again: stop
            "{$market}/570/*" => $items([]),
            "{$auction}/730/2?l=english&count=1000" => $items([4], ['more_items' => 1, 'last_assetid' => '66']),
            "{$auction}/730/2?l=english&count=1000&start_assetid=66" => fn () => throw new \Exception('secret 10.0.0.1'),
            "{$auction}/570/*" => Http::response('Too many requests', 429),
        ]);
        Log::shouldReceive('error')->once()->withArgs(fn ($message) => $message === 'secret 10.0.0.1');

        $page = $this->actingAs($this->admin())->get('/bot-inventory')->assertOk()->assertDontSee('secret')->assertDontSee('Item 3')
            ->assertSee('Market bot (<span id="market-count">2</span>)', false)->assertSee('Auction bot (<span id="auction-count">1</span>)', false)
            ->assertSee('<p>Auction bot: we could not load all Counter-Strike 2 items from Steam.</p>', false)
            ->assertSee('<p>Auction bot: we could not load the Dota 2 items from Steam.</p>', false)
            ->assertSee('<p>Market bot: we could not load all Counter-Strike 2 items from Steam.</p>', false)->assertDontSee('Market bot: we could not load the');
        $page->assertSeeInOrder(['<section id="market"', 'Counter-Strike 2 (2)', 'Item 1', 'Asset ID: asset1<', 'Class ID: class1<', 'Instance ID: instance1<', 'App ID: 730<',
            'Item 2', 'Dota 2 (0)', 'No Dota 2 items', '<section id="auction"', 'Counter-Strike 2 (1)', 'Item 4', 'Dota 2 (0)', 'could not be loaded'], false);
        $this->assertSame(1, substr_count($page->getContent(), 'No Dota 2 items'));
    }
}
