<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class UserStatusController extends Controller
{
    /**
     * Check user restrictions: muted or trade disabled.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkRestrictions(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $user = User::find($request->user_id);

        return response()->json([
            'is_muted' => $user->is_muted,           // 0 or 1
            'trade_disabled' => $user->trade_disabled, // 0 or 1
        ]);
    }
}
