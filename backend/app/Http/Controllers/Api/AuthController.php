<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            Audit::record('login.failed', "Failed login for {$data['email']}.", $user, ['email' => $data['email']], $user);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        Audit::record('login', "{$user->name} logged in.", $user, null, $user);

        return response()->json([
            'token' => $user->createToken($data['device_name'] ?? 'tablet')->plainTextToken,
            'user' => $user->only('id', 'name', 'email', 'role'),
        ]);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()->only('id', 'name', 'email', 'role')]);
    }

    public function logout(Request $request)
    {
        Audit::record('logout', "{$request->user()->name} logged out.", $request->user());
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}
