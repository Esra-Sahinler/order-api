<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStateLog;
use App\Models\StockReservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OrderService
{
    public function createOrder(string $customerId, array $items, string $idempotencyKey): Order
    {
        return DB::transaction(function () use ($customerId, $items, $idempotencyKey) {
            $totalAmount = collect($items)->sum(fn($item) => $item['price'] * $item['quantity']);

            $order = Order::create([
                'customer_id'     => $customerId,
                'status'          => 'pending',
                'total_amount'    => $totalAmount,
                'idempotency_key' => $idempotencyKey,
            ]);

            foreach ($items as $item) {
                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity'   => $item['quantity'],
                    'price'      => $item['price'],
                ]);
            }

            $this->logStateChange($order, null, 'pending', 'customer');

            Log::info('Sipariş oluşturuldu', [
                'order_id'    => $order->id,
                'customer_id' => $customerId,
                'total'       => $totalAmount,
            ]);

            return $order;
        });
    }

    public function reserveStock(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                StockReservation::create([
                    'order_id'   => $order->id,
                    'product_id' => $item->product_id,
                    'quantity'   => $item->quantity,
                    'status'     => 'reserved',
                    'expires_at' => now()->addMinutes(30),
                ]);
            }

            $previousStatus = $order->status;
            $order->reserveStock();
            $this->logStateChange($order, $previousStatus, 'stock_reserved', 'system');

            Log::info('Stok rezerve edildi', ['order_id' => $order->id]);
        });
    }

    public function cancelOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            if (!$order->isCancellable()) {
                throw new \LogicException('Bu sipariş iptal edilemez.');
            }

            $this->releaseStock($order);

            $previousStatus = $order->status;
            $order->cancel();
            $this->logStateChange($order, $previousStatus, 'cancelled', 'customer');

            Log::info('Sipariş iptal edildi', ['order_id' => $order->id]);
        });
    }

    public function releaseStock(Order $order): void
    {
        $order->stockReservations()
            ->where('status', 'reserved')
            ->update(['status' => 'released']);

        Log::info('Stok serbest bırakıldı', ['order_id' => $order->id]);
    }

    public function logStateChange(Order $order, ?string $fromState, string $toState, string $triggeredBy, array $metadata = []): void
    {
        OrderStateLog::create([
            'order_id'     => $order->id,
            'from_state'   => $fromState,
            'to_state'     => $toState,
            'triggered_by' => $triggeredBy,
            'metadata'     => $metadata,
        ]);
    }
}
