<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{

    public function index(Request $request)
    {
        $tenant = app('tenant');

        $orders = Order::where('tenant_id', $tenant->id)
            ->with(['customer', 'items'])
            ->latest()
            ->paginate(20);

        return response()->json($orders);
    }

    public function store(Request $request)
    {
        $tenant = app('tenant');

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'status' => 'required|in:pending,paid,cancelled',
            'total' => 'required|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);


        $today = now()->format('Ymd');

        $lastOrder = Order::where('tenant_id', $tenant->id)
            ->whereDate('created_at', now())
            ->latest('id')
            ->first();

        $sequence = $lastOrder
            ? str_pad((int) substr($lastOrder->order_number, -5) + 1, 5, '0', STR_PAD_LEFT)
            : '00001';

        $orderNumber = "ORD-{$tenant->id}-{$today}-{$sequence}";

        $order = Order::create([
            'tenant_id' => $tenant->id,
            'user_id' => $request->user()->id ?? null,
            'customer_id' => $validated['customer_id'],
            'status' => $validated['status'],
            'total' => $validated['total'],
            'order_number' => $orderNumber,
        ]);

        foreach ($validated['items'] as $item) {
            $order->items()->create($item);
        }

        return response()->json([
            'message' => 'Order created successfully',
            'order' => $order->load('items'),
        ], 201);
    }


    public function show($id)
    {
        $tenant = app('tenant');

        $order = Order::where('tenant_id', $tenant->id)
            ->with(['customer', 'items'])
            ->findOrFail($id);

        return response()->json($order);
    }

    public function update(Request $request, $id)
    {
        $tenant = app('tenant');

        $order = Order::where('tenant_id', $tenant->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'status' => 'sometimes|in:pending,paid,cancelled',
            'total' => 'sometimes|numeric|min:0',
        ]);

        if (
            isset($validated['status']) &&
            $validated['status'] === 'paid'
        ) {
            $validated['paid_at'] = now();
        }

        $order->update($validated);

        return response()->json([
            'message' => 'Order updated successfully',
            'order' => $order,
        ]);
    }


    // Soft delete an order

    public function destroy($id)
    {
        $tenant = app('tenant');

        $order = Order::where('tenant_id', $tenant->id)
            ->findOrFail($id);

        $order->delete();

        return response()->json([
            'message' => 'Order deleted successfully',
        ]);
    }
}

