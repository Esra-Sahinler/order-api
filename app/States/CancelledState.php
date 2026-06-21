<?php

namespace App\States;
use App\Models\Order;

class CancelledState implements OrderStateInterface
{
    public function reserveStock(Order $order): void
    {
        throw new \LogicException('İptal edilmiş sipariş için stok rezerve edilemez.');
    }

    public function initiatePayment(Order $order): void
    {
        throw new \LogicException('İptal edilmiş sipariş için ödeme başlatılamaz.');
    }

    public function complete(Order $order): void
    {
        throw new \LogicException('İptal edilmiş sipariş tamamlanamaz.');
    }

    public function cancel(Order $order): void
    {
        throw new \LogicException('Sipariş zaten iptal edildi.');
    }
}
