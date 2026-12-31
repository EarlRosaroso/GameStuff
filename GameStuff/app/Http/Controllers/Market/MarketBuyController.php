<?php

namespace App\Http\Controllers\Market;

use App\Http\Controllers\Controller;
use App\Models\MarketItem;
use App\Models\MarketTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class MarketBuyController extends Controller
{
    /**
     * List a new item for sale and send to bot.
     */
    public function buy(Request $request, $id)
    {
        $user = auth()->user(); 

        // ✅ Check if user is trade banned
        if ($user->trade_disabled) {
            $message = 'You are trade banned until ' . ($user->trade_ban_ends_at 
                ? \Carbon\Carbon::parse($user->trade_ban_ends_at)->format('M d, Y H:i') 
                : 'an unknown time') . '.';
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $message
                ], 403);
            }
            return back()->with('error', $message);
        }

        // ✅ Optional per-user cooldown (3 seconds)
        $lastAttempt = Cache::get("user_{$user->id}_last_buy") ?? now()->subSeconds(10);
        if(now()->diffInSeconds($lastAttempt) < 3){
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please wait a few seconds before trying again.'
                ], 429);
            }
            return back()->with('error', 'Please wait a few seconds before trying again.');
        }
        Cache::put("user_{$user->id}_last_buy", now(), 5);

        // ✅ Check the item, reserve the coins and record the purchase as one unit
        try {
            [$error, $item, $transaction] = DB::transaction(function () use ($id, $user) {
                $item = MarketItem::where('id', $id)
                    ->where('bot_status', 'holding')
                    ->notTakenDown()
                    ->lockForUpdate()
                    ->first();

                if (!$item) {
                    return ['This item is currently unavailable for purchase.', null, null];
                }

                if ($item->user_id === $user->id) {
                    return ['You cannot buy your own item.', null, null];
                }

                if (!$user->steam_id) {
                    return ['You must link your Steam account before buying.', null, null];
                }

                if ($message = $item->tradeLockMessage('buy it')) {
                    return [$message, null, null];
                }

                $buyer = User::lockForUpdate()->findOrFail($user->id);
                $price = $item->price ?? 1;

                if (!$buyer->hasSufficientCoins($price)) {
                    return ['Not enough GSCoins to buy this item.', null, null];
                }

                $buyer->reserveCoins($price);

                $item->bot_status = 'trading';
                $item->save();

                $transaction = MarketTransaction::create([
                    'market_item_id'   => $item->id,
                    'buyer_id'         => $user->id,
                    'seller_id'        => $item->user_id,
                    'status'           => 'pending',
                    'price'            => $price,
                ]);

                return [null, $item, $transaction];
            });
        } catch (\Exception $e) {
            Log::error('❌ Transaction creation failed', [
                'item_id' => $id,
                'buyer_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'The purchase could not be started. Please try again later.'
                ], 500);
            }
            return back()->with('error', 'The purchase could not be started. Please try again later.');
        }

        if ($error) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $error], 400);
            }
            return back()->with('error', $error);
        }

        Log::info('✅ Transaction created', ['transaction_id' => $transaction->id, 'item_id' => $item->id]);

        $payload = [
            'steam_id'   => $user->steam_id,
            'asset_id'   => $item->steam_asset_id,
            'context_id' => $item->contextid,
            'appid'      => $item->appid,
            'type'       => 'buy',
            'db_id'      => $item->id,
        ];

        try {
            $tradeResponse = $this->requestOffer('http://localhost:3001', $payload);

            Log::info('✅ Buy request sent to bot', [
                'item_id' => $item->id,
                'buyer_id' => $user->id,
                'payload' => $payload,
                'response' => $tradeResponse,
            ]);

        } catch (\Exception $e) {
            $transaction->cancelPurchase();

            Log::error('❌ Failed to contact bot for delivery', [
                'item_id' => $item->id,
                'buyer_id' => $user->id,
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
                'message' => 'Purchase initiated! Trade offer will arrive soon.',
                'trade'   => $tradeResponse,
                'item'    => [
                    'id' => $item->id,
                    'bot_status' => $item->bot_status
                ]
            ]);
        }

        return back()->with('success', 'Purchase initiated! Trade offer will arrive soon.')
                    ->with('trade', $tradeResponse);
    }

    /**
     * Get trade status for polling
     */
    public function tradeStatus($id)
    {
        $item = MarketItem::find($id);
        
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'Item not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'status' => $item->bot_status,
            'item' => [
                'id' => $item->id,
                'name' => $item->name,
                'bot_status' => $item->bot_status
            ]
        ]);
    }
}