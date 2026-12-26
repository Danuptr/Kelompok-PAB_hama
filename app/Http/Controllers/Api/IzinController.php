<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\PengajuanIzin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IzinController extends Controller
{
    /** Sakit paling lambat 4 jam sebelum shift mulai. */
    private const BATAS_SAKIT_JAM = 4;

    /** POST /izin — karyawan ajukan izin/sakit untuk satu jadwal. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'jadwal_id' => ['required', 'integer'],
            'jenis' => ['required', Rule::in(['izin', 'sakit'])],
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        $jadwal = Jadwal::with('shift')
            ->where('user_id', $request->user()->id)
            ->find($data['jadwal_id']);

        if (! $jadwal) {
            return $this->fail('Jadwal tidak ditemukan', 404);
        }

        if ($jadwal->status !== 'terjadwal') {
            return $this->fail('Pengajuan hanya untuk jadwal yang belum berjalan');
        }

        if ($data['jenis'] === 'izin' && now()->toDateString() >= $jadwal->tanggal->toDateString()) {
            return $this->fail('Izin paling lambat H-1 sebelum tanggal shift');
        }

        if ($data['jenis'] === 'sakit' && now()->greaterThan($jadwal->waktuMulai()->subHours(self::BATAS_SAKIT_JAM))) {
            return $this->fail('Sakit paling lambat 4 jam sebelum shift mulai');
        }

        if ($jadwal->pengajuan()->whereIn('status', ['menunggu', 'disetujui'])->exists()) {
            return $this->fail('Jadwal ini sudah punya pengajuan');
        }

        $pengajuan = $jadwal->pengajuan()->create([
            'jenis' => $data['jenis'],
            'alasan' => $data['alasan'],
            'status' => 'menunggu',
        ]);

        return $this->ok($pengajuan->load('jadwal.shift'), 'Pengajuan dikirim', 201);
    }

    /** GET /me/izin */
    public function mine(Request $request): JsonResponse
    {
        $list = PengajuanIzin::with('jadwal.shift')
            ->whereHas('jadwal', fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest('id')
            ->get();

        return $this->ok($list);
    }

    /** GET /izin?status= */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['menunggu', 'disetujui', 'ditolak'])],
        ]);

        $list = PengajuanIzin::with(['jadwal.shift', 'jadwal.user:id,name,username,foto', 'pemutus:id,name'])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->latest('id')
            ->get();

        return $this->ok($list);
    }

    /** PATCH /izin/{izin}/approve — jadwal jadi izin/sakit, tidak digaji. */
    public function approve(Request $request, PengajuanIzin $izin): JsonResponse
    {
        if ($izin->status !== 'menunggu') {
            return $this->fail('Pengajuan sudah diputuskan');
        }

        if (! in_array($izin->jadwal->status, ['terjadwal', 'alpa'], true)) {
            return $this->fail('Jadwal sudah '.$izin->jadwal->status.', tidak bisa disetujui');
        }

        DB::transaction(function () use ($izin, $request) {
            $izin->update([
                'status' => 'disetujui',
                'diputuskan_oleh' => $request->user()->id,
                'diputuskan_pada' => now(),
            ]);
            $izin->jadwal->update(['status' => $izin->jenis]);
        });

        return $this->ok($izin->fresh(['jadwal.shift', 'jadwal.user:id,name']), 'Pengajuan disetujui');
    }

    /** PATCH /izin/{izin}/reject */
    public function reject(Request $request, PengajuanIzin $izin): JsonResponse
    {
        if ($izin->status !== 'menunggu') {
            return $this->fail('Pengajuan sudah diputuskan');
        }

        $izin->update([
            'status' => 'ditolak',
            'diputuskan_oleh' => $request->user()->id,
            'diputuskan_pada' => now(),
        ]);

        return $this->ok($izin->fresh(['jadwal.shift', 'jadwal.user:id,name']), 'Pengajuan ditolak');
    }
}
