<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BlockedUser;
use Illuminate\Support\Facades\Auth;

class BlockedUserController extends Controller
{
    /**
     * Toggle block/unblock a user
     */
    public function createOrToggle(Request $request)
    {
        $request->validate([
            'blocked_id' => 'required|exists:users,id',
        ]);

        $userId = Auth::id();
        $blockedId = $request->blocked_id;

        if ($userId == $blockedId) {
            return back()->withErrors('You cannot block yourself.');
        }

        // Get existing block or create new
        $blockedUser = BlockedUser::firstOrNew([
            'user_id' => $userId,
            'blocked_id' => $blockedId,
        ]);

        // Toggle active if exists, otherwise set active = 1
        $blockedUser->active = $blockedUser->exists ? !$blockedUser->active : 1;
        $blockedUser->save();

        // Optionally: flash a message
        $message = $blockedUser->active ? 'User blocked.' : 'User unblocked.';
        return back()->with('status', $message);
    }
}
