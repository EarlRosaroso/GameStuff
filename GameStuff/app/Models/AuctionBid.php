<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuctionBid extends Model
{
    use HasFactory;

    protected $table = 'auction_bids';

    protected $fillable = [
        'auction_item_id',
        'user_id',
        'amount',
    ];

    /**
     * The user who made the bid.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The auction item this bid belongs to.
     */
    public function auctionItem()
    {
        return $this->belongsTo(AuctionItem::class);
    }
}