<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    /**
     * Display a listing of all users.
     * Admin only.
     */
    public function index(): JsonResponse
    {
        $users = User::select('id', 'username', 'name', 'role', 'created_at', 'updated_at')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data'   => ['users' => $users, 'total' => $users->count()],
        ]);
    }

    /**
     * Display a specific user.
     * Admin can see any user. User can only see themselves.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $authUser = auth()->user();

        // If not admin, can only view own profile
        if ($authUser->role !== 'admin' && $authUser->id !== $id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Forbidden. You can only view your own profile.',
            ], 403);
        }

        $user = User::select('id', 'username', 'name', 'role', 'created_at', 'updated_at')
            ->find($id);

        if (! $user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'User not found',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => ['user' => $user],
        ]);
    }

    /**
     * Create a new user.
     * Admin only — can assign role.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|max:50|unique:users,username|alpha_dash',
            'name'     => 'required|string|max:100',
            'password' => 'required|string|min:6|confirmed',
            'role'     => 'sometimes|in:admin,user',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = User::create([
            'username' => $request->username,
            'name'     => $request->name,
            'password' => Hash::make($request->password),
            'role'     => $request->role ?? 'user',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'User created successfully',
            'data'    => [
                'user' => [
                    'id'         => $user->id,
                    'username'   => $user->username,
                    'name'       => $user->name,
                    'role'       => $user->role,
                    'created_at' => $user->created_at,
                ],
            ],
        ], 201);
    }

    /**
     * Update an existing user.
     * Admin can update any user and change role.
     * User can only update their own profile (no role change).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $authUser = auth()->user();

        if ($authUser->role !== 'admin' && $authUser->id !== $id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Forbidden. You can only update your own profile.',
            ], 403);
        }

        $user = User::find($id);

        if (! $user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'User not found',
            ], 404);
        }

        $rules = [
            'name'     => 'sometimes|string|max:100',
            'username' => 'sometimes|string|max:50|alpha_dash|unique:users,username,' . $id,
            'password' => 'sometimes|string|min:6|confirmed',
        ];

        // Only admin can change role
        if ($authUser->role === 'admin') {
            $rules['role'] = 'sometimes|in:admin,user';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $updateData = $request->only(['username', 'name', 'role']);

        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        // Non-admin cannot update role
        if ($authUser->role !== 'admin') {
            unset($updateData['role']);
        }

        $user->update($updateData);

        return response()->json([
            'status'  => 'success',
            'message' => 'User updated successfully',
            'data'    => [
                'user' => [
                    'id'         => $user->id,
                    'username'   => $user->username,
                    'name'       => $user->name,
                    'role'       => $user->role,
                    'updated_at' => $user->updated_at,
                ],
            ],
        ]);
    }

    /**
     * Delete a user.
     * Admin only.
     */
    public function destroy(int $id): JsonResponse
    {
        $authUser = auth()->user();

        // Prevent admin from deleting themselves
        if ($authUser->id === $id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'You cannot delete your own account.',
            ], 403);
        }

        $user = User::find($id);

        if (! $user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'User not found',
            ], 404);
        }

        $user->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'User deleted successfully',
        ]);
    }
}
