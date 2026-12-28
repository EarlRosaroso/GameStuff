<?php
// app/Models/TopUp.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TopUp extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'amount',
        'gs_coins',
        'payment_method',
        'status',
        'payment_reference',
        'payment_id',
        'payment_response',
        'completed_at'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_response' => 'array',
        'completed_at' => 'datetime'
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    // Methods
    public function markAsCompleted($paymentData = null)
    {
        $this->update([
            'status' => 'completed',
            'payment_response' => $paymentData,
            'completed_at' => now()
        ]);

        // Add GSCoins to user balance
        $this->user->increment('gs_coins', $this->gs_coins);
    }

    public function markAsFailed($paymentData = null)
    {
        $this->update([
            'status' => 'failed',
            'payment_response' => $paymentData
        ]);
    }

    public function isCompleted()
    {
        return $this->status === 'completed';
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }
}