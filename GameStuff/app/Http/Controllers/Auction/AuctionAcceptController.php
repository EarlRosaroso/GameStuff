<?php

namespace App\Http\Controllers\Auction;

use App\Http\Controllers\Controller;
use App\Models\AuctionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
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

        // ✅ Mark item as trading
        $item->bot_status = 'trading';
        $item->save();

        $payload = [
            'steam_id'   => $user->steam_id,
            'asset_id'   => $item->steam_asset_id,
            'context_id' => $item->contextid,
            'appid'      => $item->appid,
            'type'       => 'buy',
            'db_id'      => $item->id,
        ];

        try {
            $response = Http::post('http://localhost:3002/send-offer', $payload);
            $tradeResponse = $response->json();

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