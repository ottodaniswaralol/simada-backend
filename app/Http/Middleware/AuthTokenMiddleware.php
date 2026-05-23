<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\User;

class AuthTokenMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $authHeader = $request->header('Authorization');

        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['message' => 'Token tidak ditemukan'], 401);
        }

        $token = substr($authHeader, 7);

        // Decode token sederhana: base64(user_id|timestamp)
        $decoded = base64_decode($token);
        if (!$decoded || !str_contains($decoded, '|')) {
            return response()->json(['message' => 'Token tidak valid'], 401);
        }

        [$userId, $timestamp] = explode('|', $decoded, 2);

        // Token expired setelah 8 jam
        if (time() - (int)$timestamp > 28800) {
            return response()->json(['message' => 'Token expired, silakan login ulang'], 401);
        }

        $user = User::with('role')->find($userId);
        if (!$user || !$user->is_active) {
            return response()->json(['message' => 'User tidak ditemukan atau tidak aktif'], 401);
        }

        // Simpan user ke request agar bisa dipakai controller
        $request->merge(['_auth_user' => $user]);

        return $next($request);
    }
}