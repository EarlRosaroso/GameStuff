<?php

namespace Tests\Feature;

use App\Models\CashOutRequest;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class CashOutTest extends CoinTestCase
{
    private function request(User $user, int $amount)
    {
        return $this->actingAs($user->fresh())
            ->post('/cashout/store', ['gcash_number' => '09123456789', 'amount' => $amount]);
    }

    private function decide(CashOutRequest $cashout, string $status, array $fields = ['reject_reason' => 'Wrong number'])
    {
        $admin = $this->user();
        $admin->forceFill(['is_admin' => 1, 'role' => 'admin'])->save();

        return $this->actingAs($admin)->put("/admin/cashout/update/{$cashout->id}", ['status' => $status] + $fields);
    }

    private function pending(User $user): CashOutRequest
    {
        $this->request($user, 100)->assertSessionHas('success');

        return CashOutRequest::where('user_id', $user->id)->where('status', 'pending')->sole();
    }

    public function test_request_reserves_once(): void
    {
        $user = $this->user(700);

        $this->request($user, 1000)->assertSessionHasErrors('error');
        $this->request($user, 500)->assertSessionHas('success');
        $this->request($user, 200)->assertSessionHasErrors('error');

        $this->assertCoins($user, 200, 500);
        $this->assertSame(1, CashOutRequest::where('user_id', $user->id)->count());
    }

    public function test_the_pages_say_how_long_a_cash_out_takes(): void
    {
        $this->actingAs($this->user());
        foreach (['/cashout/request', '/help'] as $url) {
            $this->get($url)->assertOk()->assertSee('usually takes up to 48 hours');
        }
    }

    public function test_approve_and_reject_happen_only_once(): void
    {
        foreach (['completed' => 100, 'rejected' => 200] as $status => $spendable) {
            // 300 more coins are locked elsewhere: a second decision would take them
            $user = $this->user(200, 300);
            $this->request($user, 100)->assertSessionHas('success');
            $cashout = CashOutRequest::where('user_id', $user->id)->sole();

            $this->decide($cashout, $status)->assertSessionHas('success');
            $this->decide($cashout, 'completed')->assertSessionHas('error');
            $this->decide($cashout, 'rejected')->assertSessionHas('error');

            $this->assertCoins($user, $spendable, 300);
            $this->assertSame($status, $cashout->fresh()->status);
            $this->assertSame(1, Notification::where('user_id', $user->id)->count());
        }
    }

    public function test_the_user_is_told_the_decision_with_its_reason_or_reference(): void
    {
        $user = $this->user(1000);
        $both = fn (string $reason, string $reference) => ['reject_reason' => $reason, 'gcash_reference' => $reference];
        foreach ([
            ['completed', $both('Not saved', ' 12-AB 3 '), null, '12-AB 3', 'was approved. GCash reference: 12-AB 3.'],
            ['completed', $both('Not saved', ' '), null, null, 'was approved.'],
            ['rejected', $both(' <b>Wrong</b> number ', '123'), '<b>Wrong</b> number', null, 'was rejected and your GSCoins were returned. Reason: <b>Wrong</b> number'],
        ] as [$status, $fields, $reason, $reference, $text]) {
            $cashout = $this->pending($user);
            $this->decide($cashout, $status, $fields)->assertSessionHas('success');

            $cashout->refresh();
            $this->assertSame([$status, $reason, $reference], [$cashout->status, $cashout->reject_reason, $cashout->gcash_reference]);
            $notification = Notification::where('user_id', $user->id)->latest('id')->first();
            $this->assertSame('cashout', $notification->type);
            $this->assertEquals(['cashout_id' => $cashout->id, 'status' => $status, 'message' => "Your cash-out #{$cashout->id} of PHP 100.00 {$text}"], $notification->data);
        }

        $notes = ['<p class="muted">GCash reference: 12-AB 3</p>', '<p class="muted">Reason: &lt;b&gt;Wrong&lt;/b&gt; number</p>'];
        $page = $this->actingAs($user->fresh())->get('/cashout/history')->assertOk()->assertDontSee('<b>Wrong', false);
        foreach ($notes as $note) {
            $page->assertSee($note, false);
        }
        $this->assertSame(2, substr_count($page->getContent(), '<p class="muted">Reason:') + substr_count($page->getContent(), '<p class="muted">GCash reference:'));
        $this->get('/notifications')->assertDontSee('<b>Wrong', false)
            ->assertSeeInOrder(['href="' . route('cashout.history') . '"', '<strong>Cash-out</strong>', 'Reason: &lt;b&gt;Wrong&lt;/b&gt; number</p>'], false);

        $this->actingAs($this->admin())->get('/admin/cashouts')->assertDontSee('<b>Wrong', false)
            ->assertSeeInOrder(['<p>Reason: &lt;b&gt;Wrong&lt;/b&gt; number</p>', 'No actions', '<p>GCash reference: 12-AB 3</p>'], false);

        $other = $this->user(100);
        $this->pending($other);
        foreach (['/cashout/history', '/notifications'] as $uri) {
            $this->actingAs($other)->get($uri)->assertOk()->assertDontSee('Wrong')->assertDontSee('12-AB 3');
        }
    }

    public function test_a_refused_reason_or_reference_changes_nothing(): void
    {
        $user = $this->user(100);
        $cashout = $this->pending($user);
        $refused = function (string $status, array $fields, string $error) use ($user, $cashout) {
            $this->decide($cashout, $status, $fields)->assertSessionHasErrors([array_key_first($fields) => $error]);

            $this->assertCoins($user, 0, 100);
            $this->assertSame(['pending', null], [$cashout->fresh()->status, $cashout->fresh()->decisionNote()]);
            $this->assertSame(0, Notification::where('user_id', $user->id)->count());
        };

        foreach ([null, '   '] as $reason) {
            $refused('rejected', ['reject_reason' => $reason], 'Please give a reason for the rejection.');
        }
        $refused('rejected', ['reject_reason' => str_repeat('x', 501)], 'The reason can have 500 characters at most.');
        $refused('completed', ['gcash_reference' => str_repeat('1', 51)], 'The GCash reference can have 50 characters at most.');
        $refused('completed', ['gcash_reference' => '12<b>'], 'The GCash reference can only have letters, digits, spaces and dashes.');

        // As JSON, a status of true would loosely equal every status
        $this->actingAs($this->admin())->putJson("/admin/cashout/update/{$cashout->id}", ['status' => true])->assertSessionHas('error', 'Invalid status value.');

        $this->decide($cashout, 'rejected', ['reject_reason' => str_repeat('x', 500)])->assertSessionHas('success');
    }

    public function test_a_failing_notification_undoes_the_decision(): void
    {
        $user = $this->user(100);
        $cashout = $this->pending($user);
        Notification::created(fn () => throw new \RuntimeException('No notification'));

        foreach (['completed', 'rejected'] as $status) {
            $this->decide($cashout, $status)->assertStatus(500);

            $this->assertCoins($user, 0, 100);
            $this->assertSame(['pending', null], [$cashout->fresh()->status, $cashout->fresh()->decisionNote()]);
            $this->assertSame(0, Notification::where('user_id', $user->id)->count());
        }
    }

    public function test_every_admin_is_told_about_a_new_request_once(): void
    {
        [$admin, $other, $bystander] = [$this->admin(), $this->admin(), $this->user()];
        $user = $this->user(150);
        $user->update(['username' => "<b>{$user->id}</b>"]);
        $told = fn () => Notification::where('type', 'cashout_request')->whereIn('user_id', [$admin->id, $other->id, $bystander->id, $user->id])
            ->orderBy('user_id')->pluck('user_id')->all();
        $events = fn () => Http::recorded(fn ($request) => str_ends_with($request->url(), ':3000/emit-report'))->map(fn ($pair) => $pair[0]->data());

        $this->request($user, 200)->assertSessionHasErrors('error'); // too few coins
        $this->assertSame([[], 0], [$told(), $events()->count()]);

        DB::enableQueryLog();
        $cashout = $this->pending($user);
        // One lock for everyone a notification goes to, in order of id: otherwise a bid with an admin can deadlock
        $lock = collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], '`users`') && str_ends_with($query['query'], 'for update'))->sole();
        DB::disableQueryLog();
        $this->assertStringContainsString('order by `id` asc', $lock['query']);
        $this->assertEmpty(array_diff([$user->id, $admin->id, $other->id], $lock['bindings']));
        $this->assertSame([$admin->id, $other->id], $told());
        $message = "{$user->username} asked to cash out PHP 100.00 (request #{$cashout->id}).";
        $this->assertEquals(['cashout_id' => $cashout->id, 'message' => $message], Notification::where('user_id', $admin->id)->sole()->data); // no GCash number
        $event = $events()->where('userId', $admin->id)->sole();
        $this->assertSame(['cashout_request', ['report_id' => $cashout->id, 'message' => $message]], [$event['type'], $event['payload']]);

        $this->request($user, 100)->assertSessionHasErrors('error'); // already one pending
        $this->assertSame([$admin->id, $other->id], $told());

        $this->actingAs($admin)->get('/api/notifications')->assertJsonCount(1)->assertJson([['type' => 'cashout_request', 'message' => $message]]);
        $this->get('/notifications')->assertDontSee($user->username, false)
            ->assertSeeInOrder(['href="' . route('admin.cashouts') . '"', '<strong>Cash-out request</strong>', '<p>' . e($message) . '</p>'], false);

        Notification::create(['user_id' => $bystander->id, 'type' => 'cashout_request', 'data' => ['message' => $message], 'is_read' => false]);
        $this->actingAs($bystander)->get('/api/notifications')->assertExactJson([]);
        $this->get('/notifications')->assertDontSee('asked to cash out');
    }

    public function test_a_request_needs_its_notification_but_not_the_chat_server(): void
    {
        $admin = $this->admin();
        $user = $this->user(100);
        Http::swap(new Factory());
        Http::fake(fn () => throw new ConnectionException('cURL error 7: Connection refused'));
        $this->pending($user);
        $this->assertCoins($user, 0, 100);
        $this->assertSame(1, Notification::where('user_id', $admin->id)->count());

        $user = $this->user(100);
        Notification::created(fn () => throw new \RuntimeException('No notification'));
        $this->request($user, 100)->assertSessionHasErrors('error');
        $this->assertCoins($user, 100, 0);
        $this->assertSame([0, 1], [CashOutRequest::where('user_id', $user->id)->count(), Notification::where('user_id', $admin->id)->count()]);
    }

    public function test_the_admin_page_shows_the_oldest_pending_request_first(): void
    {
        $user = $this->user();
        $ids = [];
        foreach ([['completed', 4], ['pending', 3], ['pending', 2], ['rejected', 1], ['pending', 2]] as [$status, $days]) {
            $cashout = CashOutRequest::create(['user_id' => $user->id, 'gcash_number' => '09123456789', 'amount' => 100, 'status' => $status]);
            $cashout->forceFill(['created_at' => now()->startOfDay()->subDays($days)])->save();
            $ids[] = $cashout->id;
        }

        $page = $this->actingAs($this->admin())->get('/admin/cashouts')->assertOk();
        $shown = $page->viewData('requests')->pluck('id')->intersect($ids)->values()->all();
        $this->assertSame([$ids[1], $ids[2], $ids[4], $ids[3], $ids[0]], $shown);
        preg_match_all('/<option value="(\w*)">/', $page->getContent(), $options);
        $this->assertSame(['', 'pending', 'completed', 'rejected'], $options[1]);
    }

    public function test_reject_never_takes_more_than_is_locked(): void
    {
        $user = $this->user(0, 50);
        $cashout = CashOutRequest::create([
            'user_id' => $user->id, 'gcash_number' => '09123456789', 'amount' => 100, 'status' => 'pending',
        ]);

        $this->decide($cashout, 'rejected')->assertSessionHas('error');
        $this->assertCoins($user, 0, 50);
        $this->assertSame('pending', $cashout->fresh()->status);
    }

    public function test_the_admin_page_asks_and_sends_the_right_decision(): void
    {
        $user = $this->user(1000);
        $this->request($user, 100);
        $cashout = CashOutRequest::where('user_id', $user->id)->sole();
        $url = route('admin.cashout.update', $cashout->id);
        $forms = function () use ($url) {
            $html = $this->actingAs($this->admin())->get('/admin/cashouts')->assertOk()->getContent();
            preg_match_all('~<form action="' . preg_quote($url) . '" method="POST" class="button-row" data-confirm="([^"]*)">(.*?)</form>~s', $html, $forms);
            $this->assertSame(count($forms[0]), substr_count($html, "\"$url\""));

            return $forms;
        };

        [, $questions, $fields] = $forms();
        $this->assertSame([
            "Approve cash-out #{$cashout->id} of PHP 100.00 to GCash number 09123456789, for {$user->username} (#{$user->id})?",
            "Reject cash-out #{$cashout->id} of PHP 100.00 and return the coins to {$user->username} (#{$user->id})?",
        ], array_map('html_entity_decode', $questions));
        foreach (['completed' => 'data-busy="Approving...">Approve<', 'rejected' => 'data-busy="Rejecting...">Reject<'] as $status => $button) {
            $i = $status === 'completed' ? 0 : 1;
            $this->assertStringContainsString($button, $fields[$i]);
            preg_match_all('/name="(\w+)" value="(\w+)"/', $fields[$i], $sent);
            $this->assertSame(['_token', '_method', 'status'], $sent[1]);
            $this->assertSame(['PUT', $status], array_slice($sent[2], 1));
        }
        $this->assertStringContainsString("for=\"reference{$cashout->id}\">GCash reference (optional)</label>", $fields[0]);
        $this->assertMatchesRegularExpression("/<input [^>]*id=\"reference{$cashout->id}\" name=\"gcash_reference\" maxlength=\"50\" autocomplete=\"off\">/", $fields[0]);
        $this->assertStringContainsString("for=\"reason{$cashout->id}\">Reason</label>", $fields[1]);
        $this->assertMatchesRegularExpression("/<input [^>]*id=\"reason{$cashout->id}\" name=\"reject_reason\" maxlength=\"500\" autocomplete=\"off\" required>/", $fields[1]);

        // The script against double clicks must come after the question
        $this->get('/admin/cashouts')->assertSeeInOrder(['confirm(form.dataset.confirm)', 'js/sign-in.js'], false);

        $this->from('/admin/cashouts')->followingRedirects()->put($url, ['status' => 'rejected'])
            ->assertSee('<p>Please give a reason for the rejection.</p>', false);
        $this->from('/admin/cashouts')->followingRedirects()->put($url, ['status' => 'completed'])->assertSee('has been approved');
        $this->from('/admin/cashouts')->followingRedirects()->put($url, ['status' => 'rejected', 'reject_reason' => 'Late'])
            ->assertSee('<p>This request has already been processed.</p>', false);
        $this->assertCount(0, $forms()[0]);
        $this->assertCoins($user, 900, 0);
    }

    public function test_the_admin_page_asks_when_the_user_is_missing(): void
    {
        $cashout = (new CashOutRequest())->forceFill(['id' => 5, 'user_id' => 9, 'gcash_number' => '09123456789', 'amount' => 100, 'status' => 'pending']);

        $this->actingAs($this->admin())->withViewErrors([]);
        $this->view('admin.view-cashouts', ['requests' => collect([$cashout->setRelation('user', null)])])
            ->assertSee('for Unknown (#9)?')->assertSee('return the coins to Unknown (#9)?');
    }
}
