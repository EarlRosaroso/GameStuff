<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;

class BotInventoryController extends Controller
{
    private const BOTS = [
        'market' => '76561199049590322',
        'auction' => '76561198436212213',
    ];

    public function show()
    {
        $bots = [];
        foreach (self::BOTS as $bot => $steamId) {
            foreach ([730, 570] as $appid) {
                $bots[$bot][$appid] = $this->load($steamId, $appid);
            }
        }

        return view('admin.bot-inventory', compact('bots'));
    }

    // The tradable items of one game, and whether a part of them could not be loaded
    private function load(string $steamId, int $appid): array
    {
        $contextId = 2;
        $startAssetId = null;
        $loaded = [];
        $assets = [];
        $descs = [];
        $failed = false;

        try {
            do {
                $url = "https://steamcommunity.com/inventory/{$steamId}/{$appid}/{$contextId}?l=english&count=1000"
                    . ($startAssetId ? "&start_assetid={$startAssetId}" : "");

                $res = Http::withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                    'Accept' => 'application/json, text/javascript, */*; q=0.01',
                    'Accept-Language' => 'en-US,en;q=0.9',
                ])->get($url);

                if (!$res->successful() || !$res->json('success')) {
                    $failed = true;
                    break;
                }

                $data = $res->json();
                $assets = array_merge($assets, $data['assets'] ?? []);
                $descs = array_merge($descs, $data['descriptions'] ?? []);
                $startAssetId = ($data['more_items'] ?? false) ? $data['last_assetid'] : null;
                // A page that was already loaded would come back forever
                $failed = in_array($startAssetId, $loaded, true);
                $loaded[] = $startAssetId;
            } while ($startAssetId && !$failed);
        } catch (\Exception $e) {
            report($e);
            $failed = true;
        }

        $key = fn ($row) => ($row['classid'] ?? '') . '_' . ($row['instanceid'] ?? '');
        $descMap = collect($descs)->keyBy($key);
        $items = [];
        foreach ($assets as $asset) {
            $desc = $descMap[$key($asset)] ?? null;
            if (empty($desc['tradable'])) continue;

            $items[] = (object) [
                'name' => $desc['market_name'] ?? 'Unknown',
                'icon_url' => $desc['icon_url'] ?? '',
                'full_icon_url' => null,
                'rarity' => $desc['type'] ?? 'Unknown',
                'appid' => $appid,
                'assetid' => $asset['assetid'] ?? '',
                'classid' => $asset['classid'] ?? '',
                'instanceid' => $asset['instanceid'] ?? '',
            ];
        }

        return compact('items', 'failed');
    }
}
