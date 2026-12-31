<?php

namespace App\Http\Controllers;

use App\Models\MarketItem;
use App\Models\AuctionItem;
use Illuminate\Http\Request;
use Carbon\Carbon;

class GuestDashboardController extends Controller
{
    public function index()
    {
        // 🔒 If user is logged in, send them to the proper dashboard
        if (auth()->check()) {
            session()->reflash(); // or a message for this page is lost

            return redirect()->route('user.dashboard');
        }

        $now = Carbon::now(); 

        // Get market items (ListedItems) - match user dashboard structure
        $ListedItems = MarketItem::with('user.profile')
            ->notTakenDown()
            ->where('bot_status', 'holding')
            ->where('trade_locked_until', '<', $now)
            ->orderBy('created_at', 'desc')
            ->get();

        // Get auction items - match user dashboard structure
        $AuctionItems = AuctionItem::with('user.profile')
            ->notTakenDown()
            ->where('bot_status', 'holding')
            ->where('listing_status', 1)
            ->where('end_time', '>', $now)
            ->where('trade_locked_until', '<', $now)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('guest.dashboard', compact('ListedItems', 'AuctionItems'));
    }
}