<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;

class ProductController extends Controller
{


    public function index()
    {
        $tenantId = app('tenant')->id;

        $products = Product::where('tenant_id', $tenantId)->latest()->get();

        return response()->json([
            'message' => 'Products fetched successfully',
            'data' => $products,
        ]);
    }


    public function store(Request $request)
    {
        $this->checkOwner();

        $tenantId = app('tenant')->id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => [
                'required',
                Rule::unique('products')->where(fn($q) => $q->where('tenant_id', $tenantId)),
            ],
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:0',
        ]);

        $validated['tenant_id'] = $tenantId;

        $product = Product::create($validated);

        return response()->json([
            'message' => 'Product created successfully',
            'data' => $product,
        ], 201);
    }

    public function show(Product $product)
    {
        $this->authorizeTenant($product);

        return response()->json([
            'data' => $product,
        ]);
    }


    public function update(Request $request, Product $product)
    {
        $this->checkOwner();
        $this->authorizeTenant($product);

        $tenantId = app('tenant')->id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => [
                'required',
                Rule::unique('products')->where(fn($q) => $q->where('tenant_id', $tenantId))->ignore($product->id),
            ],
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:0',
        ]);

        $product->update($validated);

        return response()->json([
            'message' => 'Product updated successfully',
            'data' => $product,
        ]);
    }


    public function destroy(Product $product)
    {
        $this->checkOwner();
        $this->authorizeTenant($product);

        $product->delete();

        return response()->json([
            'message' => 'Product deleted successfully',
        ]);
    }

    private function checkOwner()
    {
        $user = auth()->User();
        if ($user->role !== 'owner') {
            abort(403, 'Only owner can perform this action');
        }
    }

    private function authorizeTenant(Product $product)
    {
        if ($product->tenant_id !== app('tenant')->id) {
            abort(403, 'Unauthorized tenant access');
        }
    }
}
