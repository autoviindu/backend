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
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Mail\VerificationEmail;


class AuthController extends Controller
{
    public function registerUsers(RegisterUserRequest $request)
    {
        try {
            $data = $request->validated();

            // Optimized user existence check
            $email = strtolower(trim($data['email']));
            $username = strtolower(trim($data['username']));
            
            // Use more efficient queries with proper indexing
            $emailExists = User::where('email', $email)->exists();
            $usernameExists = User::where('username', $username)->exists();

            if ($emailExists) {
                return response()->json([
                    'message' => 'Registration failed',
                    'errors' => [
                        'email' => ['This email address is already registered.']
                    ]
                ], 422);
            }

            if ($usernameExists) {
                return response()->json([
                    'message' => 'Registration failed',
                    'errors' => [
                        'username' => ['This username is already taken.']
                    ]
                ], 422);
            }

            $user = User::create([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'username' => trim($data['username']),
                'password' => Hash::make($data['password']),
                'is_active' => false, // User inactive until email verification
            ]);

            $basicRole = Role::where('role', 'basic')->first();
            if ($basicRole) {
                $user->roles()->attach($basicRole->id);
            }

            // Generate verification token with better entropy
            $verificationToken = Str::random(64);
            
            // Store verification token in cache with optimized structure
            $cacheKey = "email_verification:{$verificationToken}";
            Cache::put($cacheKey, [
                'user_id' => $user->id,
                'email' => $user->email,
                'expires_at' => now()->addHours(24)->timestamp
            ], 86400); // 24 hours in seconds

            // Send verification email
            try {
                Mail::to($user->email)->send(new VerificationEmail($user, $verificationToken));
                \Log::info('Verification email sent successfully to: ' . $user->email);
            } catch (\Exception $e) {
                \Log::error('Failed to send verification email: ' . $e->getMessage());
                // Don't fail registration if email fails
            }

            return response()->json([
                'message' => 'User registered successfully! Please check your email for verification instructions.',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'email_verified_at' => $user->email_verified_at
                ],
                'requiresVerification' => true,
                'verificationToken' => $verificationToken
            ], 201);

        } catch (\Exception $e) {
            \Log::error('Registration error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Registration failed. Please try again.',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function loginUser(LoginUserRequest $request)
    {
        try {
            $data = $request->validated();
            $identity = $data['identity'];
            $password = $data['password'];
            $otp = $data['otp'] ?? null;

            // Optimized user lookup with selective fields
            $loginField = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
            $user = User::select(['id', 'name', 'email', 'username', 'password', 'is_active', 'google2fa_secret', 'two_factor_enabled'])
                ->with('roles:id,role,abilities')
                ->where($loginField, $identity)
                ->first();

            if (!$user || !\Hash::check($password, $user->password)) {
                return response()->json(['message' => 'Invalid credentials.'], 401);
            }

            // Check if user account is active
            if (!$user->is_active) {
                // Store email in session for verification page
                session(['pending_verification_email' => $user->email]);
                
                return response()->json([
                    'message' => 'Account not activated. Please verify your email address.',
                    'requires_verification' => true,
                    'email' => $user->email,
                    'redirect_to' => '/verify-email'
                ], 403);
            }

            // Use efficient primaryRole logic
            $role = strtolower($user->primaryRole() ?? '');
            \Log::info("User role: $role"); // Log the role for debugging
            $rolesRequire2fa = ['superadmin', 'admin', 'moderator'];

            // --- 2FA required? ---
            if (in_array($role, $rolesRequire2fa) && $user->two_factor_enabled) {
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
        } catch (JWTException $e) {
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

    // Real-time validation endpoints
    public function checkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $email = strtolower(trim($request->email));
        $exists = User::whereRaw('LOWER(email) = ?', [$email])->exists();

        if ($exists) {
            return response()->json([
                'available' => false,
                'message' => 'This email address is already registered. Please use a different email or try signing in.'
            ]);
        }

        return response()->json([
            'available' => true,
            'message' => 'Email is available'
        ]);
    }

    public function checkUsername(Request $request)
    {
        $request->validate([
            'username' => 'required|string'
        ]);

        $username = trim($request->username);
        $exists = User::whereRaw('LOWER(username) = ?', [strtolower($username)])->exists();

        if ($exists) {
            $suggestions = $this->generateUsernameSuggestions($username);
            
            return response()->json([
                'available' => false,
                'message' => 'This username is already taken. Try one of these alternatives:',
                'suggestions' => $suggestions
            ]);
        }

        return response()->json([
            'available' => true,
            'message' => 'Username is available'
        ]);
    }


    public function verifyEmail(Request $request)
    {
        $request->validate([
            'token' => 'required|string'
        ]);

        $token = $request->token;
        $verificationData = Cache::get("email_verification:{$token}");

        if (!$verificationData) {
            return response()->json([
                'message' => 'Invalid or expired verification token.'
            ], 400);
        }

        $user = User::find($verificationData['user_id']);
        if (!$user) {
            return response()->json([
                'message' => 'User not found.'
            ], 404);
        }

        // Mark email as verified and activate user
        $user->email_verified_at = now();
        $user->is_active = true; // Activate user upon email verification
        $user->save();

        // Remove the verification token from cache
        Cache::forget("email_verification:{$token}");

        return response()->json([
            'message' => 'Email verified successfully! You can now sign in to your account.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'email_verified_at' => $user->email_verified_at
            ]
        ]);
    }

    public function resendVerification(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $user = User::where('email', strtolower($request->email))->first();
        
        if (!$user) {
            return response()->json([
                'message' => 'User not found with this email address.'
            ], 404);
        }

        if ($user->email_verified_at) {
            return response()->json([
                'message' => 'Email is already verified.'
            ], 400);
        }

        // Production rate limiting: 2 minutes in production, 1 minute in development
        $cooldownMinutes = config('app.env') === 'production' ? 2 : 1;
        $canResend = !$user->last_verification_sent || 
                    now()->diffInMinutes($user->last_verification_sent) >= $cooldownMinutes;

        if (!$canResend) {
            $waitTime = ($cooldownMinutes * 60) - now()->diffInSeconds($user->last_verification_sent);
            \Log::warning('Rate limit hit for verification email', [
                'email' => $user->email,
                'ip' => request()->ip(),
                'wait_time' => $waitTime
            ]);
            return response()->json([
                'message' => "Please wait {$waitTime} seconds before requesting another verification email.",
                'wait_time' => $waitTime
            ], 429);
        }

        // Generate new verification token
        $verificationToken = Str::random(64);
        
        Cache::put("email_verification:{$verificationToken}", [
            'user_id' => $user->id,
            'email' => $user->email,
            'expires_at' => now()->addHours(24)
        ], now()->addHours(24));

        // Update last verification sent time
        $user->update(['last_verification_sent' => now()]);

        // Send verification email
        try {
            \Log::info('Attempting to send verification email', [
                'email' => $user->email,
                'token' => $verificationToken,
                'mail_config' => [
                    'mailer' => config('mail.default'),
                    'host' => config('mail.mailers.smtp.host'),
                    'port' => config('mail.mailers.smtp.port'),
                    'from' => config('mail.from.address')
                ]
            ]);
            
            Mail::to($user->email)->send(new VerificationEmail($user, $verificationToken));
            
            \Log::info('Verification email sent successfully', [
                'email' => $user->email,
                'ip' => request()->ip()
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to send verification email', [
                'email' => $user->email,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'ip' => request()->ip()
            ]);
            return response()->json([
                'message' => 'Failed to send verification email. Please try again later.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }

        return response()->json([
            'message' => 'Verification email sent successfully!',
            'next_resend_available_in' => $cooldownMinutes * 60
        ]);
    }

    private function generateUsernameSuggestions($baseUsername)
    {
        $suggestions = [];
        $cleanBase = strtolower(preg_replace('/[^a-z0-9]/', '', $baseUsername));
        
        if (strlen($cleanBase) >= 3) {
            $suggestions = [
                $cleanBase . rand(10, 99),
                $cleanBase . '2024',
                $cleanBase . '_auto',
                'auto_' . $cleanBase,
                $cleanBase . '_official',
                $cleanBase . rand(100, 999)
            ];

            // Filter out existing usernames
            $suggestions = array_filter($suggestions, function($suggestion) {
                return !User::where('username', $suggestion)->exists();
            });

            $suggestions = array_values(array_slice($suggestions, 0, 4));
        }
        
        return $suggestions;
    }

    // Get pending verification email from session
    public function getPendingVerificationEmail(Request $request)
    {
        $email = session('pending_verification_email');
        
        if (!$email) {
            return response()->json([
                'message' => 'No pending verification email found.'
            ], 404);
        }

        return response()->json([
            'email' => $email
        ]);
    }

    // Clear pending verification email from session
    public function clearPendingVerificationEmail(Request $request)
    {
        session()->forget('pending_verification_email');
        
        return response()->json([
            'message' => 'Session cleared successfully.'
        ]);
    }



}
