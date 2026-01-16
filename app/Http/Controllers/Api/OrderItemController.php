<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;

class OrderItemController extends Controller
{

    // List items of a specific order (tenant safe)

    public function index($orderId)
    {
        $tenant = app('tenant');

        $order = Order::where('tenant_id', $tenant->id)
            ->findOrFail($orderId);

        $items = $order->items()->with('product')->get();

        return response()->json([
            'message' => 'Order items fetched successfully',
            'data' => $items,
        ]);
    }


    // Add item to an order

    public function store(Request $request, $orderId)
    {
        $tenant = app('tenant');

        $order = Order::where('tenant_id', $tenant->id)
            ->findOrFail($orderId);

        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
        ]);

        $item = $order->items()->create($validated);

        return response()->json([
            'message' => 'Order item added successfully',
            'data' => $item->load('product'),
        ], 201);
    }


    // Update an order item

    public function update(Request $request, $orderId, $itemId)
    {
        $tenant = app('tenant');

        $order = Order::where('tenant_id', $tenant->id)
            ->findOrFail($orderId);

        $item = $order->items()->where('id', $itemId)->firstOrFail();

        $validated = $request->validate([
            'quantity' => 'sometimes|integer|min:1',
            'price' => 'sometimes|numeric|min:0',
        ]);

        $item->update($validated);

        return response()->json([
            'message' => 'Order item updated successfully',
            'data' => $item,
        ]);
    }

    // Remove an item from an order
    public function destroy($orderId, $itemId)
    {
        $tenant = app('tenant');

        $order = Order::where('tenant_id', $tenant->id)
            ->findOrFail($orderId);

        $item = $order->items()->where('id', $itemId)->firstOrFail();

        $item->delete();

        return response()->json([
            'message' => 'Order item deleted successfully',
        ]);
    }
}

