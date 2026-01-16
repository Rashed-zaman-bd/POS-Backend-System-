<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{

    public function index()
    {
        $tenantId = app('tenant')->id;

        $users = User::where('tenant_id', $tenantId)->latest()->get();

        return response()->json([
            'message' => 'Users fetched successfully',
            'data' => $users,
        ]);
    }

    public function store(Request $request)
    {
        $tenantId = app('tenant')->id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                Rule::unique('users')->where(function ($query) use ($tenantId) {
                    $query->where('tenant_id', $tenantId);
                }),
            ],
            'password' => 'required|min:6',
            'role' => 'sometimes|in:owner,staff',
        ]);

        $validated['tenant_id'] = $tenantId;
        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        return response()->json([
            'message' => 'User created successfully',
            'data' => $user,
        ], 201);
    }

    public function show(User $user)
    {
        $this->authorizeTenant($user);

        return response()->json([
            'data' => $user,
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeTenant($user);

        $tenantId = app('tenant')->id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                Rule::unique('users')
                    ->where(fn($query) => $query->where('tenant_id', $tenantId))
                    ->ignore($user->id),
            ],
            'role' => 'sometimes|in:owner,staff',
            'password' => 'nullable|min:6',
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'User updated successfully',
            'data' => $user,
        ]);
    }

    public function destroy(User $user)
    {
        $this->authorizeTenant($user);

        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully',
        ]);
    }

    private function authorizeTenant(User $user): void
    {
        if ($user->tenant_id !== app('tenant')->id) {
            abort(403, 'Unauthorized tenant access');
        }
    }
}
