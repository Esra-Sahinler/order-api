<?php

namespace App\States;
use App\Models\Order;

class StockReservedState implements OrderStateInterface
{
    public function reserveStock(Order $order): void
    {
        throw new \LogicException('Stok zaten rezerve edildi.');
    }

    public function initiatePayment(Order $order): void
    {
        $order->status = 'paying';
        $order->save();
    }

    public function complete(Order $order): void
    {
        throw new \LogicException('Ödeme yapılmadan sipariş tamamlanamaz.');
    }

    public function cancel(Order $order): void
    {
        $order->status = 'cancelled';
        $order->save();
    }
}
