<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarketTransaction extends Model
{
    use HasFactory;

    protected $table = 'market_transactions';

    protected $fillable = [
        'market_item_id',
        'buyer_id',
        'seller_id',
        'price',
        'status',
    ];

    // Relationships
    public function item()
    {
        return $this->belongsTo(\App\Models\MarketItem::class, 'market_item_id');
    }

    public function buyer()
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function seller()
    {
        return $this->belongsTo(\App\Models\User::class, 'seller_id');
    }
}
