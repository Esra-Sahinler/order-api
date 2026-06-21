<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Payment\PaymentAdapterInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function __construct(
        private readonly PaymentAdapterInterface $paymentAdapter,
        private readonly OrderService $orderService,
    ) {}

    public function initiatePayment(Order $order, string $idempotencyKey): Payment
    {
        return DB::transaction(function () use ($order, $idempotencyKey) {
            $existingPayment = Payment::where('order_id', $order->id)->first();

            if ($existingPayment) {
                Log::info('Mevcut ödeme kaydı bulundu', [
                    'order_id'   => $order->id,
                    'payment_id' => $existingPayment->id,
                ]);
                return $existingPayment;
            }

            $payment = Payment::create([
                'order_id'        => $order->id,
                'idempotency_key' => $idempotencyKey,
                'status'          => 'pending',
                'amount'          => $order->total_amount,
                'provider'        => 'mock',
                'attempts'        => 0,
            ]);

            $previousStatus = $order->status;
            $order->initiatePayment();
            $this->orderService->logStateChange($order, $previousStatus, 'paying', 'customer');

            return $payment;
        });
    }

    public function processPayment(Payment $payment): void
    {
        $order = $payment->order;

        try {
            $payment->increment('attempts');
            $payment->last_attempt_at = now();
            $payment->save();

            $result = $this->paymentAdapter->charge($payment);

            if ($result->success) {
                $payment->status = 'completed';
                $payment->provider_response = json_encode($result->providerResponse);
                $payment->save();

                $previousStatus = $order->status;
                $order->complete();
                $this->orderService->logStateChange($order, $previousStatus, 'completed', 'system');

                Log::info('Ödeme tamamlandı', [
                    'order_id'   => $order->id,
                    'payment_id' => $payment->id,
                ]);
            } else {
                $this->handleFailure($payment, $order, $result->errorMessage);
            }
        } catch (\Exception $e) {
            $this->handleFailure($payment, $order, $e->getMessage());
        }
    }

    private function handleFailure(Payment $payment, Order $order, ?string $errorMessage): void
    {
        $payment->status = 'failed';
        $payment->save();

        $previousStatus = $order->status;
        $order->status = 'payment_failed';
        $order->save();

        $this->orderService->releaseStock($order);
        $this->orderService->logStateChange(
            $order,
            $previousStatus,
            'payment_failed',
            'system',
            ['error' => $errorMessage]
        );

        Log::warning('Ödeme başarısız', [
            'order_id'   => $order->id,
            'payment_id' => $payment->id,
            'error'      => $errorMessage,
        ]);
    }
}
