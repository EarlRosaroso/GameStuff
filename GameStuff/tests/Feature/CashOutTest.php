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
}
