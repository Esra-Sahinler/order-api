<?php

namespace App\States;
use App\Models\Order;

class CompletedState implements OrderStateInterface
{
    public function reserveStock(Order $order): void
    {
        throw new \LogicException('Tamamlanmış sipariş için stok rezerve edilemez.');
    }

    public function initiatePayment(Order $order): void
    {
        throw new \LogicException('Tamamlanmış sipariş için ödeme başlatılamaz.');
    }

    public function complete(Order $order): void
    {
        throw new \LogicException('Sipariş zaten tamamlandı.');
    }

    public function cancel(Order $order): void
    {
        throw new \LogicException('Tamamlanmış sipariş iptal edilemez.');
    }
}
