<?php

namespace Tests\Feature;

use App\Models\AuctionTransaction;
use App\Models\CashOutRequest;
use App\Models\MarketTransaction;
use App\Models\TopUp;
use App\Models\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

class WalletPagesTest extends CoinTestCase
{
    private const HOSTILE = '</script><b onclick="x">Tom & "Jerry"</b>\'';

    public function test_every_page_works_without_data(): void
    {
        $user = $this->user();

        $pages = [
            '/topup' => 'No activity yet.',
            '/topup/user/topup-history' => 'No top-up history',
            '/topup/payment-failed' => 'Your payment was not completed.',
            '/cashout/request' => 'Request cash-out',
            '/cashout/history' => 'No cash-out history',
        ];
        foreach ($pages as $url => $text) {
            $this->page($url, $user)->assertSee($text);
        }
        $this->page('/topup/payment-failed', $user)->assertDontSee('not been charged');
    }

    public function test_wallet_shows_the_balance_and_the_packs(): void
    {
        $html = $this->page('/topup', $this->user(1234567, 890))
            ->assertSee('<strong class="balance-value">1,234,567</strong>', false)
            ->assertSee('<strong class="stat-value">890</strong>', false)
            ->assertSee('href="' . route('cashout.create') . '" class="btn">Cash out to GCash', false)
            ->assertSee('<input type="checkbox" name="agree" required>', false)
            ->assertSee('id="payButton" disabled>Pay PHP 500 with GCash<', false)
            ->getContent();

        preg_match_all('/<input type="radio" name="amount" value="(\d+)"\s*(checked)?/', $html, $packs);
        $this->assertSame(['100', '200', '500', '1000', '2000'], $packs[1]);
        $this->assertSame(['', '', 'checked', '', ''], $packs[2]);
    }

    public function test_activity_shows_what_happened_to_the_coins(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        $from = $other->username;

        $cases = [
            [fn () => $this->topUp($user, 1000, 'completed'), 'Top-up', 'Completed', '+1,000'],
            [fn () => $this->topUp($user, 200, 'pending'), 'Top-up', 'Pending', '200'],
            [fn () => $this->topUp($user, 100, 'failed'), 'Top-up', 'Failed', '100'],
            [fn () => $this->cashOut($user, 500, 'completed'), 'Cash-out', 'Completed', '-500'],
            [fn () => $this->cashOut($user, 500, 'pending'), 'Cash-out', 'Pending', '500'],
            [fn () => $this->cashOut($user, 500, 'rejected'), 'Cash-out', 'Rejected, coins returned', '500'],
            [fn () => $this->marketTrade($user, $other, 'completed'), 'Bought AK-47', "From {$from}", '-70'],
            [fn () => $this->marketTrade($user, $other, 'pending'), 'Bought AK-47', "Pending, from {$from}", '70'],
            [fn () => $this->marketTrade($other, $user, 'completed'), 'Sold AK-47', "To {$from}", '+70'],
            [fn () => $this->auctionTrade($user, $other, 'completed'), 'Bought AK-47', "From {$from}", '-80'],
            [fn () => $this->auctionTrade($other, $user, 'completed'), 'Sold AK-47', "To {$from}", '+80'],
            [fn () => $this->auctionTrade($other, $user, 'pending'), 'Sold AK-47', "Pending, to {$from}", '80'],
        ];
        foreach ($cases as $i => [$create, $title, $detail, $amount]) {
            $this->travelTo('2026-01-' . (10 + $i));
            $create();
            $class = str_starts_with($detail, 'Pending') ? 'amount pending' : ($amount[0] === '+' ? 'amount gained' : 'amount');
            $newest = $this->activity($user)[0];
            $this->assertSame([$title, "{$detail}, Jan " . (10 + $i) . ', 2026', $class, $amount], $newest);
        }
    }

    public function test_activity_is_the_users_own_five_newest(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        $create = [
            fn () => $this->topUp($user, 100, 'completed'),
            fn () => $this->topUp($user, 200, 'completed'),
            fn () => $this->marketTrade($user, $other, 'completed'),
            fn () => $this->cashOut($user, 500, 'completed'),
            fn () => $this->auctionTrade($user, $other, 'completed'),
            fn () => $this->topUp($user, 1000, 'completed'),
            // None of these belong in the list
            fn () => $this->marketTrade($user, $other, 'failed'),
            fn () => $this->auctionTrade($user, $other, 'failed'),
            fn () => $this->topUp($other, 2000, 'completed'),
            fn () => $this->cashOut($other, 200, 'completed'),
            fn () => $this->marketTrade($other, $this->user(), 'completed'),
        ];
        foreach ($create as $i => $record) {
            $this->travelTo('2026-01-' . (10 + $i));
            $record();
        }

        $this->assertSame(['+1,000', '-80', '-500', '-70', '+200'], array_column($this->activity($user), 3));

        // The number of queries does not grow with the number of trades
        $count = function () use ($user) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->page('/topup', $user);

            return count(DB::getQueryLog());
        };
        $before = $count();
        foreach (range(1, 4) as $_) {
            $this->marketTrade($user, $this->user(), 'completed');
            $this->auctionTrade($user, $this->user(), 'completed');
        }
        $this->assertSame($before, $count());
    }

    public function test_activity_with_a_deleted_item_or_person_and_hostile_text(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        $other->update(['username' => self::HOSTILE]);
        $this->marketTrade($user, $other, 'completed')->item->update(['name' => self::HOSTILE]);
        $this->auctionTrade($user, $other, 'completed')->auctionItem->update(['name' => self::HOSTILE]);

        $this->page('/topup', $user)
            ->assertSee('Bought ' . self::HOSTILE)->assertSee('From ' . self::HOSTILE)
            ->assertDontSee('<b onclick', false)->assertDontSee(e(e(self::HOSTILE)), false);

        $this->travelTo(now()->addDay());
        $trade = $this->marketTrade($user, $this->user(), 'completed');
        $trade->update(['seller_id' => 0]);
        $trade->item->delete();
        [$title, $detail] = $this->activity($user)[0];
        $this->assertSame('Bought a deleted item', $title);
        $this->assertStringStartsWith('From a deleted user, ', $detail);
    }

    public function test_payment_pages_say_what_happened(): void
    {
        $user = $this->user();
        $topUp = $this->topUp($user, 1000, 'pending');

        $this->payMongoAnswers('succeeded');
        $this->page("/topup/payment-success/{$topUp->id}", $user)
            ->assertSeeInOrder(['1,000', 'GSCoins were added to your wallet.', 'PHP 1,000.00'])
            ->assertSee('<strong>1,000</strong> <span class="visually-hidden">GSCoins</span>', false) // the new balance in the header
            ->assertDontSee('shortly');
        $this->assertCoins($user, 1000, 0);

        $topUp = $this->topUp($user, 100, 'pending');
        $this->payMongoAnswers('processing');
        $this->page("/topup/payment-success/{$topUp->id}", $user)->assertSee('Waiting for GCash payment')->assertSee('Check status');

        $this->payMongoAnswers('awaiting_payment_method');
        $this->assertShownOnce('Payment was not successful. Please try again.', $this->followingRedirects()->get("/topup/payment-success/{$topUp->id}"));

        // Not this user's top-up
        $this->assertShownOnce('Payment verification failed. Please contact support if coins are not added.',
            $this->actingAs($this->user())->followingRedirects()->get("/topup/payment-success/{$topUp->id}")->assertSee('<h1>Wallet</h1>', false));
    }

    public function test_cash_out_shows_the_answer_once_and_waits_for_the_pending_request(): void
    {
        $user = $this->user(150);
        $send = fn (array $data) => $this->actingAs($user->fresh())->from('/cashout/request')->followingRedirects()
            ->post('/cashout/store', $data + ['gcash_number' => '09123456789', 'amount' => 100, 'agree_terms' => 'on'])->assertOk();

        $page = $send(['gcash_number' => '0912', 'amount' => 200]);
        $this->assertShownOnce('<p>Enter a valid GCash number (09XXXXXXXXX or +639XXXXXXXXX).</p>', $page);
        $page->assertSee('value="0912"', false)->assertSee('<option value="200" selected>', false);
        $this->assertSame(0, $this->disabledFields($page));

        $this->assertShownOnce('Insufficient GSCoins for this cash-out.', $send(['amount' => 200]));

        $page = $send([]);
        $this->assertShownOnce('Cash-out request submitted successfully!', $page);
        $page->assertSee('You have a pending cash-out request');
        $this->assertSame(4, $this->disabledFields($page));

        $this->assertShownOnce('You already have a pending cash-out request. Please wait for it to be processed.', $send([]));

        $page = $this->actingAs($user)->withSession(['error' => 'Something else'])->get('/cashout/request');
        $this->assertShownOnce('Something else', $page);
    }

    public function test_cash_out_history_lists_each_request_once(): void
    {
        $user = $this->user();
        $this->cashOut($user, 1000, 'completed');
        $this->cashOut($user, 500, 'completed');
        $this->cashOut($user, 200, 'rejected');
        $this->cashOut($this->user(), 100, 'pending');

        $page = $this->page('/cashout/history', $user)
            ->assertSeeInOrder(['Pending', '0', 'PHP 0.00', 'Completed', '2', 'PHP 1,500.00', 'Rejected', '1', 'PHP 200.00', '3 requests'])
            ->assertDontSee('Approved');
        $this->assertSame(2, substr_count($page->getContent(), '<tr data-status="completed">'));
        $this->assertSame(1, substr_count($page->getContent(), '<tr data-status="rejected">'));
        $this->assertSame(3, substr_count($page->getContent(), '09123456789'));
    }

    public function test_top_up_history_totals_count_received_money_only(): void
    {
        $user = $this->user();
        foreach (['completed' => [1000, 500], 'pending' => [2000], 'failed' => [200]] as $status => $amounts) {
            foreach ($amounts as $amount) {
                $this->topUp($user, $amount, $status);
            }
        }
        $this->topUp($this->user(), 100, 'completed');

        $page = $this->page('/topup/user/topup-history', $user)
            ->assertSeeInOrder(['Completed top-ups', '2', 'PHP&nbsp;1,500.00 paid', 'GSCoins received', '1,500', 'PHP&nbsp;750.00', '1 pending, 1 failed'], false)
            ->assertSee('<td data-label="Status">Failed</td>', false);
        $this->assertSame(4, substr_count($page->getContent(), '<td data-label="ID">'));
    }

    private function page(string $url, User $user): TestResponse
    {
        return $this->actingAs($user->fresh())->get($url)->assertOk()
            ->assertSee('css/app.css')->assertSee('class="side-nav"', false)->assertDontSee('<style', false);
    }

    /** The rows of the list: title, detail, class of the amount, amount */
    private function activity(User $user): array
    {
        preg_match_all('/<strong>([^<]*)<\/strong>\s*<p class="muted">([^<]*)<\/p>\s*<\/div>\s*<span class="([^"]*)">([^<]*)</',
            $this->page('/topup', $user)->getContent(), $rows, PREG_SET_ORDER);

        return array_map(fn ($row) => array_map('html_entity_decode', array_slice($row, 1)), $rows);
    }

    private function assertShownOnce(string $text, TestResponse $page): void
    {
        $this->assertSame(1, substr_count($page->assertOk()->getContent(), $text), $text);
    }

    private function disabledFields(TestResponse $page): int
    {
        $this->assertSame(1, preg_match('/<form class="panel".*?<\/form>/s', $page->getContent(), $form));

        return preg_match_all('/<(?:input|select|button)\b[^>]*\sdisabled/', $form[0]);
    }

    private function payMongoAnswers(string $status): void
    {
        $answer = new Response(200, [], json_encode(['data' => ['attributes' => ['status' => $status]]]));
        $this->app->instance(Client::class, new Client(['handler' => HandlerStack::create(new MockHandler([$answer]))]));
    }

    private function topUp(User $user, int $amount, string $status): TopUp
    {
        return TopUp::create(['user_id' => $user->id, 'amount' => $amount, 'gs_coins' => $amount, 'payment_method' => 'gcash', 'status' => $status, 'payment_id' => 'pi_test']);
    }

    private function cashOut(User $user, int $amount, string $status): CashOutRequest
    {
        return CashOutRequest::create(['user_id' => $user->id, 'gcash_number' => '09123456789', 'amount' => $amount, 'status' => $status]);
    }

    private function marketTrade(User $buyer, User $seller, string $status): MarketTransaction
    {
        return MarketTransaction::create(['market_item_id' => $this->marketItem($seller, 70)->id, 'buyer_id' => $buyer->id, 'seller_id' => $seller->id, 'price' => 70, 'status' => $status]);
    }

    private function auctionTrade(User $buyer, User $seller, string $status): AuctionTransaction
    {
        return AuctionTransaction::create(['auction_item_id' => $this->auction($seller)->id, 'buyer_id' => $buyer->id, 'seller_id' => $seller->id, 'price' => 80, 'status' => $status]);
    }
}
