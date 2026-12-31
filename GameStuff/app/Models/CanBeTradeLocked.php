<?php

namespace App\Models;

/**
 * For listings: Steam does not let the bot trade the item before trade_locked_until.
 */
trait CanBeTradeLocked
{
    /**
     * Why the item cannot be traded yet, or null when it is not locked. $action completes "You can ...".
     */
    public function tradeLockMessage(string $action): ?string
    {
        return $this->trade_locked_until?->isFuture()
            ? "Steam still has this item trade-locked. You can {$action} after {$this->trade_locked_until->format('M j, Y H:i')}."
            : null;
    }
}
