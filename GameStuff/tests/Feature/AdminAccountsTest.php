<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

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
        Event::listen(MessageSending::class, function () use (&$tries) {
            $tries++;
            throw new \Exception('Address refused');
        });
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
        $this->assertSame(4, $tries);
    }

    public function test_ban_emails_say_what_changed_until_when_and_why(): void
    {
        $this->travelTo('2027-01-02 15:00:00');
        $user = $this->user();
        $admin = $this->actingAs($this->admin());
        $types = ['mute', 'trade'];

        $admin->post(route('admin.accounts.applyBan', $user), ['ban_types' => $types,
            'mute_duration' => 3, 'mute_reason' => 'Impersonation', 'trade_duration' => 0, 'trade_reason' => 'Abuse']);
        $admin->post(route('admin.accounts.reverseBan', $user), ['reverse_types' => $types]);
        $user->update(['is_muted' => true, 'mute_reason' => null, 'mute_ends_at' => now(),
            'trade_disabled' => true, 'trade_ban_reason' => 'Abuse', 'trade_ban_ends_at' => now()]);
        $this->artisan('app:unban-expired-users')->assertSuccessful();

        $this->assertSame([
            ['Your GameStuff account was muted or banned from trading',
                "You are muted until Jan 5, 2027 3:00 PM. Reason: Impersonation.\n\nYou are banned from trading permanently. Reason: Abuse."],
            ['A ban on your GameStuff account was lifted', "You can chat again. An admin lifted your mute. The reason for the mute was: Impersonation.\n\n"
                . 'You can trade again. An admin lifted your trade ban. The reason for the ban was: Abuse.'],
            ['You can chat again on GameStuff', 'You can chat again. Your mute has ended. The reason for the mute was: not given.'],
            ['You can trade again on GameStuff', 'You can trade again. Your trade ban has ended. The reason for the ban was: Abuse.'],
        ], Mail::mailer()->getSymfonyTransport()->messages()->map->getOriginalMessage()
            // The text between the greeting and the footer
            ->map(fn ($mail) => [$mail->getSubject(), Str::between($mail->getTextBody(), "Hi {$user->username},\n\n", "\n\n--\n")])->all());
    }

    public function test_only_expired_bans_are_lifted_every_five_minutes(): void
    {
        $bans = fn (User $user) => [(bool) $user->fresh()->is_muted, (bool) $user->fresh()->trade_disabled];
        $banned = fn ($end) => tap($this->user())->update([
            'is_muted' => true, 'mute_ends_at' => $end, 'trade_disabled' => true, 'trade_ban_ends_at' => $end,
        ]);
        [$expired, $running, $permanent] = [$banned(now()), $banned(now()->addMinute()), $banned(null)];

        $this->artisan('app:unban-expired-users')->assertSuccessful();

        $this->assertSame([[false, false], [true, true], [true, true]], [$bans($expired), $bans($running), $bans($permanent)]);
        $event = collect(app(Schedule::class)->events())->sole(fn ($event) => str_ends_with($event->command, ' app:unban-expired-users'));
        $this->assertSame('*/5 * * * *', $event->expression);
    }

    public function test_two_runs_at_once_send_one_email_per_ban_and_keep_an_extended_ban(): void
    {
        // While the first email is sent, an admin extends a ban and a second run starts
        Event::listen(MessageSending::class, function () use (&$sent, &$extended, &$end) {
            if (++$sent > 1) return;
            $extended->update([$end => now()->addDay()]);
            $this->artisan('app:unban-expired-users')->assertSuccessful();
        });

        foreach ([['is_muted', 'mute_ends_at'], ['trade_disabled', 'trade_ban_ends_at']] as [$ban, $end]) {
            [, , $extended] = $users = [$this->user(), $this->user(), $this->user()];
            foreach ($users as $user) $user->update([$ban => true, $end => now()->subMinute()]);

            $sent = 0;
            $this->artisan('app:unban-expired-users')->assertSuccessful();

            $this->assertSame(2, $sent, $ban);
            $this->assertEquals([0, 0, 1], array_map(fn ($user) => $user->fresh()->$ban, $users));
        }
    }
}
