<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;

// Codelab 1: endpoint autentikasi JWT (register, login, me, logout)
class AuthController extends Controller
{
    // POST /api/auth/register  (public)
    public function register(RegisterRequest $request)
    {
        // Password tidak di-hash manual: cast 'hashed' di model User yang mengerjakannya.
        // Role tidak dibaca dari request, jadi pengguna baru selalu 'user' (default di migration).
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
        ]);

        return response()->json([
            'message' => 'User registered successfully',
            'user' => $user->refresh(),
        ], 201);
    }

    // POST /api/auth/login  (public)
    public function login(LoginRequest $request)
    {
        $credentials = $request->only('email', 'password');

        // attempt() mengecek email + password, lalu mengembalikan token JWT (atau false)
        $token = auth('api')->attempt($credentials);

        if (! $token) {
            return response()->json([
                'message' => 'Invalid email or password',
            ], 401);
        }

        return response()->json([
            'message' => 'Login successfully',
            'user' => auth('api')->user(),
            'token' => $token,
        ]);
    }

    // GET /api/auth/me  (protected)
    public function me()
    {
        return response()->json([
            'user' => auth('api')->user(),
        ], 200);
    }

    // POST /api/auth/logout  (protected)
    public function logout()
    {
        // Token yang sedang dipakai dimasukkan ke blacklist, jadi tidak bisa dipakai lagi.
        auth('api')->logout();

        return response()->json(['message' => 'Successfully logged out']);
    }
}
