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
    ];

    /**
     * Get the user who made this cashout request.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
