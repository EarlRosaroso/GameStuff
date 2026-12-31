<?php

namespace App\Http\Controllers\Auction;

use App\Http\Controllers\Controller;
use App\Models\AuctionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuctionReturnController extends Controller
{
    /**
     * Request to return an unsold auction item from the bot.
     */
    public function returnAuctionItem(Request $request, $id)
    {
        $user = auth()->user();

        // ✅ Find the auction item (must belong to this user, not sold, currently held by bot)
        $item = AuctionItem::where('id', $id)
            ->where('user_id', $user->id)
            ->where('bot_status', 'holding')
            ->where('is_sold', 0)
            ->first();

        if (!$item) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Auction item not found or not eligible for return.'
                ], 404);
            }
            return back()->with('error', 'Auction item not found or not eligible for return.');
        }

        // ✅ Check Steam account linked
        if (!$user->steam_id) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must link your Steam account before returning auction items.'
                ], 400);
            }
            return back()->with('error', 'You must link your Steam account before returning auction items.');
        }

        // ✅ Steam refuses to trade the item while it is trade-locked
        if ($message = $item->tradeLockMessage('take it back')) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 400);
            }
            return back()->with('error', $message);
        }

        // ✅ Lock the item, unless a bidder's coins are reserved for it (checked in the update so a bid cannot slip in)
        $locked = AuctionItem::where('id', $item->id)
            ->where('bot_status', 'holding')
            ->whereNull('highest_bidder_id')
            ->update(['bot_status' => 'trading']);

        if (!$locked) {
            $message = 'This item already has a bidder and cannot be returned.';
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 400);
            }
            return back()->with('error', $message);
        }
        $item->refresh();

        // ✅ Prepare bot payload
        $payload = [
            'steam_id'   => $user->steam_id,
            'asset_id'   => $item->steam_asset_id,
            'context_id' => $item->contextid,
            'appid'      => $item->appid,
            'type'       => 'return',
            'db_id'      => $item->id,
        ];

        try {
            $tradeResponse = $this->requestOffer('http://localhost:3002', $payload);

            Log::info('✅ Auction return request sent to bot', [
                'item_id' => $item->id,
                'user_id' => $user->id,
                'payload' => $payload,
                'response' => $tradeResponse,
            ]);
        } catch (\Exception $e) {
            // rollback
            $item->bot_status = 'holding';
            $item->save();

            Log::error('❌ Failed to contact bot for auction return', [
                'item_id' => $item->id,
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bot is unreachable, try again later.'
                ], 500);
            }

            return back()->with('error', 'Bot is unreachable, try again later.');
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Auction return initiated! Please accept the trade offer on Steam.',
                'trade'   => $tradeResponse
            ]);
        }

        return back()->with('success', 'Auction return initiated! Please accept the trade offer on Steam.')
                     ->with('trade', $tradeResponse);
    }
}
