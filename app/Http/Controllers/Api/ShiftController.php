<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShiftController extends Controller
{
    /** GET /shifts */
    public function index(): JsonResponse
    {
        return $this->ok(Shift::orderBy('jam_mulai')->get());
    }

    /** POST /shifts */
    public function store(Request $request): JsonResponse
    {
        return $this->ok(Shift::create($this->validasi($request)), 'Shift ditambahkan', 201);
    }

    /** PUT /shifts/{shift} — perubahan gaji tidak mengubah gaji yang sudah tercatat. */
    public function update(Request $request, Shift $shift): JsonResponse
    {
        $shift->update($this->validasi($request));

        return $this->ok($shift->fresh(), 'Shift diperbarui');
    }

    /** DELETE /shifts/{shift} — soft delete, jadwal mendatang yang belum hadir ikut dihapus. */
    public function destroy(Shift $shift): JsonResponse
    {
        DB::transaction(function () use ($shift) {
            $shift->jadwal()
                ->where('status', 'terjadwal')
                ->where('tanggal', '>=', now()->toDateString())
                ->delete();

            $shift->delete();
        });

        return $this->ok(null, 'Shift dihapus');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'gaji' => ['required', 'integer', 'min:0'],
        ]);
    }
}
