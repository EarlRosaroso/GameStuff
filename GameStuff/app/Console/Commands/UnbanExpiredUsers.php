<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail; // ⭐ Added Mail Facade

class UnbanExpiredUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:unban-expired-users';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Checks the User database and lifts any expired mute or trade bans.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting ban expiration check...');
        $now = Carbon::now();
        $unbannedCount = 0;

        // --- Mute Ban Expiration Check ---
        
        // Find users who are muted AND their mute_ends_at time has passed (or is now)
        $expiredMutes = User::where('is_muted', true)
                            ->whereNotNull('mute_ends_at')
                            ->where('mute_ends_at', '<=', $now)
                            ->get();

        $this->comment("Found {$expiredMutes->count()} expired mute bans.");
        
        foreach ($expiredMutes as $user) {
            $oldReason = $user->mute_reason ?? 'not given'; // Capture old reason before update

            // Repeat the checks in the update: another run may have lifted it, or an admin extended it, since the read
            $lifted = User::whereKey($user->id)->where('is_muted', true)->where('mute_ends_at', '<=', $now)->update([
                'is_muted' => false,
                'mute_reason' => null,
                'mute_ends_at' => null,
            ]);
            if (!$lifted) continue;
            
            // ⭐ Send Mute Lifted Email. A refused address must not keep the other users banned
            $body = "You can chat again. Your mute has ended. The reason for the mute was: {$oldReason}.";
            rescue(fn () => Mail::raw($body, function ($message) use ($user) {
                $message->to($user->email)->subject('You can chat again on GameStuff');
            }));
            
            $this->line("✅ Mute lifted for User ID: {$user->id} ({$user->name})");
            $unbannedCount++;
        }

        // --- Trade Ban Expiration Check ---

        // Find users who are trade disabled AND their trade_ban_ends_at time has passed (or is now)
        $expiredTradeBans = User::where('trade_disabled', true)
                                ->whereNotNull('trade_ban_ends_at')
                                ->where('trade_ban_ends_at', '<=', $now)
                                ->get();

        $this->comment("Found {$expiredTradeBans->count()} expired trade bans.");
        
        foreach ($expiredTradeBans as $user) {
            $oldReason = $user->trade_ban_reason ?? 'not given'; // Capture old reason before update

            $lifted = User::whereKey($user->id)->where('trade_disabled', true)->where('trade_ban_ends_at', '<=', $now)->update([
                'trade_disabled' => false,
                'trade_ban_reason' => null,
                'trade_ban_ends_at' => null,
            ]);
            if (!$lifted) continue;
            
            // ⭐ Send Trade Ban Lifted Email
            $body = "You can trade again. Your trade ban has ended. The reason for the ban was: {$oldReason}.";
            rescue(fn () => Mail::raw($body, function ($message) use ($user) {
                $message->to($user->email)->subject('You can trade again on GameStuff');
            }));
            
            $this->line("✅ Trade ban lifted for User ID: {$user->id} ({$user->name})");
            $unbannedCount++;
        }

        if ($unbannedCount > 0) {
            $this->info("\nOperation complete! Successfully unbanned {$unbannedCount} user instances.");
        } else {
            $this->info("\nOperation complete. No expired bans were found today.");
        }

        return Command::SUCCESS;
    }
}
