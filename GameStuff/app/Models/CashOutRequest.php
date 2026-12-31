<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashOutRequest extends Model
{
    use HasFactory;

    protected $table = 'cashout_requests';

    protected $fillable = [
        'user_id',
        'amount',
        'gcash_number',
        'status',
        'reject_reason',
        'gcash_reference',
    ];

    /**
     * Get the user who made this cashout request.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * What the admin wrote with the decision, if anything.
     */
    public function decisionNote(): ?string
    {
        return match (true) {
            $this->reject_reason !== null => "Reason: {$this->reject_reason}",
            $this->gcash_reference !== null => "GCash reference: {$this->gcash_reference}",
            default => null,
        };
    }
}
