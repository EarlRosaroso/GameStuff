<?php

namespace Tests\Feature;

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
}
