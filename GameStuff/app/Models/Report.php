<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'reported_user_id', 
        'type',
        'description',
        'image_url',
        'status',
    ];

    // Relationship: Report belongs to the reporting User
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relationship: Reported user (if applicable)
    public function reportedUser()
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }
}

