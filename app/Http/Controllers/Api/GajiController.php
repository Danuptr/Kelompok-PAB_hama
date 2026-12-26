<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Gaji;
use App\Models\Jadwal;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GajiController extends Controller
{
    /** GET /gaji?user_id=&tanggal=&dari=&sampai=&status= */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => ['nullable', 'integer'],
            'tanggal' => ['nullable', 'date'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(['belum', 'sudah'])],
        ]);

        $list = Gaji::with(['user:id,name,username,foto', 'jadwal.shift'])
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->tanggal, fn ($q, $v) => $q->whereDate('tanggal', $v))
            ->when($request->dari, fn ($q, $v) => $q->where('tanggal', '>=', $v))
            ->when($request->sampai, fn ($q, $v) => $q->where('tanggal', '<=', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('tanggal')
            ->orderBy('user_id')
            ->get();

        return $this->ok($list);
    }

    /** PATCH /gaji/{gaji}/bonus */
    public function bonus(Request $request, Gaji $gaji): JsonResponse
    {
        $data = $request->validate([
            'bonus' => ['required', 'integer', 'min:0'],
            'keterangan_bonus' => ['nullable', 'string', 'max:255'],
        ]);

        if ($gaji->status === 'sudah') {
            return $this->fail('Gaji sudah dibayar dan terkunci');
        }

        $gaji->fill($data);
        $gaji->hitungTotal();
        $gaji->save();

        return $this->ok($gaji->fresh(['user:id,name', 'jadwal.shift']), 'Bonus disimpan');
    }

    /** PATCH /gaji/{gaji}/bayar — kunci gaji, catat pengeluaran. */
    public function bayar(Request $request, Gaji $gaji): JsonResponse
    {
        if ($gaji->status === 'sudah') {
            return $this->fail('Gaji sudah dibayar');
        }

        Jadwal::tandaiAlpa();

        $masihJalan = Jadwal::where('user_id', $gaji->user_id)
            ->whereDate('tanggal', $gaji->tanggal)
            ->where('status', 'terjadwal')
            ->exists();

        if ($masihJalan) {
            return $this->fail('Masih ada shift karyawan ini yang belum selesai hari itu');
        }

        DB::transaction(function () use ($gaji, $request) {
            $gaji->update(['status' => 'sudah', 'dibayar_pada' => now()]);

            Transaksi::create([
                'tanggal' => now()->toDateString(),
                'jenis' => 'pengeluaran',
                'deskripsi' => 'Gaji '.$gaji->user->name.' '.$gaji->tanggal->format('d-m-Y'),
                'nominal' => $gaji->total,
                'sumber' => 'gaji',
                'referensi_id' => $gaji->id,
                'dibuat_oleh' => $request->user()->id,
            ]);
        });

        return $this->ok($gaji->fresh(['user:id,name', 'jadwal.shift']), 'Gaji ditandai sudah dibayar');
    }

    /** GET /me/gaji?status= */
    public function mine(Request $request): JsonResponse
    {
        $list = Gaji::with('jadwal.shift')
            ->where('user_id', $request->user()->id)
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('tanggal')
            ->get();

        return $this->ok($list);
    }
}
