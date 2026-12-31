<?php

namespace App\Http\Controllers\Market;

use App\Http\Controllers\Controller;
use App\Models\MarketItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MarketReturnController extends Controller
{
    /**
     * Request to return an unsold item from the bot.
     */
    public function returnItem(Request $request, $id)
    {
        $user = auth()->user();

        // ✅ Find the item (must belong to this user, not sold, currently held by bot)
        $item = MarketItem::where('id', $id)
            ->where('user_id', $user->id)
            ->where('bot_status', 'holding')
            ->where('is_sold', 0) // ✅ tinyint comparison
            ->first();

        if (!$item) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Item not found or not eligible for return.'
                ], 404);
            }
            return back()->with('error', 'Item not found or not eligible for return.');
        }

        // ✅ Check Steam account linked
        if (!$user->steam_id) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must link your Steam account before returning items.'
                ], 400);
            }
            return back()->with('error', 'You must link your Steam account before returning items.');
        }

        // ✅ Steam refuses to trade the item while it is trade-locked
        if ($message = $item->tradeLockMessage('take it back')) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 400);
            }
            return back()->with('error', $message);
        }

        // ✅ Mark the item as trading, unless it was bought since it was read
        $locked = MarketItem::where('id', $item->id)
            ->where('bot_status', 'holding')
            ->where('is_sold', 0)
            ->update(['bot_status' => 'trading']);

        if (!$locked) {
            $message = 'Item not found or not eligible for return.';
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 404);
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
            // Adjust port to match your bot (3000 or 3001)
            $tradeResponse = $this->requestOffer('http://localhost:3001', $payload);

            Log::info('✅ Return request sent to bot', [
                'item_id' => $item->id,
                'user_id' => $user->id,
                'payload' => $payload,
                'response' => $tradeResponse,
            ]);
        } catch (\Exception $e) {
            // rollback
            $item->bot_status = 'holding';
            $item->save();

            Log::error('❌ Failed to contact bot for return', [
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
                'message' => 'Return initiated! Please accept the trade offer on Steam.',
                'trade'   => $tradeResponse
            ]);
        }

        return back()->with('success', 'Return initiated! Please accept the trade offer on Steam.')
                     ->with('trade', $tradeResponse);
    }
}
