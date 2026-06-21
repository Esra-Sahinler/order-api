<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id'          => 'required|string',
            'items'                => 'required|array|min:1',
            'items.*.product_id'   => 'required|string',
            'items.*.quantity'     => 'required|integer|min:1',
            'items.*.price'        => 'required|numeric|min:0',
        ]);

        $idempotencyKey = $request->header('Idempotency-Key');

        $existingOrder = Order::where('idempotency_key', $idempotencyKey)->first();

        if ($existingOrder) {
            return response()->json($existingOrder->load('items'), 200);
        }

        $order = $this->orderService->createOrder(
            customerId:     $validated['customer_id'],
            items:          $validated['items'],
            idempotencyKey: $idempotencyKey,
        );

        $this->orderService->reserveStock($order);

        return response()->json($order->load('items'), 201);
    }

    public function show(string $id): JsonResponse
    {
        $order = Order::with(['items', 'payment', 'stateLogs'])->findOrFail($id);

        return response()->json($order);
    }

    public function cancel(string $id): JsonResponse
    {
        $order = Order::findOrFail($id);

        $this->orderService->cancelOrder($order);

        return response()->json(['message' => 'Sipariş iptal edildi.']);
    }
}
