<?php

namespace App\Payment;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;

class MockPaymentAdapter implements PaymentAdapterInterface
{
    public function charge(Payment $payment): PaymentResult
    {
        Log::info('Mock ödeme başlatıldı', [
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'provider' => $payment->provider,
        ]);

        // Gerçek hayatı taklit etmek için random senaryo
        $scenario = $this->getScenario();

        return match($scenario) {
            'success' => $this->handleSuccess($payment),
            'failure' => $this->handleFailure($payment),
            'timeout' => $this->handleTimeout($payment),
        };
    }

    public function refund(Payment $payment): PaymentResult
    {
        Log::info('Mock iade başlatıldı', [
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
        ]);

        return PaymentResult::success(['refund_id' => 'mock_refund_' . $payment->id]);
    }

    private function getScenario(): string
    {
        $random = rand(1, 10);

        return match(true) {
            $random <= 7 => 'success',  // %70 başarı
            $random <= 9 => 'failure',  // %20 başarısızlık
            default      => 'timeout',  // %10 timeout
        };
    }

    private function handleSuccess(Payment $payment): PaymentResult
    {
        Log::info('Mock ödeme başarılı', ['payment_id' => $payment->id]);

        return PaymentResult::success([
            'transaction_id' => 'mock_txn_' . uniqid(),
            'paid_at' => now()->toISOString(),
        ]);
    }

    private function handleFailure(Payment $payment): PaymentResult
    {
        Log::warning('Mock ödeme başarısız', ['payment_id' => $payment->id]);

        return PaymentResult::failure(
            errorMessage: 'Kart bilgileri geçersiz.',
            providerResponse: ['error_code' => 'INVALID_CARD']
        );
    }

    private function handleTimeout(Payment $payment): PaymentResult
    {
        Log::error('Mock ödeme timeout', ['payment_id' => $payment->id]);

        sleep(1); // Timeout'u simüle et

        return PaymentResult::timeout();
    }
}
