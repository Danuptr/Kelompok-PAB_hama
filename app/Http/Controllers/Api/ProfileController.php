<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /** GET /me */
    public function show(Request $request): JsonResponse
    {
        return $this->ok($request->user());
    }

    /** PUT /me — nama, username, foto (multipart: POST + _method=PUT). */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'username' => ['sometimes', 'required', 'string', 'min:3', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'foto' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->simpanFoto($request->file('foto'), 'users', $user->foto);
        } else {
            unset($data['foto']);
        }

        $user->update($data);

        return $this->ok($user->fresh(), 'Profil diperbarui');
    }

    /** PUT /me/password — cek password lama. */
    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (! Hash::check($data['password_lama'], $user->password)) {
            return $this->fail('Password lama salah', 422);
        }

        $user->update(['password' => $data['password']]);

        // Keluarkan sesi lain, pertahankan token yang sedang dipakai.
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return $this->ok(null, 'Password diperbarui');
    }
}
