<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KeuanganController extends Controller
{
    /** GET /saldo */
    public function saldo(): JsonResponse
    {
        $masuk = (int) Transaksi::where('jenis', 'pemasukan')->sum('nominal');
        $keluar = (int) Transaksi::where('jenis', 'pengeluaran')->sum('nominal');

        return $this->ok([
            'saldo' => $masuk - $keluar,
            'total_pemasukan' => $masuk,
            'total_pengeluaran' => $keluar,
        ]);
    }

    /** GET /transaksi?q=&jenis=&dari=&sampai=&sumber= */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', Rule::in(['pemasukan', 'pengeluaran'])],
            'sumber' => ['nullable', Rule::in(['manual', 'penjualan', 'gaji'])],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $list = Transaksi::query()
            ->when($request->q, fn ($q, $v) => $q->where('deskripsi', 'like', "%{$v}%"))
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->when($request->sumber, fn ($q, $v) => $q->where('sumber', $v))
            ->when($request->dari, fn ($q, $v) => $q->where('tanggal', '>=', $v))
            ->when($request->sampai, fn ($q, $v) => $q->where('tanggal', '<=', $v))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return $this->ok($list);
    }

    /** POST /transaksi — catat manual. */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validasi($request) + [
            'sumber' => 'manual',
            'dibuat_oleh' => $request->user()->id,
        ];

        return $this->ok(Transaksi::create($data), 'Transaksi dicatat', 201);
    }

    /** PUT /transaksi/{transaksi} — manual saja. */
    public function update(Request $request, Transaksi $transaksi): JsonResponse
    {
        if ($transaksi->sumber !== 'manual') {
            return $this->fail('Transaksi otomatis tidak bisa diubah', 403);
        }

        $transaksi->update($this->validasi($request));

        return $this->ok($transaksi->fresh(), 'Transaksi diperbarui');
    }

    /** DELETE /transaksi/{transaksi} — manual saja. */
    public function destroy(Transaksi $transaksi): JsonResponse
    {
        if ($transaksi->sumber !== 'manual') {
            return $this->fail('Transaksi otomatis tidak bisa dihapus', 403);
        }

        $transaksi->delete();

        return $this->ok(null, 'Transaksi dihapus');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jenis' => ['required', Rule::in(['pemasukan', 'pengeluaran'])],
            'deskripsi' => ['required', 'string', 'max:255'],
            'nominal' => ['required', 'integer', 'min:1'],
        ]);
    }
}
