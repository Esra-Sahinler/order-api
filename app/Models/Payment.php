<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'idempotency_key',
        'status',
        'amount',
        'provider',
        'provider_response',
        'attempts',
        'last_attempt_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'attempts' => 'integer',
        'last_attempt_at' => 'datetime',
    ];

    protected $hidden = [
        'provider_response',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function isRetryable(): bool
    {
        return $this->status === 'failed' && $this->attempts < 3;
    }
}
