<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /** GET /users?role=&status=&q= */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'role' => ['nullable', Rule::in(['owner', 'karyawan'])],
            'status' => ['nullable', Rule::in(['menunggu', 'aktif', 'nonaktif'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $users = User::query()
            ->when($request->role, fn ($q, $v) => $q->where('role', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$v}%")
                ->orWhere('username', 'like', "%{$v}%")))
            ->withCount(['jadwal as izin_menunggu_count' => fn ($q) => $q
                ->whereHas('pengajuan', fn ($p) => $p->where('status', 'menunggu'))])
            ->orderBy('name')
            ->get();

        return $this->ok($users);
    }

    /** POST /users — owner membuat akun owner/karyawan (langsung aktif). */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['owner', 'karyawan'])],
            'tanggal_masuk' => ['nullable', 'date'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->simpanFoto($request->file('foto'), 'users');
        }

        $data['status'] = 'aktif';
        $data['tanggal_masuk'] ??= now()->toDateString();

        $user = User::create($data);

        return $this->ok($user, 'Akun dibuat', 201);
    }

    /** GET /users/{user} */
    public function show(User $user): JsonResponse
    {
        $user->load(['jadwal' => fn ($q) => $q->with('shift')
            ->where('tanggal', '>=', now()->subDays(30)->toDateString())
            ->orderBy('tanggal')]);

        return $this->ok($user);
    }

    /** PUT /users/{user} — nama, username, foto, tanggal masuk. */
    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'username' => ['sometimes', 'required', 'string', 'min:3', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'tanggal_masuk' => ['nullable', 'date'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->simpanFoto($request->file('foto'), 'users', $user->foto);
        } else {
            unset($data['foto']);
        }

        $user->update($data);

        return $this->ok($user->fresh(), 'Akun diperbarui');
    }

    /** PUT /users/{user}/password — reset password oleh owner. */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update(['password' => $data['password']]);
        $user->tokens()->delete();

        return $this->ok(null, 'Password direset');
    }

    /** PATCH /users/{user}/approve — setujui registrasi. */
    public function approve(User $user): JsonResponse
    {
        if ($user->status !== 'menunggu') {
            return $this->fail('Akun ini tidak sedang menunggu persetujuan');
        }

        $user->update([
            'status' => 'aktif',
            'tanggal_masuk' => $user->tanggal_masuk ?? now()->toDateString(),
        ]);

        return $this->ok($user->fresh(), 'Registrasi disetujui');
    }

    /** DELETE /users/{user}/reject — tolak registrasi, hapus akun menunggu. */
    public function reject(User $user): JsonResponse
    {
        if ($user->status !== 'menunggu') {
            return $this->fail('Hanya akun menunggu yang bisa ditolak');
        }

        if ($user->foto) {
            Storage::disk('public')->delete($user->foto);
        }

        $user->delete();

        return $this->ok(null, 'Registrasi ditolak');
    }

    /** PATCH /users/{user}/status — aktif/nonaktif. */
    public function updateStatus(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        if ($user->is($request->user())) {
            return $this->fail('Tidak bisa mengubah status akun sendiri');
        }

        if ($user->status === 'menunggu') {
            return $this->fail('Akun menunggu harus disetujui atau ditolak dulu');
        }

        $user->update(['status' => $data['status']]);

        if ($data['status'] === 'nonaktif') {
            $user->tokens()->delete();
        }

        return $this->ok($user->fresh(), 'Status akun diperbarui');
    }
}
