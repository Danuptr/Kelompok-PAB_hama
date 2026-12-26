<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class Controller
{
    /** Respons sukses seragam: { success, message, data }. */
    protected function ok(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /** Respons gagal seragam: { success, message, data }. */
    protected function fail(string $message, int $status = 422, mixed $data = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /** Simpan foto baru ke disk public dan hapus foto lama. */
    protected function simpanFoto(UploadedFile $file, string $folder, ?string $lama = null): string
    {
        if ($lama) {
            Storage::disk('public')->delete($lama);
        }

        return $file->store($folder, 'public');
    }
}
