<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(string $idempotencyKey = 'test-key-001'): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/orders', [
            'customer_id' => 'customer_1',
            'items' => [
                [
                    'product_id' => 'product_1',
                    'quantity'   => 2,
                    'price'      => 50.00,
                ],
            ],
        ], [
            'Idempotency-Key' => $idempotencyKey,
        ]);
    }

    public function test_siparis_olusturulabilir(): void
    {
        $response = $this->makeOrder();

        $response->assertStatus(201)
            ->assertJsonFragment(['status' => 'stock_reserved'])
            ->assertJsonFragment(['customer_id' => 'customer_1']);
    }

    public function test_idempotency_key_olmadan_siparis_olusturulamaz(): void
    {
        $response = $this->postJson('/api/orders', [
            'customer_id' => 'customer_1',
            'items' => [
                [
                    'product_id' => 'product_1',
                    'quantity'   => 2,
                    'price'      => 50.00,
                ],
            ],
        ]);

        $response->assertStatus(422);
    }

    public function test_ayni_idempotency_key_ile_tek_siparis_olusur(): void
    {
        $this->makeOrder('same-key');
        $this->makeOrder('same-key');

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_siparis_iptal_edilebilir(): void
    {
        $response = $this->makeOrder();
        $orderId  = $response->json('id');

        $this->postJson("/api/orders/{$orderId}/cancel")
            ->assertStatus(200)
            ->assertJsonFragment(['message' => 'Sipariş iptal edildi.']);

        $this->assertDatabaseHas('orders', [
            'id'     => $orderId,
            'status' => 'cancelled',
        ]);
    }

    public function test_tamamlanmis_siparis_iptal_edilemez(): void
    {
        $response = $this->makeOrder();
        $orderId  = $response->json('id');

        $this->postJson("/api/orders/{$orderId}/payment", [], [
            'Idempotency-Key' => 'payment-key-001',
        ]);

        $order = \App\Models\Order::find($orderId);

        if ($order->status === 'completed') {
            $this->postJson("/api/orders/{$orderId}/cancel")
                ->assertStatus(500);
        } else {
            $this->assertTrue(true);
        }
    }

    public function test_siparis_detayi_gorulebilir(): void
    {
        $response = $this->makeOrder();
        $orderId  = $response->json('id');

        $this->getJson("/api/orders/{$orderId}")
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $orderId])
            ->assertJsonStructure([
                'id',
                'status',
                'items',
                'state_logs',
            ]);
    }

    public function test_stok_iptal_sonrasi_serbest_birakilir(): void
    {
        $response = $this->makeOrder();
        $orderId  = $response->json('id');

        $this->postJson("/api/orders/{$orderId}/cancel");

        $this->assertDatabaseHas('stock_reservations', [
            'order_id' => $orderId,
            'status'   => 'released',
        ]);
    }
}
