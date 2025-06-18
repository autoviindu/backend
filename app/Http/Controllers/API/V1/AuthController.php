<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\RegisterUserRequest;
use App\Models\Role;
use App\Http\Requests\LoginUserRequest;

class AuthController extends Controller
{
    public function registerUsers(RegisterUserRequest $request)
    {
        $data = $request->validated();

        $user = User::create([
            'name'     => $data['name'],
            'email'    => strtolower($data['email']),
            'username' => $data['username'],
            'password' => Hash::make($data['password']),
        ]);

        // ──> add these three lines
        $basicRole = Role::where('role', 'basic')->first();
        if ($basicRole) {
            $user->roles()->attach($basicRole->id);
        }

        return response()->json(['message' => 'User registered successfully'], 201);
    }

    public function loginUser(LoginUserRequest $request){
        try{
            $data = $request->validated();
            $identity = $data['identity'];
            $password = $data['password'];

            $loginField = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

            $user = User::where($loginField, $identity)->first();

            if (!$user || !Hash::check($password, $user->password)) {
                return response()->json(['message' => 'Invalid credentials.'], 401);
            }
            $abilities = $user->allRoleAbilities(); 

            $token = $user->createToken('authToken', $abilities)->plainTextToken;
            return response()->json([
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => $user,
                'abilities' => $abilities,
            ],200);
        }catch (\Exception $e){
            \Log::error('Login Error', [
                'identity' => $identity,
                'error' => $e->getMessage(),
                'ip' => request()->ip(),
            ]);
        }
    }
    
}
