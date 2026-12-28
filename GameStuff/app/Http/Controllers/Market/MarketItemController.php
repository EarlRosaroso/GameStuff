<?php

namespace App\Http\Controllers\Market;

use App\Http\Controllers\Controller;
use App\Models\MarketItem;
use Illuminate\Http\Request;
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

        if (!$user->steam_id) {
            return response()->json([
                'success' => false,
                'message' => 'You must link your Steam account before listing items.',
            ], 403);
        }

        $validated = $request->validate([
            'steam_asset_id' => 'required|string|max:255',
            'classid'        => 'required|string|max:255',
            'instanceid'     => 'required|string|max:255',
            'name'           => 'required|string|max:255',
            'icon_url'       => 'required|string|max:1000',
            'appid'          => 'required|integer|in:730,570',
            'contextid'      => 'required|string|max:255',
            'price'          => 'required|integer|min:1',
            'rarity'         => 'nullable|string|max:255',
            'tags'           => 'nullable|string|max:10000',
            'lore'           => 'nullable|string|max:10000',
        ]);

        // Only the bot reports the deposit, so the item starts as pending whatever the browser sends
        $item = MarketItem::create($validated + [
            'user_id'            => $user->id,
            'bot_status'         => 'pending',
            'trade_locked_until' => null,
            'is_sold'            => 0,
            'type'               => 'market',
        ]);

        // fire bot action (send trade offer)
        $tradeResponse = $this->sendTradeOffer($item, $user->steam_id);

        return response()->json([
            'success' => true,
            'message' => 'Item listed successfully',
            'item'    => $item,
            'trade'   => $tradeResponse,
        ]);
    }

    /**
     * Send trade offer to Node.js bot
     */
    protected function sendTradeOffer(MarketItem $item, string $steamId)
    {
        try {
            return $this->requestOffer('http://localhost:3001', [
                'steam_id'   => $steamId,
                'asset_id'   => $item->steam_asset_id,
                'context_id' => $item->contextid,
                'appid'      => $item->appid,
                'type'       => 'deposit',   // deposit vs sell
                'db_id'      => $item->id     // 🟢 this is the anchor for bot DB updates
            ]);
        } catch (\Exception $e) {
            Log::error('❌ Failed to contact bot for trade offer', [
                'item_id' => $item->id,
                'error'   => $e->getMessage(),
            ]);
            return ['success' => false, 'error' => 'Bot unreachable'];
        }
    }
}
