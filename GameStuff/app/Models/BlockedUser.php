<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlockedUser extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'blocked_id',
        'active',
    ];

    /**
     * The user who blocks someone
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The user who is being blocked
     */
    public function blockedUser()
    {
        return $this->belongsTo(User::class, 'blocked_id');
    }
}
