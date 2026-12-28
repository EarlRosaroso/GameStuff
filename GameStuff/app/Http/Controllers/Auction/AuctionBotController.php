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
                // Eager-load the correct relationship name 'auctionItem' instead of 'item'
                $transaction = \App\Models\AuctionTransaction::with(['auctionItem', 'buyer', 'seller'])
                    ->where('auction_item_id', $item->id)
                    ->where('status', 'pending')
                    ->first();

                if ($transaction) {
                    $buyer = $transaction->buyer;
                    $seller = $transaction->seller;
                    $price = $transaction->price ?? 0;

                    if (!$buyer) {
                        Log::warning('AuctionTransaction skipped: Buyer missing', ['transaction_id' => $transaction->id]);
                        $transaction->status = 'cancelled';
                        $transaction->save();

                        $item->bot_status = 'holding';
                        $item->listing_status = true;
                        $item->is_sold = false;
                    } elseif ($data['status_override'] === 'cancelled') {
                        $transaction->status = 'cancelled';
                        $item->bot_status = 'holding';
                        $item->listing_status = false;
                        $item->is_sold = false;
                    } else {
                        $notification = null;

                        \DB::transaction(function () use ($buyer, $seller, $price, $transaction, &$notification) {
                            if ($transaction->status === 'pending') {
                                $transaction->status = 'completed';
                                $transaction->save();

                                // 🔑 Deduct locked GS coins first, then add to seller
                                if ($buyer->locked_gscoins >= $price) {
                                    $buyer->locked_gscoins -= $price; // unlock & spend
                                } else {
                                    // Fallback: if locked_gscoins somehow desynced, take from balance
                                    $buyer->gs_coins -= $price;
                                }
                                $buyer->save();

                                $seller->increment('gs_coins', $price);

                                // (Optional) create notification
                                $itemName = $transaction->auctionItem->name ?? 'Unknown Item';
                                $buyerUsername = $buyer->username ?? 'Unknown Buyer';

                                $notification = Notification::create([
                                    'user_id' => $seller->id,
                                    'type' => 'auction_purchase',
                                    'data' => [
                                        'buyer_id' => $buyer->id,
                                        'buyer_username' => $buyerUsername,
                                        'item_name' => $itemName,
                                        'price' => $price,
                                        'message' => "Your auction item \"{$itemName}\" was purchased by {$buyerUsername} for {$price} GSCoins.",
                                    ],
                                    'is_read' => false,
                                ]);
                            }
                        });

                        $transaction->save();
                        $item->bot_status = $data['status_override'] ?? 'delivered';
                        $item->listing_status = false;
                        $item->is_sold = true;
                    }
                }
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
