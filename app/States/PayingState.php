<?php

namespace App\States;
use App\Models\Order;

class PayingState implements OrderStateInterface
{
    public function reserveStock(Order $order): void
    {
        throw new \LogicException('Ödeme aşamasında stok rezerve edilemez.');
    }

    public function initiatePayment(Order $order): void
    {
        throw new \LogicException('Ödeme zaten başlatıldı.');
    }

    public function complete(Order $order): void
    {
        $order->status = 'completed';
        $order->save();
    }

    public function cancel(Order $order): void
    {
        $order->status = 'cancelled';
        $order->save();
    }
}
