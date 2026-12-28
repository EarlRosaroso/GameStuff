<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class BotInventoryController extends Controller
{
    public function show(Request $request)
    {
        // ✅ Hardcoded bot Steam IDs
        $marketBotId = '76561199049590322'; // Market bot
        $auctionBotId = '76561198436212213'; // Auction bot

        $contextId = 2;
        $games = [
            730 => 'CS2',
            570 => 'Dota 2',
        ];

        $search = $request->get('search', '');
        $gameFilter = $request->get('game', 'all');

        $bots = [
            'market' => $marketBotId,
            'auction' => $auctionBotId,
        ];

        $allItems = [];
        $errors = [];

        foreach ($bots as $owner => $steamId) {
            $items = [];

            foreach ($games as $appid => $gameName) {
                if ($gameFilter !== 'all' && $gameFilter != $appid) continue;

                $startAssetId = null;
                $assets = [];
                $descs = [];

                try {
                    do {
                        $url = "https://steamcommunity.com/inventory/{$steamId}/{$appid}/{$contextId}?l=english&count=1000"
                            . ($startAssetId ? "&start_assetid={$startAssetId}" : "");

                        $res = Http::withHeaders([
                            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                            'Accept' => 'application/json, text/javascript, */*; q=0.01',
                            'Accept-Language' => 'en-US,en;q=0.9',
                        ])->get($url);

                        if ($res->successful() && $res->json('success')) {
                            $data = $res->json();
                            $assets = array_merge($assets, $data['assets'] ?? []);
                            $descs = array_merge($descs, $data['descriptions'] ?? []);
                            $startAssetId = $data['more_items'] ?? false ? $data['last_assetid'] : null;
                        } else {
                            $errors[] = "Failed to fetch inventory for AppID {$appid} ({$owner} bot).";
                            break;
                        }
                    } while ($startAssetId);

                    $descMap = [];
                    foreach ($descs as $d) {
                        $key = $d['classid'] . '_' . $d['instanceid'];
                        $descMap[$key] = $d;
                    }

                    foreach ($assets as $a) {
                        $key = $a['classid'] . '_' . $a['instanceid'];
                        $desc = $descMap[$key] ?? null;

                        if ($desc && !empty($desc['tradable'])) {
                            $name = $desc['market_name'] ?? 'Unknown';
                            if (!$search || stripos($name, $search) !== false) {
                                $items[] = [
                                    'name' => $name,
                                    'icon_url' => $desc['icon_url'] ?? '',
                                    'game' => $gameName,
                                    'appid' => $appid,
                                    'assetid' => $a['assetid'] ?? '',
                                    'classid' => $a['classid'] ?? '',
                                    'instanceid' => $a['instanceid'] ?? '',
                                    'rarity' => $desc['type'] ?? 'Unknown',
                                ];
                            }
                        }
                    }
                } catch (\Exception $e) {
                    $errors[] = "Error fetching AppID {$appid} ({$owner} bot): " . $e->getMessage();
                }
            }

            $allItems[$owner] = $items;
        }

        // ✅ Pagination (for combined view, you can paginate one bot type at a time in the view)
        $perPage = 48;
        $page = $request->get('page', 1);

        $data = [
            'items' => $allItems, // ['market' => [...], 'auction' => [...]]
            'errors' => $errors,
            'search' => $search,
            'game' => $gameFilter,
            'page' => $page,
            'perPage' => $perPage,
        ];

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'html' => view('admin.bot-inventory', $data)->render(),
            ]);
        }

        return view('admin.bot-inventory', $data);
    }
}
