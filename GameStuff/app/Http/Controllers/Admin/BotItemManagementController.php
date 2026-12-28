<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketItem;
use App\Models\AuctionItem;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class BotItemManagementController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'market'); // market or auction
        $tradeableTab = $request->get('tradeable', 'tradeable'); // tradeable or non-tradeable

        $now = Carbon::now();

        // Market Items: include holding and trading, with their user
        $marketItems = MarketItem::with('user')
            ->whereIn('bot_status', ['holding', 'trading'])
            ->get();

        $marketTradeable = $marketItems->filter(fn($item) => $item->trade_locked_until === null || $item->trade_locked_until <= $now);
        $marketNonTradeable = $marketItems->filter(fn($item) => $item->trade_locked_until && $item->trade_locked_until > $now);

        // Auction Items: include holding and trading, with their user
        $auctionItems = AuctionItem::with('user')
            ->whereIn('bot_status', ['holding', 'trading'])
            ->get();

        $auctionTradeable = $auctionItems->filter(fn($item) => $item->listing_status == 1);
        $auctionNonTradeable = $auctionItems->filter(fn($item) => $item->listing_status == 0);

        return view('admin.gamestuff-inventory', compact(
            'tab', 'tradeableTab',
            'marketTradeable', 'marketNonTradeable',
            'auctionTradeable', 'auctionNonTradeable'
        ));
    }   
}
