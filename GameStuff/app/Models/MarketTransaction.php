<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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

    /**
     * Undo a pending purchase once: release the buyer's coins and put the item back on sale.
     */
    public function cancelPurchase()
    {
        DB::transaction(function () {
            $item = MarketItem::lockForUpdate()->find($this->market_item_id);
            $transaction = self::lockForUpdate()->find($this->id);

            if (!$transaction || $transaction->status !== 'pending') {
                return;
            }

            User::lockForUpdate()->find($transaction->buyer_id)?->releaseCoins($transaction->price);
            $transaction->update(['status' => 'failed']);
            $item?->update(['bot_status' => 'holding', 'is_sold' => false]);
        });
    }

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
