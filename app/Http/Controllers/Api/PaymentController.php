<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    public function store(Request $request, string $orderId): JsonResponse
    {
        $order = Order::findOrFail($orderId);

        if (!$order->isPayable()) {
            return response()->json([
                'message' => 'Sipariş ödeme için uygun değil.',
                'status'  => $order->status,
            ], 422);
        }

        $idempotencyKey = $request->header('Idempotency-Key');

        $payment = $this->paymentService->initiatePayment($order, $idempotencyKey);

        $this->paymentService->processPayment($payment);

        $payment->refresh();

        return response()->json([
            'payment_id' => $payment->id,
            'status'     => $payment->status,
            'order_status' => $order->fresh()->status,
        ]);
    }
}
