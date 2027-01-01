<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarketItem extends Model
{
    use CanBeTakenDown, CanBeTradeLocked, HasFactory;

    protected $table = 'market_items';

    protected $fillable = [
        'user_id',
        'steam_asset_id',
        'classid',
        'instanceid',
        'name',
        'icon_url',
        'appid',
        'contextid',
        'bot_status',
        'trade_locked_until',
        'price',
        'type',
        'rarity',
        'tags',
        'lore',
        'is_sold',
    ];

    /**
     * Attribute casting for correct types.
     */
    protected $casts = [
        'trade_locked_until' => 'datetime', // ensures Carbon instance
        'is_sold' => 'boolean',
    ];

    /**
     * On the market for signed-in users
     */
    public function scopeListed($query)
    {
        $query->notTakenDown()
            ->whereIn('bot_status', ['holding', 'trading'])
            ->where('trade_locked_until', '<', now());
    }

    /**
     * The user who listed this item.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
