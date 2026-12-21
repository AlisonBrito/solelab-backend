<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()
            ->orders()
            ->with('items.variant.product')
            ->latest()
            ->paginate(10);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, Order $order)
    {
        abort_if($order->user_id !== $request->user()->id, 403);

        $order->load('items.variant.product');

        return new OrderResource($order);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_variant_id' => 'required|integer|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $order = DB::transaction(function () use ($validated, $request) {
            $order = $request->user()->orders()->create([
                'status' => 'pending',
                'total' => 0,
            ]);

            $total = 0;

            foreach ($validated['items'] as $item) {
                $variant = ProductVariant::with('product')->findOrFail($item['product_variant_id']);

                // Confere e desconta num único UPDATE: só altera se ainda houver estoque.
                // Devolve 1 se descontou e 0 se não havia o suficiente.
                $stockWasReserved = ProductVariant::whereKey($variant->id)
                    ->where('stock', '>=', $item['quantity'])
                    ->decrement('stock', $item['quantity']);

                if ($stockWasReserved === 0) {
                    throw ValidationException::withMessages([
                        'items' => ["Estoque insuficiente para {$variant->product->name} (tamanho {$variant->size})."],
                    ]);
                }

                $price = $variant->product->price;

                $order->items()->create([
                    'product_variant_id' => $variant->id,
                    'quantity' => $item['quantity'],
                    'price' => $price,
                ]);

                $total += $price * $item['quantity'];
            }

            $order->update(['total' => round($total, 2)]);

            return $order;
        });

        $order->load('items.variant.product');

        return (new OrderResource($order))->response()->setStatusCode(201);
    }
}
