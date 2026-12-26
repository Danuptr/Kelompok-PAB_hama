<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Gaji;
use App\Models\Jadwal;
use App\Models\QrToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AbsenController extends Controller
{
    /** Check-in dibuka 30 menit sebelum jam mulai sampai jam selesai shift. */
    private const BUKA_SEBELUM_MENIT = 30;

    /** POST /absen/checkin — token: hasil scan QR. */
    public function checkin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
        ]);

        if (! QrToken::valid()->where('token', $data['token'])->exists()) {
            return $this->fail('QR tidak valid atau sudah kedaluwarsa');
        }

        $user = $request->user();
        $sekarang = now();

        $jadwalHariIni = Jadwal::with('shift')
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $sekarang->toDateString())
            ->get();

        if ($jadwalHariIni->isEmpty()) {
            return $this->fail('Kamu tidak punya jadwal shift hari ini');
        }

        $jadwal = $jadwalHariIni->first(fn (Jadwal $j) => $j->status === 'terjadwal'
            && $sekarang->between($j->waktuMulai()->subMinutes(self::BUKA_SEBELUM_MENIT), $j->waktuSelesai()));

        if (! $jadwal) {
            if ($jadwalHariIni->contains('status', 'hadir') && ! $jadwalHariIni->contains('status', 'terjadwal')) {
                return $this->fail('Kamu sudah check-in untuk semua shift hari ini');
            }

            return $this->fail('Belum waktunya check-in. Check-in dibuka 30 menit sebelum shift mulai sampai shift selesai');
        }

        $jadwal = DB::transaction(function () use ($jadwal, $user, $sekarang) {
            $gaji = Gaji::firstOrCreate(
                ['user_id' => $user->id, 'tanggal' => $jadwal->tanggal->toDateString()],
                ['gaji_pokok' => 0, 'bonus' => 0, 'total' => 0, 'status' => 'belum'],
            );

            $gaji = Gaji::lockForUpdate()->find($gaji->id);
            $gaji->gaji_pokok += $jadwal->shift->gaji;
            $gaji->hitungTotal();
            $gaji->save();

            $jadwal->update([
                'status' => 'hadir',
                'checkin_at' => $sekarang,
                'gaji_shift' => $jadwal->shift->gaji,
                'gaji_id' => $gaji->id,
            ]);

            return $jadwal->fresh(['shift', 'gaji']);
        });

        return $this->ok($jadwal, 'Check-in berhasil: '.$jadwal->shift->nama);
    }
}
