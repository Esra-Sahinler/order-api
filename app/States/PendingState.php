<?php

namespace App\States;
use App\Models\Order;

class PendingState implements OrderStateInterface
{
    public function reserveStock(Order $order): void
    {
        $order->status = 'stock_reserved';
        $order->save();
    }

    public function initiatePayment(Order $order): void
    {
        throw new \LogicException('Stok rezerve edilmeden ödeme başlatılamaz.');
    }

    public function complete(Order $order): void
    {
        throw new \LogicException('Bekleyen sipariş tamamlanamaz.');
    }

    public function cancel(Order $order): void
    {
        $order->status = 'cancelled';
        $order->save();
    }
}
