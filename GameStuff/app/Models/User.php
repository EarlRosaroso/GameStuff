<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'username',
        'email',
        'password',
        'needs_password',    // Made through Steam, no password set yet
        'steam_id',
        'two_factor_enabled',
        'two_factor_type',
        'two_factor_email',
        'two_factor_recovery_codes',
        'trusted_devices',
        'gs_coins',
        'locked_gscoins',

        // Admin / Ban fields
        'is_muted',        // Global mute/ban
        'mute_reason',       // Reason for mute/ban
        'mute_ends_at',      // Expiration datetime for mute/ban
        'trade_disabled',   // Trade disabled flag
        'trade_ban_reason', // Reason for trade disable
        'trade_ban_ends_at' // Expiration datetime for trade disable
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    
    protected $hidden = [
        'password',
        'needs_password',
        'remember_token',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'needs_password' => 'boolean',
        'two_factor_enabled' => 'boolean',
        'trusted_devices' => 'array',
        'mute_ends_at' => 'datetime',
        'trade_ban_ends_at' => 'datetime',
    ];

    /**
     * Set the two-factor recovery codes. No array cast next to this: with it, Laravel does not see that they changed.
     */

    public function setTwoFactorRecoveryCodesAttribute($value)
    {
        if ($value === null) {
            $this->attributes['two_factor_recovery_codes'] = null;
        } else {
            $this->attributes['two_factor_recovery_codes'] = encrypt(json_encode($value));
        }
    }

    /**
     * Get the two-factor recovery codes.
     */
    public function getTwoFactorRecoveryCodesAttribute($value)
    {
        if ($value === null) {
            return null;
        }
        
        try {
            return json_decode(decrypt($value), true);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get trusted_devices with proper fallback
     */
    public function getTrustedDevicesAttribute($value)
    {
        if ($value === null) {
            return [];
        }
        
        // If it's already an array, return it
        if (is_array($value)) {
            return $value;
        }
        
        // If it's a string, try to decode it
        if (is_string($value)) {
            try {
                $decoded = json_decode($value, true);
                return is_array($decoded) ? $decoded : [];
            } catch (\Exception $e) {
                return [];
            }
        }
        
        return [];
    }

    /**
     * Set trusted_devices ensuring it's properly encoded
     */
    public function setTrustedDevicesAttribute($value)
    {
        if ($value === null || $value === []) {
            $this->attributes['trusted_devices'] = null;
        } else {
            $this->attributes['trusted_devices'] = json_encode($value);
        }
    }

    /**
     * Made through Steam and still without a real email, so it has no inbox and no known password
     */
    public function hasSteamEmail(): bool
    {
        return $this->steam_id && str_ends_with(strtolower($this->email), '@steam');
    }

    /**
     * Logged in with a password reset code less than 15 minutes ago, so a new password does not need the current one
     */
    public function canResetPassword(): bool
    {
        $permission = session('password_reset_permission');

        return $permission && $permission['user_id'] === $this->id && $permission['expires_at'] > now()->timestamp;
    }

    public function topUps()
    {
        return $this->hasMany(TopUp::class);
    }

    // Add these methods to your User model:
    public function getFormattedGsCoinsAttribute()
    {
        return number_format($this->gs_coins);
    }

    public function hasSufficientCoins($amount)
    {
        return $this->gs_coins >= $amount;
    }

    public function deductCoins($amount)
    {
        if (!$this->hasSufficientCoins($amount)) {
            throw new \Exception('Insufficient GSCoins');
        }

        $this->decrement('gs_coins', $amount);
    }

    public function addCoins($amount)
    {
        $this->increment('gs_coins', $amount);
    }

    // gs_coins is spendable; locked_gscoins is reserved and NOT included in it.
    // Call the methods below on a row locked inside the current transaction.

    /**
     * Lock users in ascending id order, so concurrent transactions cannot deadlock.
     */
    public static function lockInOrder(array $ids)
    {
        return static::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }

    public function reserveCoins($amount)
    {
        $this->deductCoins($amount);
        $this->increment('locked_gscoins', $amount);
    }

    public function releaseCoins($amount)
    {
        // Never hand back more than is locked: that would create coins
        $amount = min($amount, $this->locked_gscoins);
        $this->decrement('locked_gscoins', $amount);
        $this->addCoins($amount);
    }

    public function payReservedCoins(User $seller, $amount)
    {
        if ($this->locked_gscoins >= $amount) {
            $this->decrement('locked_gscoins', $amount);
        } else {
            // Fallback for purchases made before coins were reserved
            $this->deductCoins($amount);
        }

        $seller->addCoins($amount);
    }

    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    public function myNotifications()
    {
        return $this->hasMany(Notification::class)->latest();
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function watchlist()
    {
        return $this->hasMany(WatchlistItem::class);
    }

    /**
     * Whether a market item or auction is on the watchlist. Reads the list once, so a page of cards needs one query
     */
    public function watches($item): bool
    {
        return $this->watchlist->contains($item instanceof AuctionItem ? 'auction_item_id' : 'market_item_id', $item->id);
    }

    /**
     * Get the user's auction bids.
     */
    public function auctionBids()
    {
        return $this->hasMany(AuctionBid::class);
    }

    /**
     * Get auctions where this user is the highest bidder.
     */
    public function leadingAuctions()
    {
        return $this->hasMany(AuctionItem::class, 'highest_bidder_id');
    }

    /**
     * Users this user has blocked
     */
    public function blockedUsers()
    {
        return $this->hasMany(BlockedUser::class, 'user_id')->where('active', true);
    }

    /**
     * Users who have blocked this user
     */
    public function blockedByUsers()
    {
        return $this->hasMany(BlockedUser::class, 'blocked_id')->where('active', true);
    }

    // Ratings the user has given to others
    public function ratingsGiven()
    {
        return $this->hasMany(UserRating::class, 'rater_id');
    }

    // Ratings the user has received
    public function ratingsReceived()
    {
        return $this->hasMany(UserRating::class, 'seller_id');
    }

    /**
     * Completed a market or auction purchase from this seller, so they may rate them
     */
    public function boughtFrom(User $seller): bool
    {
        $purchase = ['buyer_id' => $this->id, 'seller_id' => $seller->id, 'status' => 'completed'];

        return MarketTransaction::where($purchase)->exists() || AuctionTransaction::where($purchase)->exists();
    }
}