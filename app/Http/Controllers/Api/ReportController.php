<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class ReportController extends Controller
{

    // Daily Sales Summary

    public function dailySales(Request $request)
    {
        $tenantId = app('tenant')->id;

        $date = $request->input('date', now()->toDateString());

        $summary = Order::where('tenant_id', $tenantId)
            ->whereDate('created_at', $date)
            ->where('status', 'paid')
            ->selectRaw('
                COUNT(id) as total_orders,
                SUM(total) as total_sales
            ')
            ->first();

        return response()->json([
            'date' => $date,
            'total_orders' => $summary->total_orders ?? 0,
            'total_sales' => $summary->total_sales ?? 0,
        ]);
    }


    //  Top 5 Selling Products (Date Range)

    public function topSellingProducts(Request $request)
    {
        $tenantId = app('tenant')->id;

        $validated = $request->validate([
            'from' => 'required|date',
            'to' => 'required|date|after_or_equal:from',
        ]);

        $products = OrderItem::join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.tenant_id', $tenantId)
            ->where('orders.status', 'paid')
            ->whereBetween('orders.created_at', [
                $validated['from'],
                $validated['to'],
            ])
            ->groupBy('products.id', 'products.name')
            ->select(
                'products.id',
                'products.name',
                DB::raw('SUM(order_items.quantity) as total_sold'),
                DB::raw('SUM(order_items.quantity * order_items.price) as revenue')
            )
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        return response()->json([
            'from' => $validated['from'],
            'to' => $validated['to'],
            'data' => $products,
        ]);
    }


    // Low Stock Report

    public function lowStock(Request $request)
    {
        $tenantId = app('tenant')->id;
        $threshold = $request->input('threshold', 10);

        $products = Product::where('tenant_id', $tenantId)
            ->where('stock', '<=', $threshold)
            ->orderBy('stock')
            ->select('id', 'name', 'stock')
            ->get();

        return response()->json([
            'threshold' => $threshold,
            'data' => $products,
        ]);
    }


}
