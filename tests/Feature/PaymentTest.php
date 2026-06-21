<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_askida_kalan_odeme_toparlanir(): void
    {
        $order = Order::create([
            'customer_id'     => 'test_customer',
            'status'          => 'paying',
            'total_amount'    => 50,
            'idempotency_key' => 'stale-test-key',
        ]);

        $payment = Payment::create([
            'order_id'        => $order->id,
            'idempotency_key' => 'stale-payment-key',
            'status'          => 'pending',
            'amount'          => 50,
            'provider'        => 'mock',
            'attempts'        => 1,
        ]);

        $payment->updated_at = now()->subMinutes(10);
        $payment->save();

        $this->artisan('payments:check-stale')
            ->expectsOutputToContain('Bulunan askıda kalmış ödeme sayısı: 1')
            ->assertExitCode(0);

        $this->assertDatabaseHas('payments', [
            'id'     => $payment->id,
            'status' => 'failed',
        ]);

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'payment_failed',
        ]);
    }

    public function test_yeni_odeme_toparlanmaz(): void
    {
        $order = Order::create([
            'customer_id'     => 'test_customer',
            'status'          => 'paying',
            'total_amount'    => 50,
            'idempotency_key' => 'fresh-test-key',
        ]);

        $payment = Payment::create([
            'order_id'        => $order->id,
            'idempotency_key' => 'fresh-payment-key',
            'status'          => 'pending',
            'amount'          => 50,
            'provider'        => 'mock',
            'attempts'        => 1,
        ]);

        $this->artisan('payments:check-stale')
            ->expectsOutputToContain('Bulunan askıda kalmış ödeme sayısı: 0');

        $this->assertDatabaseHas('payments', [
            'id'     => $payment->id,
            'status' => 'pending',
        ]);
    }
}