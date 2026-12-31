<?php

namespace App\Models;

/**
 * For listings: takedown_reason is set once an admin took the listing down. It is never on sale again,
 * and the seller can only take the item back.
 */
trait CanBeTakenDown
{
    public function scopeNotTakenDown($query)
    {
        $query->whereNull('takedown_reason');
    }

    /**
     * Held by the bot, and not sold, won or in a trade
     */
    public function getCanBeTakenDownAttribute(): bool
    {
        // An ended auction with a bidder is won, also before the job has closed it
        $won = $this->highest_bidder_id && $this->end_time->isPast();

        return $this->bot_status === 'holding' && !$this->is_sold && !$this->processing && !$won && $this->takedown_reason === null;
    }
}
