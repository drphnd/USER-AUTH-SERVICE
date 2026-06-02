<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Override redirectTo so Laravel NEVER redirects to 'login' route.
     * Instead, always return null → triggers unauthenticated() which
     * returns a proper JSON 401 response for API consumers.
     */
    protected function redirectTo(Request $request): ?string
    {
        return null;
    }

    /**
     * Override unauthenticated to always return JSON 401.
     * This prevents "Route [login] not defined" exception entirely.
     */
    protected function unauthenticated($request, array $guards): void
    {
        abort(response()->json([
            'status'  => 'error',
            'message' => 'Unauthenticated. Please provide a valid Bearer token.',
        ], 401));
    }
}
