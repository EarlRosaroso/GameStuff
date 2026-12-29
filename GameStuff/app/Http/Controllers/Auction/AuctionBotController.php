<?php

namespace App\Http\Controllers\Auction;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\AuctionItem;
use App\Models\AuctionTransaction;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;

class AuctionBotController extends Controller
{
    public function updateStatusAuction(Request $request)
    {
        try {
            $data = $request->validate([
                'id' => 'required|integer',
                'status_override' => 'nullable|string|in:holding,cancelled,delivered,pending,returned',
                'type' => 'required|string|in:deposit,buy,return',
                'trade_locked_until' => 'nullable|integer',
                'steam_asset_id' => 'nullable|string',
                'context_id' => 'nullable|string',
                'appid' => 'nullable|integer',
                'classid' => 'nullable|string',
                'instanceid' => 'nullable|string',
            ]);

            $data['status_override'] = $data['status_override'] ?? null;

            $item = AuctionItem::find($data['id']);
            if (!$item) {
                return response()->json(['success' => false, 'message' => 'Item not found'], 404);
            }

            // ── Deposit branch
            if ($data['type'] === 'deposit') {

                // ── Normalize incoming IDs ──
                // Use bot-confirmed IDs if present; fallback to incoming frontend IDs
                $steamAssetId = $data['steam_asset_id'] ?? $data['asset_id'] ?? $item->steam_asset_id;
                $classid      = $data['classid'] ?? $item->classid;
                $instanceid   = $data['instanceid'] ?? $item->instanceid;
                $appid        = $data['appid'] ?? $item->appid;

                // Determine trade lock time (in the app timezone, because the column stores no timezone)
                $parsedLockTime = $request->filled('trade_locked_until')
                    ? Carbon::createFromTimestamp($request->trade_locked_until, config('app.timezone'))
                    : Carbon::now()->addDays(7);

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
                DB::transaction(function () use ($data, &$item) {
                    $item = AuctionItem::lockForUpdate()->findOrFail($data['id']);

                    // Look the id up first, then lock by primary key so unrelated rows stay free
                    $transactionId = AuctionTransaction::where('auction_item_id', $item->id)
                        ->where('status', 'pending')
                        ->value('id');
                    $transaction = AuctionTransaction::lockForUpdate()->find($transactionId);

                    // Already settled: the bot reported twice
                    if (!$transaction || $transaction->status !== 'pending') {
                        return;
                    }

                    $users = User::lockInOrder([$transaction->buyer_id, $transaction->seller_id]);
                    $buyer = $users->get($transaction->buyer_id);
                    $seller = $users->get($transaction->seller_id);
                    $price = $transaction->price;

                    if (!$buyer) {
                        Log::warning('AuctionTransaction skipped: Buyer missing', ['transaction_id' => $transaction->id]);
                        $transaction->update(['status' => 'failed']);

                        $item->bot_status = 'holding';
                        $item->listing_status = true;
                        $item->is_sold = false;
                    } elseif ($data['status_override'] === 'cancelled') {
                        // Offer declined or expired: the winner keeps the reservation and the
                        // transaction stays pending, so they can claim again
                        $item->bot_status = 'holding';
                        $item->listing_status = false;
                        $item->is_sold = false;
                    } else {
                        $buyer->payReservedCoins($seller, $price);
                        $transaction->update(['status' => 'completed']);

                        Notification::create([
                            'user_id' => $seller->id,
                            'type' => 'auction_purchase',
                            'data' => [
                                'buyer_id' => $buyer->id,
                                'buyer_username' => $buyer->username,
                                'item_name' => $item->name,
                                'item_id' => $item->id,
                                'price' => $price,
                                'message' => "Your auction item \"{$item->name}\" was purchased by {$buyer->username} for {$price} GSCoins.",
                            ],
                            'is_read' => false,
                        ]);

                        $item->bot_status = $data['status_override'] ?? 'delivered';
                        $item->listing_status = false;
                        $item->is_sold = true;
                    }

                    $item->save();
                }, 3);
            }

            // ── Return branch
            elseif ($data['type'] === 'return') {
                if (in_array($data['status_override'], ['cancelled', 'holding'])) {
                    $item->bot_status = 'holding';
                } else {
                    $item->bot_status = 'returned';
                    $item->listing_status = false;
                }
            }

            $item->save();

            return response()->json(['success' => true, 'data' => $item]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('AuctionBotController error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'message' => 'Unexpected server error', 'error' => $e->getMessage()], 500);
        }
    }

    // ── Minimal helpers
    public function getAuctionItemByAssetId($assetid)
    {
        $item = AuctionItem::where('steam_asset_id', $assetid)->first();
        if (!$item) return response()->json(['error' => 'Item not found'], 404);
        return response()->json($item);
    }

    public function getAuctionItemByClassInstance($classid, $instanceid)
    {
        $item = AuctionItem::where('classid', $classid)->where('instanceid', $instanceid)->first();
        if (!$item) return response()->json(['error' => 'Item not found'], 404);
        return response()->json($item);
    }

    public function auctionTradeStatusByDbId($id) {
        $item = AuctionItem::find($id);
        if (!$item) return response()->json(['status' => 'not_found'], 404);

        $statusMap = [
            'holding' => 'accepted',
            'trading' => 'pending',
            'pending' => 'pending',
            'cancelled' => 'declined',
            'returned' => 'returned',
            'delivered' => 'delivered',
        ];

        return response()->json(['status' => $statusMap[$item->bot_status] ?? 'pending']);
    }
}
