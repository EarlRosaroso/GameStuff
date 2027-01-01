<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB; // Added for transactions
use App\Services\ChatServer; // Added for real-time emitters
use App\Models\User; // Explicitly used in closeAuction
use App\Models\AuctionBid; // Explicitly used in closeAuction
use App\Models\AuctionTransaction; // Explicitly used in closeAuction
use App\Models\Notification; // Explicitly used in closeAuction

class AuctionItem extends Model
{
    use CanBeTakenDown, CanBeTradeLocked, HasFactory;

    protected $table = 'auction_items';

    protected $fillable = [
        'user_id',
        'steam_asset_id',
        'classid',
        'instanceid',
        'name',
        'icon_url',
        'appid',
        'contextid',
        'rarity',
        'tags',
        'lore',
        'bot_status',
        'listing_status',
        'processing',
        'trade_locked_until',
        'is_sold',
        // auction-specific
        'starting_bid',
        'type',
        'current_bid',
        'buyout_price',
        'reserve_price',
        'highest_bidder_id',
        'end_time',
    ];

    public function bids()
    {
        return $this->hasMany(AuctionBid::class, 'auction_item_id');
    }

    protected $casts = [
        'trade_locked_until' => 'datetime',
        'end_time' => 'datetime',
        'is_sold' => 'boolean',
        // 'starting_bid' => 'integer', // Kept commented out as per your original file
        // 'current_bid' => 'integer', 
        // 'buyout_price' => 'integer',
        // 'reserve_price' => 'integer',
        // 'listing_status' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function highestBidder()
    {
        return $this->belongsTo(User::class, 'highest_bidder_id');
    }

    /**
     * Check if auction has ended
     */
    public function getHasEndedAttribute()
    {
        return $this->listing_status == 0 || $this->end_time->isPast();
    }

    /**
     * Check if auction is active
     */
    public function getIsActiveAttribute()
    {
        return $this->listing_status == 1 && $this->end_time->isFuture() && $this->bot_status === 'holding'
            && $this->takedown_reason === null;
    }

    /**
     * The same as is_active, for queries
     */
    public function scopeActive($query)
    {
        $query->notTakenDown()
            ->where('bot_status', 'holding')
            ->where('listing_status', 1)
            ->where('end_time', '>', now());
    }

    /**
     * On the market for signed-in users
     */
    public function scopeListed($query)
    {
        $query->active()->where('trade_locked_until', '<', now());
    }

    /**
     * Get the buyout price in force, or null
     */
    public function getEffectiveBuyoutPriceAttribute()
    {
        // A seller can raise the starting bid above an old buyout price
        return $this->buyout_price > $this->starting_bid ? $this->buyout_price : null;
    }

    /**
     * Get the winner of the auction
     */
    public function getWinnerAttribute()
    {
        if (!$this->hasEnded || !$this->highest_bidder_id) {
            return null;
        }
        return $this->highestBidder;
    }

    /**
     * Get formatted winner message
     */
    public function getWinnerMessageAttribute()
    {
        if (!$this->winner) {
            return null;
        }
        
        return "Congratulations to <strong>" . e($this->winner->username) . "</strong> who won this item with a bid of " .
                number_format($this->current_bid) . " GSCoins!";
    }

    /**
     * Handles the complete process of closing an auction (status update, transaction, notifications).
     * The winner's coins stay reserved until the bot delivers the item; losers were released when outbid.
     */
    public function closeAuction()
    {
        $closed = DB::transaction(function () {
            // Re-read under a lock so closing twice does nothing the second time
            $item = self::lockForUpdate()->findOrFail($this->id);

            if ($item->listing_status != 1 || $item->processing) {
                return false;
            }

            $winner = $item->highest_bidder_id
                ? User::lockInOrder([$item->highest_bidder_id, $item->user_id])->get($item->highest_bidder_id)
                : null;

            $item->listing_status = 0;
            $item->processing = $winner ? 1 : 0; // without a winner the seller can relist or return it
            $item->end_time = min($item->end_time, now()); // closed early: the unlock job must see it has ended
            $item->save();

            // Buyouts already created their transaction in placeBid
            if ($winner && AuctionTransaction::where('auction_item_id', $item->id)->doesntExist()) {
                AuctionTransaction::create([
                    'auction_item_id' => $item->id,
                    'buyer_id'        => $winner->id,
                    'seller_id'       => $item->user_id,
                    'price'           => $item->current_bid ?? $item->starting_bid,
                    'status'          => 'pending',
                ]);
            }

            return true;
        });

        // Refresh the model to ensure all attributes reflect the committed transaction
        $this->refresh();

        if (!$closed) {
            return;
        }

        // --- Notifications and Real-time Emitter (Outside the transaction) ---
        $winner = $this->highest_bidder_id ? User::find($this->highest_bidder_id) : null;
        $finalAmount = (float)($this->current_bid ?? $this->starting_bid);
        $sellerName = $this->user->username ?? 'Unknown';


        // Winner Notification
        if ($winner) {
            $winNotif = Notification::create([
                'user_id' => $winner->id,
                'type' => 'auction_won',
                'data' => json_encode([
                    'item' => $this->name,
                    'item_id' => $this->id,
                    'amount' => $finalAmount,
                    'seller' => $sellerName,
                    'message' => "You won the auction for '{$this->name}' with {$finalAmount} GSCoins!"
                ]),
                'is_read' => false,
            ]);

            ChatServer::emit('emit-auction', [
                'userId' => $winner->id,
                'type' => $winNotif->type,
                'payload'=> json_decode($winNotif->data, true),
            ]);
        }

        // Seller Notification
        $sellerNotif = Notification::create([
            'user_id' => $this->user_id,
            'type' => 'auction_end_seller',
            'data' => json_encode([
                'item' => $this->name,
                'item_id' => $this->id,
                'winner' => $winner->username ?? 'No bids',
                'amount' => $winner ? $finalAmount : 0,
                'message' => $winner
                    ? "Your auction for '{$this->name}' has ended. Winner: {$winner->username} ({$finalAmount} GSCoins)."
                    : "Your auction for '{$this->name}' has ended with no bids."
            ]),
            'is_read' => false,
        ]);

        ChatServer::emit('emit-auction', [
            'userId' => $this->user_id,
            'type' => $sellerNotif->type,
            'payload'=> json_decode($sellerNotif->data, true),
        ]);

        // Losers Notifications (their coins were released when they were outbid)
        $losers = AuctionBid::where('auction_item_id', $this->id)
            ->where('user_id', '!=', $winner->id ?? 0)
            ->distinct()
            ->pluck('user_id');

        foreach ($losers as $loserId) {
            $loseNotif = Notification::create([
                'user_id' => $loserId,
                'type' => 'auction_lost',
                'data' => json_encode([
                    'item' => $this->name,
                    'item_id' => $this->id,
                    'winner' => $winner->username ?? null,
                    'amount' => $finalAmount,
                    // FIX: Use concatenation here to avoid potential PHP syntax errors.
                    'message' => "You lost the auction for '{$this->name}'. Your locked coins were refunded. Final winning bid: {$finalAmount} by " . ($winner->username ?? 'N/A') . "."
                ]),
                'is_read' => false,
            ]);

            ChatServer::emit('emit-auction', [
                'userId' => $loserId,
                'type' => $loseNotif->type,
                'payload'=> json_decode($loseNotif->data, true),
            ]);
        }

        // Emit reload event
        usleep(500_000); // 0.5s delay
        ChatServer::emit('emit-auction-finished', [
            'auctionId' => $this->id,
        ]);
    }
}
