<?php

namespace App\States;
use App\Models\Order;

class PaymentFailedState implements OrderStateInterface
{
    public function reserveStock(Order $order): void
    {
        throw new \LogicException('Başarısız ödemede stok rezerve edilemez.');
    }

    public function initiatePayment(Order $order): void
    {
        $order->status = 'paying';
        $order->save();
    }

    public function complete(Order $order): void
    {
        throw new \LogicException('Başarısız ödeme tamamlanamaz.');
    }

    public function cancel(Order $order): void
    {
        $order->status = 'cancelled';
        $order->save();
    }
}
