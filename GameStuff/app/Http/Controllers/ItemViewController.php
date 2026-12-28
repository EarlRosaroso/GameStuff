<?php

namespace App\Http\Controllers;

use App\Events\ItemViewUpdated;
use App\Events\SomeoneTradingItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;

class ItemViewController extends Controller
{
    /**
     * Join an item view session
     */
    public function join(Request $request)
    {
        $request->validate([
            'item_id' => 'required|string',
            'view_session_id' => 'required|string',
            'user_id' => 'required|string'
        ]);

        $itemId = $request->item_id;
        $viewSessionId = $request->view_session_id;
        $userId = $request->user_id;

        // Get user info
        $userName = Auth::check() ? Auth::user()->name : 'Guest';

        // Store view session in Cache with 5 minute expiration
        $key = "item_view:{$itemId}:{$viewSessionId}";
        Cache::put($key, [
            'user_id' => $userId,
            'user_name' => $userName,
            'joined_at' => now()->toISOString(),
            'last_activity' => now()->toISOString()
        ], 300); // 5 minutes

        // Also store in a set for this item to easily get all viewers
        $itemViewersKey = "item_viewers:{$itemId}";
        $viewers = Cache::get($itemViewersKey, []);
        $viewers[$viewSessionId] = true;
        Cache::put($itemViewersKey, $viewers, 300);

        // Get current viewer count
        $viewerCount = $this->getViewerCount($itemId);

        // Broadcast updated viewer count to all viewers
        broadcast(new ItemViewUpdated($itemId, $viewerCount));

        return response()->json([
            'success' => true,
            'viewer_count' => $viewerCount,
            'message' => 'Joined item view session'
        ]);
    }

    /**
     * Leave an item view session
     */
    public function leave(Request $request)
    {
        $request->validate([
            'item_id' => 'required|string',
            'view_session_id' => 'required|string',
            'user_id' => 'required|string'
        ]);

        $itemId = $request->item_id;
        $viewSessionId = $request->view_session_id;

        // Remove view session from Cache
        $key = "item_view:{$itemId}:{$viewSessionId}";
        Cache::forget($key);

        // Remove from item viewers set
        $itemViewersKey = "item_viewers:{$itemId}";
        $viewers = Cache::get($itemViewersKey, []);
        unset($viewers[$viewSessionId]);
        Cache::put($itemViewersKey, $viewers, 300);

        // Get updated viewer count
        $viewerCount = $this->getViewerCount($itemId);

        // Broadcast updated viewer count to remaining viewers
        broadcast(new ItemViewUpdated($itemId, $viewerCount));

        return response()->json([
            'success' => true,
            'viewer_count' => $viewerCount,
            'message' => 'Left item view session'
        ]);
    }

    /**
     * Notify other viewers that someone started trading
     */
    public function notifyTradingStarted(Request $request)
    {
        $request->validate([
            'item_id' => 'required|string',
            'initiator_user_id' => 'required|string',
            'initiator_user_name' => 'required|string'
        ]);

        $itemId = $request->item_id;
        $initiatorUserId = $request->initiator_user_id;
        $initiatorUserName = $request->initiator_user_name;

        // Get current viewer count
        $viewerCount = $this->getViewerCount($itemId);

        // Only notify if there are 2 or more viewers (including the initiator)
        if ($viewerCount >= 2) {
            // Broadcast that someone started trading this item to all other viewers
            broadcast(new SomeoneTradingItem($itemId, $initiatorUserId, $initiatorUserName));
        }

        return response()->json([
            'success' => true,
            'viewer_count' => $viewerCount,
            'notification_sent' => $viewerCount >= 2,
            'message' => $viewerCount >= 2 ? 'Other viewers notified' : 'No other viewers to notify'
        ]);
    }

    /**
     * Get viewer count for an item
     */
    public function getViewerCount($itemId)
    {
        $itemViewersKey = "item_viewers:{$itemId}";
        $viewers = Cache::get($itemViewersKey, []);
        
        // Clean up any expired sessions while we're at it
        $activeViewers = [];
        foreach ($viewers as $viewSessionId => $value) {
            $viewerKey = "item_view:{$itemId}:{$viewSessionId}";
            if (Cache::has($viewerKey)) {
                $activeViewers[$viewSessionId] = true;
            }
        }
        
        // Update the viewers list if we cleaned up expired sessions
        if (count($activeViewers) !== count($viewers)) {
            Cache::put($itemViewersKey, $activeViewers, 300);
        }
        
        return count($activeViewers);
    }

    /**
     * Get active viewers for an item
     */
    public function getActiveViewers($itemId)
    {
        $itemViewersKey = "item_viewers:{$itemId}";
        $viewers = Cache::get($itemViewersKey, []);
        
        $activeViewers = [];
        foreach ($viewers as $viewSessionId => $value) {
            $key = "item_view:{$itemId}:{$viewSessionId}";
            $viewerData = Cache::get($key);
            
            if ($viewerData) {
                // Update last activity
                $viewerData['last_activity'] = now()->toISOString();
                Cache::put($key, $viewerData, 300);
                
                $activeViewers[] = [
                    'user_id' => $viewerData['user_id'],
                    'user_name' => $viewerData['user_name'] ?? 'Unknown',
                    'joined_at' => $viewerData['joined_at'],
                    'view_session_id' => $viewSessionId
                ];
            }
        }

        return response()->json([
            'success' => true,
            'item_id' => $itemId,
            'viewer_count' => count($activeViewers),
            'viewers' => $activeViewers
        ]);
    }

    /**
     * Clean up stale view sessions (can be called via cron job)
     */
    public function cleanupStaleSessions()
    {
        // Cache automatically expires keys after 5 minutes, so no need for manual cleanup
        // This method is kept for future extensibility if needed
        
        return response()->json([
            'success' => true,
            'message' => 'Stale sessions are automatically cleaned up by Cache TTL'
        ]);
    }
}