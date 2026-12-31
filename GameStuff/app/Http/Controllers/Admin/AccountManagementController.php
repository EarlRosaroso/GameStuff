<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class AccountManagementController extends Controller
{
    private const SORTS = [
        'newest' => ['created_at', 'desc'],
        'oldest' => ['created_at', 'asc'],
        'coins_high' => ['gs_coins', 'desc'],
        'coins_low' => ['gs_coins', 'asc'],
    ];

    // Show users
    public function index(Request $request)
    {
        // The address can hold anything, also arrays
        $input = array_filter($request->only('search', 'status', 'sort'), 'is_string');
        $search = mb_scrub($input['search'] ?? '');
        $status = $input['status'] ?? '';
        $sort = isset(self::SORTS[$input['sort'] ?? '']) ? $input['sort'] : 'newest';
        [$column, $direction] = self::SORTS[$sort];

        $users = User::query()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->whereAny(['username', 'email', 'steam_id'], 'like', '%' . addcslashes($search, '%_\\') . '%');
                if (ctype_digit($id = ltrim($search, '#'))) {
                    $query->orWhere('id', $id);
                }
            }))
            ->when($status === 'active', fn ($query) => $query->where('is_muted', 0)->where('trade_disabled', 0))
            ->when($status === 'banned', fn ($query) => $query->where('trade_disabled', 1))
            ->when($status === 'muted', fn ($query) => $query->where('is_muted', 1))
            ->orderBy($column, $direction)
            ->orderBy('id', $direction)
            ->paginate(20)
            ->withQueryString();

        return view('admin.account-manage', compact('users', 'search', 'status', 'sort'));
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
            $endsAtString = $endsAt ? 'until ' . $endsAt->format('M j, Y g:i A') : 'permanently';
            $emailContent[] = "You are muted {$endsAtString}. Reason: {$request->mute_reason}.";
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
            $endsAtString = $endsAt ? 'until ' . $endsAt->format('M j, Y g:i A') : 'permanently';
            $emailContent[] = "You are banned from trading {$endsAtString}. Reason: {$request->trade_reason}.";
        }
        
        // ⭐ EMAIL LOGIC FOR APPLY BAN
        if ($banApplied && !empty($emailContent)) {
            $subject = 'Your GameStuff account was muted or banned from trading';
            $body = implode("\n\n", $emailContent); // Join all ban messages

            // Send raw text email. The ban is already saved, so a refused address (such as <id>@steam) is only logged
            rescue(fn () => Mail::raw($body, function ($message) use ($user, $subject) {
                $message->to($user->email)
                        ->subject($subject);
            }));
        }
        // ⭐ END EMAIL LOGIC

        return back()->with('success', 'Selected bans have been applied.');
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
            $oldReason = $user->mute_reason ?? 'not given'; // Capture old reason for email
            $user->update([
                'is_muted' => false,
                'mute_reason' => null,
                'mute_ends_at' => null,
            ]);
            $banReversed = true;
            $emailContent[] = "You can chat again. An admin lifted your mute. The reason for the mute was: {$oldReason}.";
        }

        if (in_array('trade', $banTypes)) {
            $oldReason = $user->trade_ban_reason ?? 'not given'; // Capture old reason for email
            $user->update([
                'trade_disabled' => false,
                'trade_ban_reason' => null,
                'trade_ban_ends_at' => null,
            ]);
            $banReversed = true;
            $emailContent[] = "You can trade again. An admin lifted your trade ban. The reason for the ban was: {$oldReason}.";
        }

        // ⭐ EMAIL LOGIC FOR REVERSE BAN
        if ($banReversed && !empty($emailContent)) {
            $subject = 'A ban on your GameStuff account was lifted';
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
