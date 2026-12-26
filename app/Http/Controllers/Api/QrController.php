<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QrToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QrController extends Controller
{
    /** GET /qr — token aktif; dibuat baru jika kedaluwarsa. */
    public function show(Request $request): JsonResponse
    {
        $qr = QrToken::valid()->latest('id')->first() ?? $this->buatBaru($request);

        return $this->ok($this->format($qr));
    }

    /** POST /qr/refresh — token lama langsung tidak berlaku. */
    public function refresh(Request $request): JsonResponse
    {
        return $this->ok($this->format($this->buatBaru($request)), 'QR diperbarui');
    }

    private function buatBaru(Request $request): QrToken
    {
        return DB::transaction(function () use ($request) {
            QrToken::where('aktif', true)->update(['aktif' => false]);

            return QrToken::create([
                'token' => Str::random(48),
                'dibuat_oleh' => $request->user()->id,
                'berlaku_sampai' => now()->addHours(QrToken::MASA_BERLAKU_JAM),
                'aktif' => true,
            ]);
        });
    }

    private function format(QrToken $qr): array
    {
        return [
            'token' => $qr->token,
            'berlaku_sampai' => $qr->berlaku_sampai->toIso8601String(),
            'sisa_detik' => max(0, (int) now()->diffInSeconds($qr->berlaku_sampai, false)),
        ];
    }
}
