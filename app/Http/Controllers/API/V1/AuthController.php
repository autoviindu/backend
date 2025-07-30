<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\RegisterUserRequest;
use App\Models\Role;
use App\Http\Requests\LoginUserRequest;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Http\Request;


class AuthController extends Controller
{
    public function registerUsers(RegisterUserRequest $request)
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'username' => $data['username'],
            'password' => Hash::make($data['password']),
        ]);

        $basicRole = Role::where('role', 'basic')->first();
        if ($basicRole) {
            $user->roles()->attach($basicRole->id);
        }

        return response()->json(['message' => 'User registered successfully'], 201);
    }


    public function loginUser(LoginUserRequest $request)
    {
        try {
            $data = $request->validated();
            $identity = $data['identity'];
            $password = $data['password'];
            $otp = $data['otp'] ?? null;

            $loginField = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
            $user = User::where($loginField, $identity)->first();

            if (!$user || !\Hash::check($password, $user->password)) {
                return response()->json(['message' => 'Invalid credentials.'], 401);
            }

            // Use efficient primaryRole logic
            $role = strtolower($user->primaryRole() ?? '');
            \Log::info("User role: $role"); // Log the role for debugging
            $rolesRequire2fa = ['superadmin', 'admin', 'moderator'];

            // --- 2FA required? ---
            if (in_array($role, $rolesRequire2fa)) {
                if (!$otp) {
                    // STEP 1: Don't provide JWT yet, require OTP
                    // Optionally: create a temp_token, store in cache/db, return for next step (for extra security)
                    $tempToken = bin2hex(random_bytes(24)); // Example, can also use JWT or cache
                    cache()->put("login2fa:$tempToken", $user->id, now()->addMinutes(5));
                    return response()->json([
                        'message' => '2FA code required.',
                        'requires_2fa' => true,
                        'temp_token' => $tempToken,
                    ], 403);
                }

                // STEP 2: Validate OTP using temp_token (optional: you may want to use it for added security)
                if (!empty($data['temp_token'])) {
                    $cachedUserId = cache()->pull("login2fa:{$data['temp_token']}");
                    if (!$cachedUserId || $cachedUserId != $user->id) {
                        return response()->json(['message' => 'Invalid 2FA session.'], 403);
                    }
                }

                $google2fa = app('pragmarx.google2fa');
                if (!$google2fa->verifyKey($user->google2fa_secret, $otp)) {
                    return response()->json(['message' => 'Invalid 2FA code.'], 403);
                }
            }

            // Roles with a short TTL (token expiry in minutes)
            $ttl = in_array($role, $rolesRequire2fa) ? 120 : null;

            if ($ttl) {
                JWTAuth::factory()->setTTL($ttl);
            }

            $token = JWTAuth::fromUser($user);

            return response()->json([
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'phone_number' => $user->phone_number,
                    'role' => $role,
                ],
                'abilities' => $user->allRoleAbilities(),
                'expires_in_minutes' => $ttl ?? config('jwt.ttl'),
            ], 200);

        } catch (JWTException $e) {
            return response()->json(['message' => 'Could not create token', 'error' => $e->getMessage()], 500);
        }
    }

    public function me()
    {
        try {
            if (!$user = JWTAuth::parseToken()->authenticate()) {
                return response()->json(['message' => 'User not found'], 404);
            }
            // Append computed fields
            $role = $user->primaryRole();
            $abilities = $user->allRoleAbilities();

            return response()->json([
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                // Add other fields you want to expose:
                'role' => $role,
                'abilities' => $abilities,
            ]);
        } catch (\Tymon\JWTAuth\Exceptions\TokenExpiredException $e) {
            return response()->json(['message' => 'Token expired'], 401);
        } catch (\Tymon\JWTAuth\Exceptions\JWTException $e) {
            return response()->json(['message' => 'Token invalid or absent'], 401);
        }
    }

    public function loginUser2fa(Request $request)
    {
        $request->validate([
            'identity' => 'required|string',
            'otp' => 'required|string',
            'temp_token' => 'required|string',
        ]);

        // 1. Check temp_token
        $tempToken = $request->input('temp_token');
        $userId = cache()->pull("login2fa:$tempToken"); // temp_token is removed after this call

        if (!$userId) {
            return response()->json(['message' => 'Invalid or expired 2FA session.'], 403);
        }

        // 2. Find user and check identity
        $identity = $request->input('identity');
        $user = User::find($userId);
        if (
            !$user ||
            ($user->email !== $identity && $user->username !== $identity)
        ) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        // 3. Role check for 2FA requirement
        $role = strtolower($user->primaryRole() ?? '');
        $rolesRequire2fa = ['superadmin', 'admin', 'moderator'];

        // 4. OTP verification
        if (in_array($role, $rolesRequire2fa) && !empty($user->google2fa_secret)) {
            $google2fa = app('pragmarx.google2fa');
            if (!$google2fa->verifyKey($user->google2fa_secret, $request->input('otp'))) {
                return response()->json(['message' => 'Invalid 2FA code.'], 403);
            }
        }

        // 5. Set JWT TTL and issue token
        $ttl = in_array($role, $rolesRequire2fa) ? 120 : null;
        if ($ttl) {
            JWTAuth::factory()->setTTL($ttl);
        }
        $token = JWTAuth::fromUser($user);

        // 6. Return standard response
        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'phone_number' => $user->phone_number,
                'role' => $role,
            ],
            'abilities' => $user->allRoleAbilities(),
            'expires_in_minutes' => $ttl ?? config('jwt.ttl'),
        ], 200);
    }


    

}
