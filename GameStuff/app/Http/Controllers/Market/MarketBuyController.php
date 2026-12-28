<?php

namespace App\Http\Controllers\Market;

use App\Http\Controllers\Controller;
use App\Models\MarketItem;
use App\Models\MarketTransaction;
use App\Events\SomeoneTradingItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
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

        // ✅ Atomic check on item status to prevent double purchases
        $item = MarketItem::where('id', $id)
            ->where('bot_status', 'holding')
            ->lockForUpdate()
            ->first();

        if (!$item) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This item is currently unavailable for purchase.'
                ], 400);
            }
            return back()->with('error', 'This item is currently unavailable for purchase.');
        }

        // ✅ Check if user is buying their own item
        if ($item->user_id === $user->id) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'You cannot buy your own item.'], 400);
            }
            return back()->with('error', 'You cannot buy your own item.');
        }

        // ✅ Check if user has a Steam ID linked
        if (!$user->steam_id) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must link your Steam account before buying.'
                ], 400);
            }
            return back()->with('error', 'You must link your Steam account before buying.');
        }

        // ✅ Check buyer's gs_coins first
        if ($user->gs_coins < ($item->price ?? 1)) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Not enough GS coins to buy this item.'
                ], 400);
            }
            return back()->with('error', 'Not enough GS coins to buy this item.');
        }

        // ✅ Now mark the item as trading
        $item->bot_status = 'trading';
        $item->save();

        // === DEBUG WRAPPER FOR TRANSACTION CREATION ===
        try {
            $transaction = MarketTransaction::create([
                'market_item_id'   => $item->id,
                'buyer_id'         => $user->id,
                'seller_id'        => $item->user_id,
                'status'           => 'pending',
                'price'            => $item->price ?? 1,
                'transaction_type' => 'purchase',
            ]);
            Log::info('✅ Transaction created', ['transaction_id' => $transaction->id, 'item_id' => $item->id]);
        } catch (\Exception $e) {
            Log::error('❌ Transaction creation failed', [
                'item_id' => $item->id,
                'buyer_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Transaction creation failed: ' . $e->getMessage()
                ], 500);
            }
            return back()->with('error', 'Transaction creation failed: ' . $e->getMessage());
        }

        $payload = [
            'steam_id'   => $user->steam_id,
            'asset_id'   => $item->steam_asset_id,
            'context_id' => $item->contextid,
            'appid'      => $item->appid,
            'type'       => 'buy',
            'db_id'      => $item->id,
        ];

        try {
            $response = Http::post('http://localhost:3001/send-offer', $payload);
            $tradeResponse = $response->json();

            Log::info('✅ Buy request sent to bot', [
                'item_id' => $item->id,
                'buyer_id' => $user->id,
                'payload' => $payload,
                'response' => $tradeResponse,
            ]);

            // ✅ NOTIFY OTHER VIEWERS ABOUT THE TRADE (with error handling)
            $this->safeNotifyOtherViewers($item, $user, $request->input('view_session_id'));

        } catch (\Exception $e) {
            $item->bot_status = 'holding';
            $item->save();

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
     * Safe method to notify other viewers without causing Redis errors
     */
    private function safeNotifyOtherViewers(MarketItem $item, $initiatorUser, $viewSessionId = null)
    {
        try {
            // Check if the ItemViewController class exists and is accessible
            if (!class_exists('App\Http\Controllers\ItemViewController')) {
                Log::info('ItemViewController not found, skipping view notification');
                return 0;
            }

            // Check if Redis is available by testing a simple cache operation
            try {
                Cache::put('connection_test', 'test', 1);
                $testValue = Cache::get('connection_test');
                if ($testValue !== 'test') {
                    throw new \Exception('Cache test failed');
                }
            } catch (\Exception $e) {
                Log::warning('Cache/Redis not available for view tracking: ' . $e->getMessage());
                return 0;
            }

            // Get current viewer count using the ItemViewController
            $itemViewController = app('App\Http\Controllers\ItemViewController');
            
            if (!method_exists($itemViewController, 'getViewerCount')) {
                Log::warning('ItemViewController::getViewerCount method not found');
                return 0;
            }

            $viewerCount = $itemViewController->getViewerCount($item->id);

            Log::info('Viewer count for item', [
                'item_id' => $item->id,
                'viewer_count' => $viewerCount,
                'initiator_user_id' => $initiatorUser->id
            ]);

            // Only notify if there are 2 or more viewers (including the initiator)
            if ($viewerCount >= 2) {
                // Broadcast that someone started trading this item to all other viewers
                broadcast(new SomeoneTradingItem(
                    $item->id,
                    $initiatorUser->id,
                    $initiatorUser->name
                ));

                Log::info('✅ Trade notification sent to other viewers', [
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'initiator_user_id' => $initiatorUser->id,
                    'initiator_user_name' => $initiatorUser->name,
                    'viewer_count' => $viewerCount,
                    'view_session_id' => $viewSessionId
                ]);
            } else {
                Log::info('ℹ️ No other viewers to notify', [
                    'item_id' => $item->id,
                    'viewer_count' => $viewerCount
                ]);
            }

            return $viewerCount;

        } catch (\Exception $e) {
            Log::error('❌ Failed to notify other viewers: ' . $e->getMessage(), [
                'item_id' => $item->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Don't let view tracking errors break the purchase flow
            return 0;
        }
    }

    /**
     * Fallback method that completely disables view tracking if needed
     */
    private function disableViewTracking(MarketItem $item, $initiatorUser, $viewSessionId = null)
    {
        Log::info('View tracking disabled - purchase completed for item', [
            'item_id' => $item->id,
            'item_name' => $item->name,
            'initiator_user_id' => $initiatorUser->id,
            'initiator_user_name' => $initiatorUser->name
        ]);
        
        return 0; // Disable view tracking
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