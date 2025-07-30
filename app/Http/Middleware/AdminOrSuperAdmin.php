<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminOrSuperAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user() ?? auth('api')->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Only allow if user's primary role is 'admin' or 'superadmin'
        $role = strtolower($user->primaryRole() ?? '');

        if (in_array($role, ['admin', 'superadmin'])) {
            return $next($request);
        }

        return response()->json(['message' => 'Forbidden (only admin/superadmin allowed)'], 403);
    }
}