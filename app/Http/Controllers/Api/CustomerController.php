<?php

namespace App\Http\Controllers\Api;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function index()
    {
        $tenantId = app('tenant')->id;

        $customers = Customer::where('tenant_id', $tenantId)
            ->latest()
            ->get();

        return response()->json([
            'message' => 'Customers fetched successfully',
            'data' => $customers,
        ]);
    }

    public function register(Request $request)
    {
        $tenantId = app('tenant')->id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'nullable',
                'email',
                Rule::unique('customers')->where(
                    fn($q) => $q->where('tenant_id', $tenantId)
                ),
            ],
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
        ]);

        $validated['tenant_id'] = $tenantId;

        $customer = Customer::create($validated);

        return response()->json([
            'message' => 'Customer created successfully',
            'data' => $customer,
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $customer = Customer::where('email', $request->email)->first();

        if (!$customer || !Hash::check($request->password, $customer->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials'],
            ]);
        }

        $customer->tokens()->delete();

        $token = $customer->createToken('customer-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'user' => $customer,
        ]);
    }

    public function show(Customer $customer)
    {
        $this->authorizeTenant($customer);

        return response()->json([
            'data' => $customer,
        ]);
    }

    public function update(Request $request, Customer $customer)
    {
        $this->authorizeTenant($customer);
        $tenantId = app('tenant')->id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'nullable',
                'email',
                Rule::unique('customers')
                    ->where(fn($q) => $q->where('tenant_id', $tenantId))
                    ->ignore($customer->id),
            ],
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
        ]);

        $customer->update($validated);

        return response()->json([
            'message' => 'Customer updated successfully',
            'data' => $customer,
        ]);
    }

    public function destroy(Customer $customer)
    {
        $this->authorizeTenant($customer);

        $customer->delete();

        return response()->json([
            'message' => 'Customer deleted successfully',
        ]);
    }

    private function authorizeTenant(Customer $customer)
    {
        if ($customer->tenant_id !== app('tenant')->id) {
            abort(403, 'Unauthorized tenant access');
        }
    }
}
