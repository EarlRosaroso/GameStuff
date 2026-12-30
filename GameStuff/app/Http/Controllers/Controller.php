<?php

namespace App\Http\Controllers;

use App\Models\AuctionItem;
use App\Models\MarketItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Create a market or auction listing, or return null when the seller already has this item listed.
     */
    protected function createListing(string $model, array $attributes): ?Model
    {
        return DB::transaction(function () use ($model, $attributes) {
            // Must stay the first query: one listing at a time per seller, and no older snapshot
            User::lockForUpdate()->find($attributes['user_id']);

            // Listings are not locked: buying locks the item, then the user, so that could deadlock
            foreach ([MarketItem::class, AuctionItem::class] as $listing) {
                $listed = $listing::where('user_id', $attributes['user_id'])
                    ->where('appid', $attributes['appid'])
                    ->where('steam_asset_id', $attributes['steam_asset_id'])
                    ->whereIn('bot_status', ['pending', 'trading', 'holding'])
                    ->exists();

                if ($listed) {
                    return null;
                }
            }

            return $model::create($attributes);
        });
    }

    /**
     * Cancel a listing whose offer was never sent, so the item can be listed again.
     */
    protected function cancelUnsentListing(Model $item): void
    {
        $item->newQuery()->whereKey($item->getKey())->where('bot_status', 'pending')->update([
            'bot_status'     => 'cancelled',
            'steam_asset_id' => DB::raw("CONCAT(steam_asset_id, '_c')"),
            'classid'        => DB::raw("CONCAT(classid, '_c')"),
            'instanceid'     => DB::raw("CONCAT(instanceid, '_c')"),
        ]);
        $item->refresh();
    }

    /**
     * Ask a trade bot to send an offer. Throws when no offer was sent.
     */
    protected function requestOffer(string $botUrl, array $payload)
    {
        try {
            // throw(): the bot answers 4xx/5xx when it did not send the offer
            return Http::withHeaders(['X-Internal-Token' => config('services.internal.token')])
                ->post("{$botUrl}/send-offer", $payload)->throw()->json();
        } catch (ConnectionException $e) {
            // On a timeout the bot may still send the offer, so the caller must keep waiting for its report
            if (!str_contains($e->getMessage(), 'cURL error 28')) {
                throw $e;
            }

            return null;
        }
    }
}

