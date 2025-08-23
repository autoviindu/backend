<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Validation\Rule;
use PragmaRX\Google2FA\Google2FA;
use Illuminate\Support\Facades\Cache;

class UserController extends Controller
{

    protected $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }
    public function index(Request $request)
    {
        try {
            \Log::info('UserController index called with params:', $request->all());
            
            // Cache key based on request parameters
            $cacheKey = 'users_index_' . md5(serialize($request->only([
                'search', 'role', 'status', 'date', 'per_page', 'page'
            ])));
            
            return Cache::remember($cacheKey, 60, function () use ($request) { // Reduced cache time for debugging
            // Optimized query with selective fields
            $query = User::select(['id', 'name', 'email', 'username', 'active', 'created_at', 'updated_at']);

            // Search by id, name, or email with index optimization
            if ($search = $request->input('search')) {
                $query->where(function ($q) use ($search) {
                    $q->where('id', $search) // Exact match for ID
                      ->orWhere('name', 'like', "{$search}%") // Prefix search for better index usage
                      ->orWhere('email', 'like', "{$search}%");
                });
            }

            // Filter by role with efficient relationship query
            if ($role = $request->input('role')) {
                $query->whereHas('roles', fn($q) => $q->where('role', $role));
            }

            // Filter by status
            if ($status = $request->input('status')) {
                if ($status === "Active") {
                    $query->where('active', true);
                } elseif ($status === "Inactive") {
                    $query->where('active', false);
                }
            }

            // Optimized date sorting
            if ($request->input('date') === 'Newest') {
                $query->orderByDesc('created_at');
            } elseif ($request->input('date') === 'Oldest') {
                $query->orderBy('created_at');
            } else {
                $query->orderBy('id', 'desc'); // Default sorting by ID
            }

            // Paginate with optimized per_page limit
            $perPage = min($request->get('per_page', 10), 100);
            $users = $query->with('roles:id,user_id,role')->paginate($perPage);

            // Efficient frontend formatting
            $users->getCollection()->transform(fn($user) => [
                'id' => '#' . $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->primaryRole() ?? 'User',
                'status' => ($user->active ?? true) ? "Active" : "Inactive",
                'joined' => $user->created_at?->format('Y-m-d'),
            ]);

            return response()->json($users);
        });
        
        } catch (\Exception $e) {
            \Log::error('UserController index error:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error loading users',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }


    public function update(Request $request, $id)
    {
        // 1. Fetch user to update
        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        // 2. Only superadmin can assign/change roles
        $authUser = $request->user() ?? auth('api')->user();
        $isSuperAdmin = $authUser && strtolower($authUser->primaryRole()) === 'superadmin';

        // 3. Validate input
        $validated = $request->validate([
            'name' => [
                'sometimes',
                'string',
                'max:255'
            ],
            'email' => [
                'sometimes',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id)
            ],
            'password' => ['nullable', 'string', 'min:8'],
            'roles' => $isSuperAdmin ? ['sometimes', 'array'] : ['prohibited'],
            'roles.*' => $isSuperAdmin ? ['string', Rule::exists('roles', 'role')] : ['prohibited'],
        ]);

        // 4. Update fields if present
        if (array_key_exists('name', $validated)) {
            $user->name = $validated['name'];
        }
        if (array_key_exists('email', $validated)) {
            $user->email = $validated['email'];
        }
        if (!empty($validated['password'])) {
            $user->password = bcrypt($validated['password']);
        }

        // 5. Superadmin: update roles if provided
        if ($isSuperAdmin && isset($validated['roles'])) {
            $roleIds = \App\Models\Role::whereIn('role', $validated['roles'])->pluck('id')->toArray();
            $user->roles()->sync($roleIds);
        }

        $user->save();

        // 6. Return updated user (with fresh roles/abilities)
        return response()->json([
            'message' => 'User updated successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->primaryRole(),
                'abilities' => $user->allRoleAbilities(),
            ]
        ]);
    }

    public function getUserWithRolles(Request $request, $id)
    {
        $user = User::with('roles')->find($id);
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        // Format roles for frontend
        $roles = $user->roles->pluck('role')->toArray();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $roles,
            'primary_role' => $user->primaryRole(),
            'abilities' => $user->allRoleAbilities(),
        ]);
    }
    public function getAdminUsers(Request $request)
    {
        $query = User::whereHas('roles', function ($q) {
            $q->whereIn('role', ['admin', 'superadmin', 'moderator']);
        });

        // Apply search, filter, and pagination similar to the index method if needed
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%$search%")
                    ->orWhere('name', 'like', "%$search%")
                    ->orWhere('email', 'like', "%$search%");
            });
        }

        if ($request->input('date') === 'Newest') {
            $query->orderByDesc('created_at');
        } elseif ($request->input('date') === 'Oldest') {
            $query->orderBy('created_at');
        }

        $users = $query->paginate($request->get('per_page', 10));

        $users->getCollection()->transform(function ($user) {
            return [
                'id' => '#' . $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->primaryRole() ?? 'User',
                'status' => ($user->active ?? true) ? "Active" : "Inactive",
                'joined' => $user->created_at ? $user->created_at->format('Y-m-d') : null,
                '2fa_enabled' => $user->google2fa_secret,
                'two_factor_enabled' => $user->two_factor_enabled,
            ];
        });

        return response()->json($users);
    }

    public function generateNew($userId)
    {
        try {
            $user = User::findOrFail($userId);

            // Generate new secret
            $secret = $this->google2fa->generateSecretKey();

            // Update user with new secret
            $user->update([
                'google2fa_secret' => $secret,
            ]);

            return response()->json([
                'secret' => $secret,
                'message' => 'New 2FA secret generated successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to generate 2FA secret',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function updateStatus($userId, Request $request)
    {
        try {
            $user = User::findOrFail($userId);

            $request->validate([
                'two_factor_enabled' => 'required|boolean'
            ]);

            // If enabling 2FA, verify they have a secret
            if ($request->two_factor_enabled && !$user->google2fa_secret) {
                return response()->json([
                    'error' => 'Cannot enable 2FA without a secret. Generate a secret first.'
                ], 400);
            }

            $user->update([
                'two_factor_enabled' => $request->two_factor_enabled
            ]);

            return response()->json([
                'message' => '2FA status updated successfully',
                'two_factor_enabled' => $user->two_factor_enabled
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to update 2FA status',
                'message' => $e->getMessage()
            ], 500);
        }
    }

}