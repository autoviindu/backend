<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CheckDotmAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication required'
            ], 401);
        }

        // Admin and superadmin always have access
        if ($user->is_admin || in_array($user->primaryRole(), ['admin', 'superadmin'])) {
            return $next($request);
        }

        $userAbilities = $user->allRoleAbilities() ?? [];
        $userRole = $user->primaryRole();

        // Check if user has DOTM access
        $hasDotmAccess = $this->checkDotmAccess($userRole, $userAbilities);

        if (!$hasDotmAccess) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to access DOTM services.'
            ], 403);
        }

        return $next($request);
    }

    /**
     * Check if user has DOTM access based on role and abilities
     */
    private function checkDotmAccess(string $userRole = null, array $userAbilities = []): bool
    {
        // Superadmin and Admin have full DOTM access
        if (in_array($userRole, ['superadmin', 'admin']) || in_array('*', $userAbilities)) {
            return true;
        }

        // Staff role has DOTM access
        if ($userRole === 'staff' || in_array('dotm:manage', $userAbilities)) {
            return true;
        }

        // Moderator needs staff ability to access DOTM
        if ($userRole === 'moderator' && in_array('dotm:manage', $userAbilities)) {
            return true;
        }

        return false;
    }
}