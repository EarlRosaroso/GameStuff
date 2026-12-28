<?php

namespace App\Http\Controllers\Market;

use App\Http\Controllers\Controller;
use App\Models\MarketItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MarketItemController extends Controller
{
    /**
     * Store a newly listed item in DB and trigger bot action
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        // Block if user is trade_disabled
        if ($user->trade_disabled) {
            return response()->json([
                'success' => false,
                'message' => 'You are trade banned and cannot list items.',
            ], 403);
        }

        $item = MarketItem::create([
            'user_id'        => $user->id,
            'steam_asset_id' => $request->steam_asset_id,
            'classid'        => $request->classid,
            'instanceid'     => $request->instanceid,
            'name'           => $request->name,
            'icon_url'       => $request->icon_url,
            'appid'          => $request->appid,
            'contextid'      => $request->contextid,
            'bot_status'     => $request->bot_status ?? 'pending',
            'trade_locked_until' => $request->trade_locked_until ?? null,
            'price'          => $request->price ?? null,
            'rarity'         => $request->rarity ?? null,
            'tags'           => $request->tags ?? null,
            'lore'           => $request->lore ?? null,
            'is_sold'        => $request->is_sold ?? 0,
            'type'           => 'market',
        ]);

        // fire bot action (send trade offer)
        $tradeResponse = $this->sendTradeOffer($item, $request->steam_id);

        return response()->json([
            'success' => true,
            'message' => 'Item listed successfully',
            'item'    => $item,
            'trade'   => $tradeResponse,
        ]);
    }

    /**
     * Get all items with pending bot_status
     */
    public function pendingItems()
    {
        $items = MarketItem::where('bot_status', 'pending')->get();

        return response()->json($items);
    }

    /**
     * Send trade offer to Node.js bot
     */
    protected function sendTradeOffer(MarketItem $item, string $steamId)
    {
        try {
            $response = Http::post('http://localhost:3001/send-offer', [
                'steam_id'   => $steamId,
                'asset_id'   => $item->steam_asset_id,
                'context_id' => $item->contextid,
                'appid'      => $item->appid,
                'type'       => 'deposit',   // deposit vs sell
                'db_id'      => $item->id     // 🟢 this is the anchor for bot DB updates
            ]);

            return $response->json();
        } catch (\Exception $e) {
            Log::error('❌ Failed to contact bot for trade offer', [
                'item_id' => $item->id,
                'error'   => $e->getMessage(),
            ]);
            return ['success' => false, 'error' => 'Bot unreachable'];
        }
    }
}
