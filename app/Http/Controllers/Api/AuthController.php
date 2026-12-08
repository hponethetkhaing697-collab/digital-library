<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $r)
    {
        $d = $r->validate(['full_name' => 'required|string|max:150', 'email' => 'required|email|unique:users,email', 'password' => 'required|string|min:8|confirmed', 'phone' => 'nullable|string|max:30']);
        $role = 'member';
        $u = User::create([...$d, 'name' => $d['full_name'], 'role' => $role, 'status' => 'active']);

        return response()->json(['user' => $u, 'token' => $u->createToken('digital-library')->plainTextToken], 201);
    }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $u = User::where('email', $d['email'])->first();
        if (! $u || ! Hash::check($d['password'], $u->password) || $u->status !== 'active') {
            throw ValidationException::withMessages(['email' => ['Invalid credentials or inactive account.']]);
        }

return response()->json(['user' => $u, 'token' => $u->createToken('digital-library')->plainTextToken]);
    }

    public function me(Request $r)
    {
        return response()->json($r->user());
    }

    public function logout(Request $r)
    {
        $token = $r->user()->currentAccessToken();
        if ($token) {
            $token->delete();
        } else {
            // Fallback: try to find and delete the token from the request
            $bearerToken = $r->bearerToken();
            if ($bearerToken) {
                $parts = explode('|', $bearerToken, 2);
                if (count($parts) === 2) {
                    \Laravel\Sanctum\PersonalAccessToken::where('id', $parts[0])->delete();
                }
            }
        }

        return response()->json(['message' => 'Logged out']);
    }
}
