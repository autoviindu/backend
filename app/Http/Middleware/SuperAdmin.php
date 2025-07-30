<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SuperAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user() ?? auth('api')->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $role = strtolower($user->primaryRole() ?? '');

        if (in_array($role, ['superadmin'])) {
            return $next($request);
        }

        return response()->json(['message' => 'Forbidden (only admin/superadmin allowed)'], 403);
    }
}