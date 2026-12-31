<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Report extends Model
{
    use HasFactory;

    // The types on each report form; older reports can have others
    public const GENERAL_TYPES = [
        'bugs' => 'Bugs',
        'listing_problem' => 'Listing Problem',
        'purchase' => 'Purchase',
        'other' => 'Other',
    ];

    public const USER_TYPES = [
        'harassment' => 'Harassment / Abuse',
        'fraud' => 'Fraud / Scamming',
        'spam' => 'Spam / Advertising',
        'impersonation' => 'Impersonation',
        'inappropriate_content' => 'Inappropriate Content',
        'cheating' => 'Cheating / Exploits',
        'threats' => 'Threats / Hate Speech',
    ];

    public const TYPES = self::GENERAL_TYPES + self::USER_TYPES;

    protected $fillable = [
        'user_id',
        'reported_user_id', 
        'type',
        'description',
        'image_url',
        'status',
    ];

    public static function typeLabel(string $type): string
    {
        return self::TYPES[$type] ?? Str::limit(Str::ucfirst(str_replace('_', ' ', $type)), 40);
    }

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

