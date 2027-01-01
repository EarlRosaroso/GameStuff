<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A market item or an auction that a user follows: only one of the two ids is set, because ids of the two tables overlap.
 */
class WatchlistItem extends Model
{
    protected $fillable = [
        'user_id',
        'market_item_id',
        'auction_item_id',
        'notified_end_time', // the end of the auction run that the user was notified about; a relisted auction gets a new end
    ];

    protected $casts = [
        'notified_end_time' => 'datetime',
    ];

    public function marketItem()
    {
        return $this->belongsTo(MarketItem::class);
    }

    public function auctionItem()
    {
        return $this->belongsTo(AuctionItem::class);
    }
}
