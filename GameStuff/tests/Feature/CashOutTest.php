<?php

namespace Tests\Feature;

use App\Models\CashOutRequest;
use App\Models\Notification;
use App\Models\User;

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
