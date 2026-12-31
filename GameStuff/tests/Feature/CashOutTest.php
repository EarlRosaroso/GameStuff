<?php

namespace Tests\Feature;

use App\Models\CashOutRequest;
use App\Models\User;

class CashOutTest extends CoinTestCase
{
    private function request(User $user, int $amount)
    {
        return $this->actingAs($user->fresh())
            ->post('/cashout/store', ['gcash_number' => '09123456789', 'amount' => $amount]);
    }

    private function decide(CashOutRequest $cashout, string $status)
    {
        $admin = $this->user();
        $admin->forceFill(['is_admin' => 1, 'role' => 'admin'])->save();

        return $this->actingAs($admin)->put("/admin/cashout/update/{$cashout->id}", ['status' => $status]);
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
            preg_match_all('~<form action="' . preg_quote($url) . '" method="POST" data-confirm="([^"]*)">(.*?)</form>~s', $html, $forms);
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

        // The script against double clicks must come after the question
        $this->get('/admin/cashouts')->assertSeeInOrder(['confirm(form.dataset.confirm)', 'js/sign-in.js'], false);

        $this->from('/admin/cashouts')->followingRedirects()->put($url, ['status' => 'completed'])->assertSee('has been approved');
        $this->from('/admin/cashouts')->followingRedirects()->put($url, ['status' => 'rejected'])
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
