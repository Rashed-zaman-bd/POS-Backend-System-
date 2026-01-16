<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TenantController extends Controller
{
    public function index()
    {
        return response()->json([
            'message' => 'Tenant list',
            'data' => Tenant::latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'domain' => 'required|string|max:255|unique:tenants,domain',
        ]);

        $tenant = Tenant::create($validated);

        return response()->json([
            'message' => 'Tenant created successfully',
            'data' => $tenant,
        ], 201);
    }

    public function show($id)
    {
        $tenant = Tenant::findOrFail($id);

        return response()->json([
            'data' => $tenant,
        ]);
    }

    public function update(Request $request, $id)
    {
        $tenant = Tenant::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'domain' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tenants', 'domain')->ignore($tenant->id),
            ],
        ]);

        $tenant->update($validated);

        return response()->json([
            'message' => 'Tenant updated successfully',
            'data' => $tenant,
        ]);
    }

    public function destroy($id)
    {
        Tenant::findOrFail($id)->delete();

        return response()->json([
            'message' => 'Tenant deleted successfully',
        ]);
    }
}
