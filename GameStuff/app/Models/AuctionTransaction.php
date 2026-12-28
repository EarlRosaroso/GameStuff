<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuctionTransaction extends Model
{
    protected $fillable = [
        'auction_item_id',
        'buyer_id',
        'seller_id',
        'price',
        'status',
    ];

    public function auctionItem()
    {
        return $this->belongsTo(AuctionItem::class);
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }
}

