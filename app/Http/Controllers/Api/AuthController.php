<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        $credentials = $request->validated() + ['is_active' => true];

        if (! Auth::attempt($credentials)) {
            return response()->json(['message' => 'Email atau password salah, atau akun nonaktif.'], 401);
        }

        $request->session()->regenerate();

        return response()->json(['message' => 'Login berhasil.', 'user' => Auth::user()]);
    }

    /** Registrasi mandiri: masyarakat (default) atau petugas/penjual. */
    public function register(RegisterRequest $request)
    {
        $data = $request->validated();
        $data['role'] = $data['role'] ?? 'masyarakat';

        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        return response()->json(['message' => 'Registrasi berhasil.', 'user' => $user], 201);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logout berhasil.']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()]);
    }
}
