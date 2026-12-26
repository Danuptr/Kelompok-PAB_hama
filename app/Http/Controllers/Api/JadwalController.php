<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JadwalController extends Controller
{
    /** GET /jadwal?user_id=&tanggal=&dari=&sampai=&status= */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => ['nullable', 'integer'],
            'tanggal' => ['nullable', 'date'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(['terjadwal', 'hadir', 'izin', 'sakit', 'alpa'])],
        ]);

        Jadwal::tandaiAlpa();

        $jadwal = Jadwal::query()
            ->with(['user:id,name,username,foto', 'shift', 'pengajuan'])
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->tanggal, fn ($q, $v) => $q->whereDate('tanggal', $v))
            ->when($request->dari, fn ($q, $v) => $q->where('tanggal', '>=', $v))
            ->when($request->sampai, fn ($q, $v) => $q->where('tanggal', '<=', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderBy('tanggal')
            ->orderBy('shift_id')
            ->get();

        return $this->ok($jadwal);
    }

    /** POST /jadwal — user_id, shift_id, tanggal[] (banyak tanggal sekaligus). */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'karyawan')->where('status', 'aktif')],
            'shift_id' => ['required', 'integer', Rule::exists('shifts', 'id')->whereNull('deleted_at')],
            'tanggal' => ['required', 'array', 'min:1'],
            'tanggal.*' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'distinct'],
        ], [
            'user_id.exists' => 'Karyawan tidak ditemukan atau belum aktif',
        ]);

        $sudahAda = Jadwal::where('user_id', $data['user_id'])
            ->where('shift_id', $data['shift_id'])
            ->whereIn('tanggal', $data['tanggal'])
            ->pluck('tanggal')
            ->map(fn ($t) => $t->format('Y-m-d'))
            ->all();

        $baru = array_values(array_diff($data['tanggal'], $sudahAda));

        if (! $baru) {
            return $this->fail('Karyawan sudah dijadwalkan di shift ini pada semua tanggal tersebut', 422, ['dilewati' => $sudahAda]);
        }

        $dibuat = collect($baru)->map(fn ($tanggal) => Jadwal::create([
            'user_id' => $data['user_id'],
            'shift_id' => $data['shift_id'],
            'tanggal' => $tanggal,
            'status' => 'terjadwal',
        ])->load('shift'));

        $pesan = count($sudahAda)
            ? 'Jadwal dibuat, '.count($sudahAda).' tanggal dilewati karena sudah ada'
            : 'Jadwal dibuat';

        return $this->ok(['dibuat' => $dibuat, 'dilewati' => $sudahAda], $pesan, 201);
    }

    /** DELETE /jadwal/{jadwal} — hanya yang belum hadir. */
    public function destroy(Jadwal $jadwal): JsonResponse
    {
        if ($jadwal->status === 'hadir') {
            return $this->fail('Jadwal yang sudah hadir tidak bisa dihapus');
        }

        $jadwal->delete();

        return $this->ok(null, 'Jadwal dihapus');
    }

    /** GET /me/jadwal?dari=&sampai= — default 7 hari ke belakang sampai 30 hari ke depan. */
    public function mine(Request $request): JsonResponse
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        Jadwal::tandaiAlpa();

        /** @var User $user */
        $user = $request->user();

        $jadwal = $user->jadwal()
            ->with(['shift', 'pengajuan'])
            ->where('tanggal', '>=', $request->dari ?? now()->subDays(7)->toDateString())
            ->where('tanggal', '<=', $request->sampai ?? now()->addDays(30)->toDateString())
            ->orderBy('tanggal')
            ->orderBy('shift_id')
            ->get();

        return $this->ok($jadwal);
    }
}
