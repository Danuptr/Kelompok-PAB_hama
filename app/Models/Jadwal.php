<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Jadwal extends Model
{
    protected $table = 'jadwal';

    protected $fillable = ['user_id', 'shift_id', 'tanggal', 'status', 'checkin_at', 'gaji_shift', 'gaji_id'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'checkin_at' => 'datetime',
            'gaji_shift' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class)->withTrashed();
    }

    public function gaji(): BelongsTo
    {
        return $this->belongsTo(Gaji::class);
    }

    public function pengajuan(): HasMany
    {
        return $this->hasMany(PengajuanIzin::class);
    }

    /** Waktu mulai shift pada tanggal jadwal. */
    public function waktuMulai(): Carbon
    {
        return Carbon::parse($this->tanggal->format('Y-m-d').' '.$this->shift->jam_mulai);
    }

    public function waktuSelesai(): Carbon
    {
        return Carbon::parse($this->tanggal->format('Y-m-d').' '.$this->shift->jam_selesai);
    }

    /**
     * Jadwal "terjadwal" yang shift-nya sudah selesai tanpa check-in
     * dan tanpa izin/sakit disetujui ditandai "alpa".
     */
    public static function tandaiAlpa(): int
    {
        return DB::table('jadwal')
            ->join('shifts', 'shifts.id', '=', 'jadwal.shift_id')
            ->where('jadwal.status', 'terjadwal')
            ->whereRaw('TIMESTAMP(jadwal.tanggal, shifts.jam_selesai) < ?', [now()->format('Y-m-d H:i:s')])
            ->update(['jadwal.status' => 'alpa', 'jadwal.updated_at' => now()]);
    }
}
