<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Ability
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $requiredAbility
     * @return mixed
     */
    public function handle(Request $request, Closure $next, $requiredAbility)
    {
        $user = $request->user() ?? auth('api')->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $abilities = $user->allRoleAbilities() ?? [];

        // Allow super admin (* ability)
        if (in_array('*', $abilities)) {
            return $next($request);
        }

        if (in_array($requiredAbility, $abilities)) {
            return $next($request);
        }

        return response()->json(['message' => "Forbidden (requires $requiredAbility ability)"], 403);
    }
}