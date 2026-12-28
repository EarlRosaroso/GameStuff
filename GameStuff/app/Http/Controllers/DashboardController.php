<?php

namespace App\Http\Controllers;

use App\Models\MarketItem;
use App\Models\AuctionItem;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function dashboard()
    {
        $user = auth()->user();
        $now = Carbon::now(); 

        // Listed Steam items
        $ListedItems = MarketItem::with('user')
            ->whereIn('bot_status', ['holding', 'trading'])
            ->where('trade_locked_until', '<', $now)
            ->orderBy('created_at', 'desc')
            ->get();

        // Listed Auction items
        $AuctionItems = AuctionItem::with('user')
            ->where('bot_status', 'holding')
            ->where('listing_status', 1)
            ->where('trade_locked_until', '<', $now)
            ->orderBy('created_at', 'desc')
            ->get();

        // === AI-Recommended Items ===
        $RecommendedItems = collect();
        $summary = null;
        $jsonPath = base_path('python/recommended_items.json'); // points to your Python output

        // Collections to hold item IDs and AI metadata for merging
        $marketItemIds = [];
        $auctionItemIds = [];
        $aiItemMetadata = []; // Stores AI data keyed by item ID, prioritizing the highest rank

        if (file_exists($jsonPath)) {
            $jsonData = json_decode(file_get_contents($jsonPath), true);

            // 1. Store the AI-generated summary
            if (!empty($jsonData['summary'])) {
                $summary = $jsonData['summary'];
            }

            if (!empty($jsonData['recommended_heroes'])) {
                foreach ($jsonData['recommended_heroes'] as $heroRec) {
                    $heroName = $heroRec['hero'] ?? 'Unknown Hero';
                    $rank = $heroRec['investmentRank'] ?? 99; // Default high rank
                    $breakdown = $heroRec['breakdown'] ?? [];
                    
                    // Iterate over ALL recommended items for the current hero
                    foreach ($heroRec['recommendedItemsList'] as $itemRec) {
                        $itemId = (string)($itemRec['item_id'] ?? null); // Ensure ID is a string for lookup
                        $itemType = $itemRec['type'] ?? null;
                        
                        if (empty($itemId) || empty($itemType)) {
                            continue;
                        }

                        // Collect IDs based on their type
                        if ($itemType === 'market') {
                            $marketItemIds[] = $itemId;
                        } elseif ($itemType === 'auction') {
                            $auctionItemIds[] = $itemId;
                        }

                        // Store/Update AI metadata for this item. 
                        // If the item has already been seen, only update if the current hero's rank is better (lower number).
                        if (!isset($aiItemMetadata[$itemId]) || $rank < ($aiItemMetadata[$itemId]['ai_investment_rank'] ?? 99)) {
                             $aiItemMetadata[$itemId] = [
                                'ai_hero' => $heroName,
                                'ai_investment_rank' => $rank,
                                'ai_price' => $itemRec['price'] ?? 0.0,
                                'ai_breakdown' => json_encode($breakdown),
                                'ai_recommended_name' => $itemRec['name'] ?? null,
                            ];
                        }
                    }
                }

                // 2. Fetch DB Items based on collected IDs
                $dbItems = collect();
                
                // Fetch market items (MarketItem model)
                if (!empty($marketItemIds)) {
                    $marketItems = MarketItem::with('user')
                        ->whereIn('id', array_unique($marketItemIds))
                        ->get();
                    $dbItems = $dbItems->concat($marketItems);
                }
                
                // Fetch auction items (AuctionItem model)
                if (!empty($auctionItemIds)) {
                    $auctionItems = AuctionItem::with('user')
                        ->whereIn('id', array_unique($auctionItemIds))
                        ->get();
                    $dbItems = $dbItems->concat($auctionItems);
                }


                // 3. Augment DB items with AI metadata and sort
                $RecommendedItems = $dbItems
                    // Filter out any DB item that somehow lost its metadata (shouldn't happen, but safe check)
                    ->filter(fn($item) => isset($aiItemMetadata[$item->id])) 
                    ->map(function ($item) use ($aiItemMetadata) {
                        $metadata = $aiItemMetadata[$item->id];
                        
                        // Attach the specific AI data
                        $item->ai_hero = $metadata['ai_hero'];
                        $item->ai_investment_rank = $metadata['ai_investment_rank'];
                        $item->ai_price = $metadata['ai_price'];
                        $item->ai_breakdown = $metadata['ai_breakdown']; 
                        $item->ai_recommended_name = $metadata['ai_recommended_name'];
                        
                        return $item;
                    })
                    // Sort the final collection by the hero's investment rank (ascending)
                    ->sortBy('ai_investment_rank')
                    ->values(); // Reset keys after sorting
            }
        }

        return view('user.dashboard', compact('user', 'ListedItems', 'AuctionItems', 'RecommendedItems', 'summary'));
    }
}
