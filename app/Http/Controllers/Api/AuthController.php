<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /** POST /register — karyawan daftar sendiri, status menunggu. */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create($data + [
            'role' => User::ROLE_KARYAWAN,
            'status' => 'menunggu',
        ]);

        return $this->ok($user, 'Registrasi berhasil, tunggu persetujuan owner', 201);
    }

    /** POST /login — dapat token Sanctum. */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('username', $data['username'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return $this->fail('Username atau password salah', 401);
        }

        if ($user->status === 'menunggu') {
            return $this->fail('Akun belum disetujui owner', 403);
        }

        if ($user->status === 'nonaktif') {
            return $this->fail('Akun sudah nonaktif', 403);
        }

        $token = $user->createToken($data['device_name'] ?? 'android')->plainTextToken;

        return $this->ok([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ], 'Login berhasil');
    }

    /** POST /logout — hapus token yang dipakai. */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->ok(null, 'Logout berhasil');
    }
}
