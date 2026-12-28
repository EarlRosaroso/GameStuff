<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Models\MarketItem;
use App\Models\AuctionItem;

class SteamInventoryController extends Controller
{
public function show(Request $request)
{
    $user = Auth::user();

    if (!$user || !$user->steam_id) {
        return back()->withErrors(['msg' => 'Steam ID not found for this user.']);
    }

    $steamId = $user->steam_id;
    $contextId = 2;

    $games = [
        730 => 'cs',   // CS2 / CS:GO
        570 => 'dota', // Dota 2
    ];

    $csItems = [];
    $csDescriptions = [];
    $dotaItems = [];
    $dotaDescriptions = [];
    $errors = [];

    // Get search term and selected game early
    $searchTerm = $request->get('search', '');
    $selectedGame = $request->get('game', 'all');

    foreach ($games as $appId => $label) {
        // Skip if specific game is selected and this isn't it
        if ($selectedGame !== 'all' && $selectedGame != $appId) {
            continue;
        }

        $startAssetId = null;
        $allAssets = [];
        $allDescs = [];

        try {
            do {
                $url = "https://steamcommunity.com/inventory/{$steamId}/{$appId}/{$contextId}?l=english&count=1000"
                    . ($startAssetId ? "&start_assetid={$startAssetId}" : "");

                $response = Http::withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                    'Accept' => 'application/json, text/javascript, */*; q=0.01',
                    'Accept-Language' => 'en-US,en;q=0.9',
                    'X-Requested-With' => 'XMLHttpRequest',
                    'Referer' => 'https://steamcommunity.com/',
                ])->get($url);

                if ($response->successful() && $response->json('success')) {
                    $data = $response->json();

                    $assets = $data['assets'] ?? [];
                    $descs = $data['descriptions'] ?? [];

                    // Apply search filter at the API level if possible, or we'll filter later
                    $allAssets = array_merge($allAssets, $assets);
                    $allDescs = array_merge($allDescs, $descs);

                    $startAssetId = $data['more_items'] ?? false ? $data['last_assetid'] : null;
                } else {
                    $errors[] = "Failed to fetch inventory for App ID {$appId}.";
                    break;
                }
            } while ($startAssetId);

            // Save results
            if ($label === 'cs') {
                $csItems = $allAssets;
                foreach ($allDescs as $desc) {
                    $key = $desc['classid'] . '_' . $desc['instanceid'];
                    $csDescriptions[$key] = $desc;
                }
            } elseif ($label === 'dota') {
                $dotaItems = $allAssets;
                foreach ($allDescs as $desc) {
                    $key = $desc['classid'] . '_' . $desc['instanceid'];
                    $dotaDescriptions[$key] = $desc;
                }
            }

        } catch (\Exception $e) {
            $errors[] = "Error fetching App ID {$appId}: " . $e->getMessage();
        }
    }

    // Prepare all items with game information
    $allItems = [];
    
    // Process CS2 items
    if ($selectedGame === 'all' || $selectedGame === '730') {
        foreach ($csItems as $item) {
            $key = $item['classid'] . '_' . $item['instanceid'];
            $desc = $csDescriptions[$key] ?? null;
            
            if (!empty($desc['tradable']) && $desc['tradable'] == 1) {
                $itemName = $desc['market_name'] ?? 'Unknown';
                
                // Apply search filter if search term exists
                if (!$searchTerm || stripos($itemName, $searchTerm) !== false) {
                    $allItems[] = [
                        'name' => $itemName,
                        'icon_url' => $desc['icon_url'] ?? '',
                        'game' => 'CS2',
                        'appid' => 730,
                        'assetid' => $item['assetid'] ?? '',
                        'classid' => $item['classid'] ?? '',
                        'instanceid' => $item['instanceid'] ?? '',
                        'rarity' => $desc['type'] ?? 'Unknown',
                        'tradable' => $desc['tradable'] ?? 0,
                        'raw_metadata' => $desc,
                    ];
                }
            }
        }
    }

    // Process Dota 2 items
    if ($selectedGame === 'all' || $selectedGame === '570') {
        foreach ($dotaItems as $item) {
            $key = $item['classid'] . '_' . $item['instanceid'];
            $desc = $dotaDescriptions[$key] ?? null;
            
            if (!empty($desc['tradable']) && $desc['tradable'] == 1) {
                $itemName = $desc['market_name'] ?? 'Unknown';
                
                // Apply search filter if search term exists
                if (!$searchTerm || stripos($itemName, $searchTerm) !== false) {
                    $allItems[] = [
                        'name' => $itemName,
                        'icon_url' => $desc['icon_url'] ?? '',
                        'game' => 'Dota 2',
                        'appid' => 570,
                        'assetid' => $item['assetid'] ?? '',
                        'classid' => $item['classid'] ?? '',
                        'instanceid' => $item['instanceid'] ?? '',
                        'rarity' => $desc['type'] ?? 'Unknown',
                        'tradable' => $desc['tradable'] ?? 0,
                        'raw_metadata' => $desc,
                    ];
                }
            }
        }
    }

    // Paginate the filtered results
    $itemsPerPage = 48;
    $totalItems = count($allItems);
    $totalPages = ceil($totalItems / $itemsPerPage);
    $currentPage = $request->get('page', 1);
    $offset = ($currentPage - 1) * $itemsPerPage;
    $paginatedItems = array_slice($allItems, $offset, $itemsPerPage);

    // Prepare data for view
    $viewData = [
        'csItems' => $csItems,
        'csDescriptions' => $csDescriptions,
        'dotaItems' => $dotaItems,
        'dotaDescriptions' => $dotaDescriptions,
        'inventoryErrors' => $errors,
        'searchTerm' => $searchTerm,
        'selectedGame' => $selectedGame,
        'allItems' => $allItems,
        'paginatedItems' => $paginatedItems,
        'totalItems' => $totalItems,
        'totalPages' => $totalPages,
        'currentPage' => $currentPage,
        'itemsPerPage' => $itemsPerPage,
    ];

    // Check if it's an AJAX request
    if ($request->ajax()) {
        return response()->json([
            'success' => true,
            'html' => view('user.inventory', $viewData)->render(),
            'pagination' => [
                'currentPage' => $currentPage,
                'totalPages' => $totalPages,
                'totalItems' => $totalItems,
            ]
        ]);
    }

    return view('user.inventory', $viewData);
}

    public function showItem($appid, $classid, $instanceid, $assetid)
    {
        $item = MarketItem::where('appid', $appid)
            ->where('classid', $classid)
            ->where('instanceid', $instanceid)
            ->where('steam_asset_id', $assetid)
            ->with('user')
            ->first();

        if (!$item) {
            return view('user.view-item', [
                'item' => null,
                'gameName' => $appid == 730 ? 'CS2' : ($appid == 570 ? 'Dota 2' : 'Unknown'),
                'imgUrl' => '',
                'message' => 'Item not found in listings.',
            ]);
        }

        $games = [
            730 => 'Counter-Strike: Global Offensive',
            570 => 'Dota 2',
            7300 => 'Counter-Strike 2',
        ];

        return view('user.view-item', [
            'item' => $item, // ✅ full model with id, relations, etc.
            'gameName' => $games[$item->appid] ?? 'Unknown Game',
            'imgUrl' => $item->icon_url ?? $item->full_icon_url ?? '',
            'message' => null,
        ]);
    }
}