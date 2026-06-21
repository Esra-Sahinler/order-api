<?php

namespace App\Payment;
use App\Models\Payment;

interface PaymentAdapterInterface
{
    public function charge(Payment $payment): PaymentResult;
    public function refund(Payment $payment): PaymentResult;
}
