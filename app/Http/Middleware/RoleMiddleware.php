<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  string|array  $roles  Allowed roles (e.g. 'admin' or ['admin', 'user'])
     */
    public function handle(Request $request, Closure $next, string ...$roles): JsonResponse|\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            if (! $user) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Unauthorized. Token invalid.',
                ], 401);
            }

            if (! in_array($user->role, $roles, true)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Forbidden. Insufficient permissions.',
                    'required_role' => $roles,
                    'your_role'     => $user->role,
                ], 403);
            }

            return $next($request);

        } catch (JWTException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized. ' . $e->getMessage(),
            ], 401);
        }
    }
}
