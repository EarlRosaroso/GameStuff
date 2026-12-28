<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TopUp;

class TopUpHistoryController extends Controller
{
    public function index()
    {
        // Fetch the user's top-up history (newest first)
        $topups = TopUp::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('user.topup-history', compact('topups'));
    }
}
