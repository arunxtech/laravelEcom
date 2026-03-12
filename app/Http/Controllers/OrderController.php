<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::with('items.product')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json($orders);
    }

    public function show(int $id, Request $request)
    {
        $order = Order::with('items.product')
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json($order);
    }

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $userId = $request->user()->id;

        $order = DB::transaction(function () use ($data, $userId) {
            $total = 0;
            $items = [];

            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $qty = $item['quantity'];

                if ($product->stock < $qty) {
                    abort(422, "Insufficient stock for {$product->name}");
                }

                $line = $product->price * $qty;
                $total += $line;

                $items[] = [
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'price' => $product->price,
                ];

                $product->decrement('stock', $qty);
            }

            $order = Order::create([
                'user_id' => $userId,
                'status' => 'pending',
                'total' => $total,
            ]);

            foreach ($items as $i) {
                OrderItem::create($i + ['order_id' => $order->id]);
            }

            return $order->load('items.product');
        });

        return response()->json($order, 201);
    }
}

