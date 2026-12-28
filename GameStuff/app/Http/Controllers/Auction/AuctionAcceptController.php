<?php

namespace App\Http\Controllers\Auction;

use App\Http\Controllers\Controller;
use App\Models\AuctionItem;
use App\Models\AuctionTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AuctionAcceptController extends Controller
{
    /**
     * Accept the auction win and trigger bot trade offer.
     */
    public function accept(Request $request, $id)
    {
        $user = auth()->user();

        $item = AuctionItem::where('id', $id)
            ->where('bot_status', 'holding')
            ->firstOrFail();

        // ✅ Ensure only the auction winner can accept
        if ($item->highest_bidder_id !== $user->id) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not the winner of this auction.'
                ], 403);
            }
            return back()->with('error', 'You are not the winner of this auction.');
        }

        // ✅ Check user has Steam linked
        if (!$user->steam_id) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must link your Steam account before claiming.'
                ], 400);
            }
            return back()->with('error', 'You must link your Steam account before claiming.');
        }

        // ✅ Mark item as trading, once, and only if this user has a purchase to settle on delivery
        $claimed = DB::transaction(function () use ($item, $user) {
            $locked = AuctionItem::lockForUpdate()->find($item->id);

            $hasPurchase = AuctionTransaction::where('auction_item_id', $item->id)
                ->where('buyer_id', $user->id)
                ->where('status', 'pending')
                ->exists();

            return $locked?->bot_status === 'holding' && $hasPurchase
                && $locked->update(['bot_status' => 'trading']);
        });

        if (!$claimed) {
            $message = 'This auction cannot be claimed right now. It may still be running or already being claimed.';
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 400);
            }
            return back()->with('error', $message);
        }
        $item->refresh();

        $payload = [
            'steam_id'   => $user->steam_id,
            'asset_id'   => $item->steam_asset_id,
            'context_id' => $item->contextid,
            'appid'      => $item->appid,
            'type'       => 'buy',
            'db_id'      => $item->id,
        ];

        try {
            $tradeResponse = $this->requestOffer('http://localhost:3002', $payload);

            Log::info('✅ Auction accept sent to bot', [
                'item_id' => $item->id,
                'winner_id' => $user->id,
                'payload' => $payload,
                'response' => $tradeResponse,
            ]);
        } catch (\Exception $e) {
            $item->bot_status = 'holding';
            $item->save();

            Log::error('❌ Failed to contact bot for auction accept', [
                'item_id' => $item->id,
                'winner_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Bot is unreachable, try again later.'], 500);
            }

            return back()->with('error', 'Bot is unreachable, try again later.');
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Auction item claim initiated! Trade offer will arrive soon.',
                'trade'   => $tradeResponse
            ]);
        }

        return back()->with('success', 'Auction item claim initiated! Trade offer will arrive soon.')
                     ->with('trade', $tradeResponse);
    }
}