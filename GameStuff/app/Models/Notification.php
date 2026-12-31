<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    /** Admins see only these types, and nobody else sees them */
    public const ADMIN_TYPES = ['user_report', 'cashout_request'];

    protected $fillable = ['user_id', 'type', 'data', 'is_read'];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
    ];

    // This should be in the User model, not here
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}