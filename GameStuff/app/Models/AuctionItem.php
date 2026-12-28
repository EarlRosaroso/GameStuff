<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB; // Added for transactions
use Illuminate\Support\Facades\Http; // Added for real-time emitters
use App\Models\User; // Explicitly used in closeAuction
use App\Models\AuctionBid; // Explicitly used in closeAuction
use App\Models\AuctionTransaction; // Explicitly used in closeAuction
use App\Models\Notification; // Explicitly used in closeAuction

class AuctionItem extends Model
{
    use HasFactory;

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
        return $this->listing_status == 1 && $this->end_time->isFuture() && $this->bot_status === 'holding';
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
        
        return "Congratulations to <strong>{$this->winner->username}</strong> who won this item with a bid of " . 
                number_format($this->current_bid) . " GSCoins!";
    }

    /**
     * Handles the complete process of closing an auction (status update, coin refunds, notifications).
     */
    public function closeAuction()
    {
        // Prevent re-closing an already closed or processing auction
        if ($this->listing_status === 0 || $this->processing === 1) {
            return;
        }

        // --- Database Transaction (Atomicity of Coin/Status Updates) ---
        DB::transaction(function () {
            // Step 1: Lock the item and update status
            $this->lockForUpdate(); // Ensure no parallel processes interfere
            $this->listing_status = 0;
            $this->processing = 1;
            $this->save();

            $winner = $this->highest_bidder_id ? User::find($this->highest_bidder_id) : null;
            $finalAmount = (float)($this->current_bid ?? $this->starting_bid);

            // --- Handle 'No Bids' Scenario ---
            if (!$winner) {
                // Send seller a 'no bids' notification (or handle item return)
                Notification::create([
                    'user_id' => $this->user_id,
                    'type' => 'auction_end_seller',
                    'data' => json_encode([
                        'item' => $this->name,
                        'item_id' => $this->id,
                        'winner' => null,
                        'amount' => 0,
                        'message' => "Your auction for '{$this->name}' has ended with no bids."
                    ]),
                    'is_read' => false,
                ]);
                return; // Exit transaction if no winner
            }

            // --- Handle Winner/Loser Scenarios (Bids were placed) ---
            
            // 1. Create Auction Transaction (only if not a Buyout already handled in placeBid)
            // This prevents duplicate transactions if the item was bought out instantly.
            if (AuctionTransaction::where('auction_item_id', $this->id)->doesntExist()) {
                 AuctionTransaction::create([
                    'auction_item_id' => $this->id,
                    'buyer_id'        => $winner->id,
                    'seller_id'       => $this->user_id,
                    'price'           => $finalAmount,
                    'status'          => 'pending',
                ]);
            }
            
            // 2. Refund Losers' Locked Coins
            $losers = AuctionBid::where('auction_item_id', $this->id)
                ->where('user_id', '!=', $winner->id)
                ->distinct()
                ->pluck('user_id');

            // Find the highest bid amount for each loser to determine how much to refund
            $bidAmountsToRefund = AuctionBid::where('auction_item_id', $this->id)
                ->whereIn('user_id', $losers)
                ->groupBy('user_id')
                ->selectRaw('user_id, MAX(amount) as max_bid_amount')
                ->get();
                
            foreach ($bidAmountsToRefund as $bidData) {
                // We must retrieve the user here to lock their row
                $loser = User::find($bidData->user_id);
                $refundAmount = (float)$bidData->max_bid_amount;

                if ($loser) {
                    $loser->lockForUpdate(); // Lock the loser's row
                    
                    // Refund: Move coins from locked_gscoins back to gs_coins
                    $loser->locked_gscoins = max(0, $loser->locked_gscoins - $refundAmount);
                    $loser->gs_coins += $refundAmount;
                    $loser->save();
                }
            }
        }); // End of DB::transaction

        // --- Notifications and Real-time Emitter (Outside the transaction) ---
        // Refresh the model to ensure all attributes reflect the committed transaction
        $this->refresh();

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

            Http::post('http://localhost:3000/emit-auction', [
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
                'amount' => $finalAmount,
                // FIX: Use concatenation here to avoid potential IDE syntax highlighting errors.
                'message' => "Your auction for '{$this->name}' has ended. Winner: " . ($winner->username ?? 'No bids') . " ({$finalAmount} GSCoins)."
            ]),
            'is_read' => false,
        ]);

        Http::post('http://localhost:3000/emit-auction', [
            'userId' => $this->user_id,
            'type' => $sellerNotif->type,
            'payload'=> json_decode($sellerNotif->data, true),
        ]);

        // Losers Notifications (The refund was done in the transaction)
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

            Http::post('http://localhost:3000/emit-auction', [
                'userId' => $loserId,
                'type' => $loseNotif->type,
                'payload'=> json_decode($loseNotif->data, true),
            ]);
        }

        // Emit reload event
        usleep(500_000); // 0.5s delay
        Http::post('http://localhost:3000/emit-auction-finished', [
            'auctionId' => $this->id,
        ]);
    }
}
