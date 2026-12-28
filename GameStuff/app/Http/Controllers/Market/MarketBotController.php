<?php

namespace App\Http\Controllers\Market;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\MarketItem;
use App\Models\MarketTransaction;
use App\Models\Notification;
use Carbon\Carbon;

class MarketBotController extends Controller
{
    public function updateStatus(Request $request)
    {
        try {
            // Base validation
            $data = $request->validate([
                'id' => 'required|integer',
                'status_override' => 'nullable|string|in:holding,cancelled,delivered,pending,returned',
                'type' => 'required|string|in:deposit,buy,return',
                'trade_locked_until' => 'nullable|integer',
            ]);

            $data['status_override'] = $data['status_override'] ?? null;

            if ($data['type'] === 'deposit') {
                $request->validate([
                    'steam_asset_id' => 'required|string',
                    'context_id' => 'required|string',
                    'appid' => 'required|integer',
                    'classid' => 'nullable|string',
                    'instanceid' => 'nullable|string',
                ]);
            }

            $item = MarketItem::find($data['id']);
            if (!$item) {
                return response()->json([
                    'success' => false,
                    'message' => 'Item not found by ID'
                ], 404);
            }

            // ── Deposit branch
            if ($data['type'] === 'deposit') {

                // ── Normalize incoming IDs ──
                // Use bot-confirmed IDs if present; fallback to incoming frontend IDs
                $steamAssetId = $data['steam_asset_id'] ?? $data['asset_id'] ?? $item->steam_asset_id;
                $classid      = $data['classid'] ?? $item->classid;
                $instanceid   = $data['instanceid'] ?? $item->instanceid;
                $appid        = $data['appid'] ?? $item->appid;

                // Determine trade lock time
                $parsedLockTime = $request->filled('trade_locked_until')
                    ? Carbon::createFromTimestamp($request->trade_locked_until)->setTimezone('UTC')
                    : Carbon::now('UTC')->addDays(7);

                // Set bot status
                $item->bot_status = $data['status_override'] ?? 'holding';

                // 🚨 Tamper econ IDs if cancelled
                if ($data['status_override'] === 'cancelled') {
                    $item->steam_asset_id = $item->steam_asset_id . '_c';
                    $item->classid        = $item->classid ? $item->classid . '_c' : null;
                    $item->instanceid     = $item->instanceid ? $item->instanceid . '_c' : null;

                    // Keep trade lock NULL if cancelled
                    $item->trade_locked_until = null;
                } else {
                    // ✅ Normal deposit: update to actual new IDs matched by bot
                    // Assign directly to model fields so DB updates correctly
                    $item->steam_asset_id = $request->input('steam_asset_id') ?? $request->input('asset_id') ?? $item->steam_asset_id;
                    $item->classid        = $request->input('classid') ?? $item->classid;
                    $item->instanceid     = $request->input('instanceid') ?? $item->instanceid;
                    $item->appid          = $request->input('appid') ?? $item->appid;

                    // Set trade lock normally
                    $item->trade_locked_until = $parsedLockTime;
                }

                $item->save();

            // ── Buy branch
            } elseif ($data['type'] === 'buy') {
                $transaction = MarketTransaction::with(['item', 'buyer', 'seller'])
                    ->where('market_item_id', $item->id)
                    ->where('status', 'pending')
                    ->first();

                if ($transaction) {
                    $buyer = $transaction->buyer;
                    $seller = $transaction->seller;
                    $price = $transaction->price ?? 0;
                    $itemName = $transaction->item->name ?? 'Unknown Item';
                    $buyerId = $buyer->id ?? null;
                    $buyerUsername = $buyer->username ?? 'Unknown Buyer';

                    if (!$buyerId) {
                        Log::warning('⚠️ Transaction skipped: Buyer missing', ['transaction_id' => $transaction->id]);
                        $transaction->status = 'cancelled';
                        $transaction->save();

                        $item->bot_status = 'holding';
                        $item->is_sold = false;

                    } elseif ($data['status_override'] === 'cancelled') {
                        // Buyer declined the offer
                        $transaction->status = 'failed';
                        $item->bot_status = 'holding';
                        $item->is_sold = false;
                        $transaction->save(); 

                    } else {
                        // --- keep notification outside, so it survives rollback ---
                        $notification = null;

                        \DB::transaction(function () use ($buyer, $seller, $price, $transaction, &$notification) {
                            if ($transaction->status === 'pending') {
                                $transaction->status = 'completed';
                                $transaction->save();

                                $buyer->decrement('gs_coins', $price);
                                $seller->increment('gs_coins', $price);

                                $itemName = $transaction->item->name ?? 'Unknown Item';
                                $buyerUsername = $buyer->username ?? 'Unknown Buyer';

                                \Log::info('Creating purchase notification', [
                                    'transaction_id' => $transaction->id,
                                    'buyer_id' => $buyer->id,
                                    'buyer_username' => $buyerUsername,
                                    'item_name' => $itemName,
                                    'price' => $price,
                                ]);

                                $notification = \App\Models\Notification::create([
                                    'user_id' => $seller->id,
                                    'type' => 'purchase',
                                    'data' => [
                                        'buyer_id' => $buyer->id,
                                        'buyer_username' => $buyerUsername,
                                        'item_name' => $itemName,
                                        'price' => $price,
                                        'message' => "Your item \"{$itemName}\" has been purchased by {$buyerUsername} for {$price} GSCoins.",
                                    ],
                                    'is_read' => false,
                                ]);
                            }
                        });

                        // --- REAL-TIME EMIT after DB commit (safe) ---
                        if ($notification) {
                            try {
                                $response = Http::post('http://localhost:3000/emit-purchase', [
                                    'userId' => $seller->id,
                                    'payload' => $notification->data,
                                ]);

                                \Log::info("📡 Emit request sent", [
                                    'seller_id' => $seller->id,
                                    'status' => $response->status(),
                                    'body' => $response->body(),
                                ]);
                            } catch (\Exception $e) {
                                \Log::error('❌ Failed to send real-time purchase notification', [
                                    'error' => $e->getMessage(),
                                ]);
                            }
                        }

                        $transaction->save();
                        $item->bot_status = $data['status_override'] ?? 'delivered';
                        $item->is_sold = true;
                    }
                }

            // ── Return branch
            } elseif ($data['type'] === 'return') {
                if (in_array($data['status_override'], ['cancelled', 'holding'])) {
                    // user declined the return offer
                    $item->bot_status = 'holding';
                } else {
                    // return offer accepted
                    $item->bot_status = 'returned';
                }
            }

            $item->save();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $item->id,
                    'steam_asset_id' => $item->steam_asset_id,
                    'context_id' => $item->contextid,
                    'appid' => $item->appid,
                    'trade_locked_until' => $item->trade_locked_until
                        ? Carbon::parse($item->trade_locked_until)->timestamp
                        : null,
                    'bot_status' => $item->bot_status,
                    'is_sold' => $item->is_sold,
                    'type' => $data['type'],
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('❌ SteamBotController updateStatus error:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unexpected server error',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ── Existing helper methods (no change) ──

    public function getItemByAssetId($assetid)
    {
        $item = \App\Models\MarketItem::where('steam_asset_id', $assetid)->first();

        if (!$item) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        return response()->json($item);
    }

    public function getItemByClassInstance($classid, $instanceid)
    {
        $item = \App\Models\MarketItem::where('classid', $classid)
            ->where('instanceid', $instanceid)
            ->first();

        if (!$item) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        return response()->json($item);
    }

    public function tradeStatusByDbId($id)
    {
        try {
            $item = MarketItem::find($id);

            if (!$item) {
                return response()->json(['status' => 'not_found'], 404);
            }

            $statusMap = [
                'holding'   => 'accepted',
                'trading'   => 'pending',
                'pending'   => 'pending',
                'cancelled' => 'declined',
                'returned'  => 'returned',
                'delivered' => 'delivered',
            ];

            $status = $statusMap[$item->bot_status] ?? 'pending';

            return response()->json(['status' => $status]);

        } catch (\Exception $e) {
            \Log::error('Trade status DB poll error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}