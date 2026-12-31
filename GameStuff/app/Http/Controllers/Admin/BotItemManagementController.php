<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketItem;
use App\Models\AuctionItem;

class BotItemManagementController extends Controller
{
    public function index()
    {
        $held = fn ($model) => $model::with('user:id,username')->whereIn('bot_status', ['holding', 'trading'])->get();

        [$locked, $tradable] = $held(MarketItem::class)->partition(fn ($item) => $item->trade_locked_until?->isFuture());
        [$listed, $notListed] = $held(AuctionItem::class)->partition(fn ($item) => $item->listing_status == 1);

        return view('admin.gamestuff-inventory', ['sections' => [
            'marketTradable' => ['Market tradable', $tradable],
            'marketLocked' => ['Market trade-locked', $locked],
            'auctionListed' => ['Auction listed', $listed],
            'auctionNotListed' => ['Auction not listed', $notListed],
        ]]);
    }
}
