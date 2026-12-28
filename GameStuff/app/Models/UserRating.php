<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserRating extends Model
{
    use HasFactory;

    protected $fillable = [
        'rater_id',
        'seller_id',
        'rating',
    ];

    /**
     * The user who gave the rating.
     */
    public function rater()
    {
        return $this->belongsTo(User::class, 'rater_id');
    }

    /**
     * The user who received the rating.
     */
    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }
}