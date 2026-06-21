<?php

namespace App\States;
use App\Models\Order;

interface OrderStateInterface
{
    public function reserveStock(Order $order): void;
    public function initiatePayment(Order $order): void;
    public function complete(Order $order): void;
    public function cancel(Order $order): void;
}
