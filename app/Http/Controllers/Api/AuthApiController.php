<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthApiController extends Controller
{
    public function login(Request $r)
    {
        $data = $r->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:60'],
        ]);
        if (! Auth::guard('web')->attempt([
            'username' => $data['username'],
            'password' => $data['password'],
        ])) {
            return response()->json(['message' => 'Invalid credentials'], 422);
        }

        $user = Auth::guard('web')->user();
        if (! $user instanceof \App\Models\User) {
            $user = \App\Models\User::find($user->getAuthIdentifier());
        }
        abort_unless($user->is_active, 403, 'Account disabled');

        $token = $user->createToken($data['device_name'] ?: 'mobile')->plainTextToken;
        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'role' => $user->role,
                'name' => $user->employee->full_name ?? 'Administrator'
            ],
        ]);
    }

    public function logout(Request $r)
    {
        $token = $r->user()?->currentAccessToken();
        if ($token) {
            $token->delete();            // logout dengan token (Sanctum)
        } else {
            Auth::logout();              // fallback kalau masuk via session
            $r->session()?->invalidate();
            $r->session()?->regenerateToken();
        }
        return response()->json(['ok' => true]);
    }

    public function me(Request $r)
    {
        $u = $r->user();
        return response()->json([
            'id' => $u->id,
            'role' => $u->role,
            'username' => $u->username,
            'employee' => $u->employee?->only(['id', 'nik', 'full_name', 'position']),
        ]);
    }
}
