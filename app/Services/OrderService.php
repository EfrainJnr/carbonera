<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function createOrder(array $data)
    {
        return DB::transaction(function () use ($data) {

            return Order::create([
                'order_number' => $this->generateOrderNumber(),
                'type' => $data['type'],
                'status' => 'CREATED',
                'created_by' => $data['user_id'],
                'subtotal' => 0,
                'total' => 0,
            ]);
        });
    }

    public function addItem(int $orderId, int $productId, int $quantity, ?string $notes = null)
    {
        return DB::transaction(function () use ($orderId, $productId, $quantity, $notes) {

            $order = Order::findOrFail($orderId);

            // Regla de negocio
            if ($order->status === 'CLOSED') {
                throw new \Exception("No puedes modificar un pedido cerrado");
            }

            $product = Product::findOrFail($productId);

            $totalPrice = $product->price * $quantity;

            $item = OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $product->price,
                'total_price' => $totalPrice,
                'notes' => $notes,
                'status' => 'PENDING'
            ]);

            $this->recalculateOrder($order);

            return $item;
        });
    }

    private function generateOrderNumber()
    {
        return 'ORD-' . now()->format('YmdHis');
    }
    
    private function recalculateOrder(Order $order)
    {
        $subtotal = $order->items()->sum('total_price');

        $order->update([
            'subtotal' => $subtotal,
            'total' => $subtotal + $order->tip
        ]);
    }
}