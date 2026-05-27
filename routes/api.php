<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| User Auth Microservice — API Routes
|--------------------------------------------------------------------------
|
| Auth routes (public):
|   POST /api/auth/register     - Register new user (role always = 'user')
|   POST /api/auth/login        - Login, returns JWT token
|
| Auth routes (protected - requires valid JWT):
|   POST /api/auth/logout       - Invalidate JWT token
|   POST /api/auth/refresh      - Refresh JWT token
|   GET  /api/auth/me           - Get current authenticated user
|
| User CRUD routes:
|   GET    /api/users           - List all users      (admin only)
|   POST   /api/users           - Create user         (admin only)
|   GET    /api/users/{id}      - Show user           (admin: any, user: own)
|   PUT    /api/users/{id}      - Update user         (admin: any+role, user: own)
|   DELETE /api/users/{id}      - Delete user         (admin only)
|
*/

// -----------------------------------------------------------------------
// Public Auth Routes (no JWT required)
// -----------------------------------------------------------------------
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
});

// -----------------------------------------------------------------------
// Protected Auth Routes (JWT required)
// -----------------------------------------------------------------------
Route::prefix('auth')->middleware(['auth:api'])->group(function () {
    Route::post('/logout',  [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::get('/me',       [AuthController::class, 'me']);
});

// -----------------------------------------------------------------------
// User CRUD Routes (JWT required)
// -----------------------------------------------------------------------
Route::middleware(['auth:api'])->group(function () {

    // Admin-only routes
    Route::middleware(['role:admin'])->group(function () {
        Route::get('/users',          [UserController::class, 'index']);
        Route::post('/users',         [UserController::class, 'store']);
        Route::delete('/users/{id}',  [UserController::class, 'destroy']);
    });

    // Admin or User (controller handles own-profile restriction)
    Route::get('/users/{id}',    [UserController::class, 'show']);
    Route::put('/users/{id}',    [UserController::class, 'update']);
    Route::patch('/users/{id}',  [UserController::class, 'update']);
});

// -----------------------------------------------------------------------
// Health Check
// -----------------------------------------------------------------------
Route::get('/health', function () {
    return response()->json([
        'status'  => 'ok',
        'service' => 'user-auth-service',
        'version' => '1.0.0',
        'time'    => now()->toIso8601String(),
    ]);
});
