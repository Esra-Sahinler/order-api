<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\States\OrderStateInterface;
use App\States\PendingState;
use App\States\StockReservedState;
use App\States\PayingState;
use App\States\CompletedState;
use App\States\CancelledState;
use App\States\PaymentFailedState;

class Order extends Model
{
    protected $fillable = [
        'customer_id',
        'status',
        'total_amount',
        'idempotency_key',
        'locked_at',
    ];

    protected $casts = [
        'locked_at' => 'datetime',
        'total_amount' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function stockReservations(): HasMany
    {
        return $this->hasMany(StockReservation::class);
    }

    public function stateLogs(): HasMany
    {
        return $this->hasMany(OrderStateLog::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isPayable(): bool
    {
        return in_array($this->status, ['stock_reserved', 'payment_failed']);
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, ['pending', 'stock_reserved', 'payment_failed']);
    }

    public function getState(): OrderStateInterface
    {
        return match($this->status) {
            'pending'        => new PendingState(),
            'stock_reserved' => new StockReservedState(),
            'paying'         => new PayingState(),
            'completed'      => new CompletedState(),
            'cancelled'      => new CancelledState(),
            'payment_failed'  => new PaymentFailedState(),
            default          => throw new \LogicException("Geçersiz sipariş durumu: {$this->status}")
        };
    }

    public function reserveStock(): void
    {
        $this->getState()->reserveStock($this);
    }

    public function initiatePayment(): void
    {
        $this->getState()->initiatePayment($this);
    }

    public function complete(): void
    {
        $this->getState()->complete($this);
    }

    public function cancel(): void
    {
        $this->getState()->cancel($this);
    }
}
