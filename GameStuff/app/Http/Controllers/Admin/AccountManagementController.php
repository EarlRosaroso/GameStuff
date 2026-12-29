<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class AccountManagementController extends Controller
{
    // Show users
    public function index()
    {
        $users = User::paginate(20);

        $users->getCollection()->transform(function ($user) {
            // Prepare active bans
            $activeBans = [
                'mute' => $user->is_muted ? [
                    'reason' => $user->mute_reason ?? 'N/A',
                    'expires_at' => $user->mute_ends_at ? $user->mute_ends_at->format('Y-m-d') : 'Permanent',
                ] : null,
                'trade' => $user->trade_disabled ? [
                    'reason' => $user->trade_ban_reason ?? 'N/A',
                    'expires_at' => $user->trade_ban_ends_at ? $user->trade_ban_ends_at->format('Y-m-d') : 'Permanent',
                ] : null,
            ];

            $user->setAttribute('active_bans', $activeBans);

            // Prepare ban status
            $banStatus = [];
            if ($user->is_muted) {
                $banStatus[] = 'Muted';
            }
            if ($user->trade_disabled) {
                $banStatus[] = 'Trade Disabled';
            }
            $user->setAttribute('ban_status', count($banStatus) ? implode(' & ', $banStatus) : 'N/A');

            return $user;
        });

        return view('admin.account-manage', compact('users'));
    }

    // Apply Ban
    public function applyBan(Request $request, User $user)
    {
        if (!auth()->user()->is_admin) {
            return back()->with('error', 'Unauthorized.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot ban yourself.');
        }

        $now = now();
        $emailContent = []; // Array to store parts of the email body
        $banApplied = false;

        // Global Mute
        if (in_array('mute', $request->ban_types ?? [])) {
            $duration = (int) $request->mute_duration;
            $endsAt = $duration === 0 ? null : $now->copy()->addDays($duration);

            $user->update([
                'is_muted' => true,
                'mute_reason' => $request->mute_reason,
                'mute_ends_at' => $endsAt,
            ]);
            
            $banApplied = true;
            $endsAtString = $endsAt ? ' until ' . $endsAt->format('Y-m-d H:i:s') : ' permanently';
            $emailContent[] = "Your account has been Muted for the following reason: \"{$request->mute_reason}\"{$endsAtString}.";
        }

        // Trade Ban
        if (in_array('trade', $request->ban_types ?? [])) {
            $duration = (int) $request->trade_duration;
            $endsAt = $duration === 0 ? null : $now->copy()->addDays($duration);

            $user->update([
                'trade_disabled' => true,
                'trade_ban_reason' => $request->trade_reason,
                'trade_ban_ends_at' => $endsAt,
            ]);

            $banApplied = true;
            $endsAtString = $endsAt ? ' until ' . $endsAt->format('Y-m-d H:i:s') : ' permanently';
            $emailContent[] = "Your trading ability has been Banned for the following reason: \"{$request->trade_reason}\"{$endsAtString}.";
        }
        
        // ⭐ EMAIL LOGIC FOR APPLY BAN
        if ($banApplied && !empty($emailContent)) {
            $subject = 'Account Action Notification: Ban Applied';
            $body = implode("\n\n", $emailContent); // Join all ban messages

            // Send raw text email. The ban is already saved, so a refused address (such as <id>@steam) is only logged
            rescue(fn () => Mail::raw($body, function ($message) use ($user, $subject) {
                $message->to($user->email)
                        ->subject($subject);
            }));
        }
        // ⭐ END EMAIL LOGIC

        return back()->with('success', 'Ban/Trade action applied successfully.');
    }

    // Reverse Ban
    public function reverseBan(Request $request, User $user)
    {
        if (!auth()->user()->is_admin) {
            return back()->with('error', 'Unauthorized action.');
        }

        $banTypes = $request->input('reverse_types', []); // match your form input name
        $emailContent = []; // Array to store reversal messages
        $banReversed = false;

        if (in_array('mute', $banTypes)) {
            $oldReason = $user->mute_reason; // Capture old reason for email
            $user->update([
                'is_muted' => false,
                'mute_reason' => null,
                'mute_ends_at' => null,
            ]);
            $banReversed = true;
            $emailContent[] = "Your account has been UNBANNED (Mute). The original reason was: \"{$oldReason}\".";
        }

        if (in_array('trade', $banTypes)) {
            $oldReason = $user->trade_ban_reason; // Capture old reason for email
            $user->update([
                'trade_disabled' => false,
                'trade_ban_reason' => null,
                'trade_ban_ends_at' => null,
            ]);
            $banReversed = true;
            $emailContent[] = "Your trading ability has been UNBANNED (Trade Ban). The original reason was: \"{$oldReason}\".";
        }

        // ⭐ EMAIL LOGIC FOR REVERSE BAN
        if ($banReversed && !empty($emailContent)) {
            $subject = 'Account Action Notification: Ban Reversed';
            $body = implode("\n\n", $emailContent); // Join all reversal messages

            // Send raw text email. The ban is already saved, so a refused address (such as <id>@steam) is only logged
            rescue(fn () => Mail::raw($body, function ($message) use ($user, $subject) {
                $message->to($user->email)
                        ->subject($subject);
            }));
        }
        // ⭐ END EMAIL LOGIC

        return back()->with('success', 'Selected bans have been reversed.');
    }
}
