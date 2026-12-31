<?php
// app/Models/TopUp.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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
    /**
     * Credit the coins once, even if the return page and the webhook race.
     * Returns whether this call was the one that credited them.
     */
    public function markAsCompleted($paymentData = null)
    {
        $completed = DB::transaction(function () use ($paymentData) {
            $topUp = self::lockForUpdate()->findOrFail($this->id);

            if (!$topUp->isPending()) {
                return false;
            }

            $topUp->update([
                'status' => 'completed',
                'payment_response' => $paymentData,
                'completed_at' => now()
            ]);

            // Add GSCoins to user balance
            $topUp->user->addCoins($topUp->gs_coins);

            return true;
        });

        $this->refresh();

        return $completed;
    }

    public function markAsFailed($paymentData = null)
    {
        $this->update([
            'status' => 'failed',
            'payment_response' => $paymentData
        ]);
    }

    public function methodLabel()
    {
        return ['gcash' => 'GCash', 'paypal' => 'PayPal'][strtolower($this->payment_method)] ?? ucfirst($this->payment_method);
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