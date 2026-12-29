<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;

class AdminAccountsTest extends CoinTestCase
{
    public function test_an_admin_can_open_the_accounts_page(): void
    {
        $admin = $this->user();
        $admin->forceFill(['is_admin' => 1, 'role' => 'admin'])->save();

        // Windows also opens a view name with the wrong capitals, so check the name itself
        $this->actingAs($admin)->get('/admin/accounts')
            ->assertOk()
            ->assertViewIs('admin.account-manage');
    }

    public function test_a_refused_email_does_not_stop_bans_from_being_applied_or_lifted(): void
    {
        Mail::shouldReceive('raw')->times(4)->andThrow(new \Exception('Address refused'));
        [$first, $second] = [$this->user(), $this->user()];
        $admin = $this->actingAs($this->admin());

        $ban = ['ban_types' => ['trade'], 'trade_duration' => 1, 'trade_reason' => 'x'];
        $admin->post(route('admin.accounts.applyBan', $first), $ban)->assertSessionHas('success');
        $this->assertEquals(1, $first->fresh()->trade_disabled);
        $admin->post(route('admin.accounts.reverseBan', $first), ['reverse_types' => ['trade']])->assertSessionHas('success');

        $expired = ['is_muted' => true, 'mute_ends_at' => now()->subHour()];
        $first->update($expired);
        $second->update($expired);
        $this->artisan('app:unban-expired-users')->assertSuccessful();
        $this->assertEquals([0, 0], [$first->fresh()->is_muted, $second->fresh()->is_muted]);
    }
}
