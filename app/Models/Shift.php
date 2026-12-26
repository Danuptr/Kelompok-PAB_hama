<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shift extends Model
{
    use SoftDeletes;

    protected $fillable = ['nama', 'jam_mulai', 'jam_selesai', 'gaji'];

    protected $hidden = ['deleted_at'];

    protected function casts(): array
    {
        return ['gaji' => 'integer'];
    }

    /** Kirim jam sebagai "HH:MM". */
    public function getJamMulaiAttribute($value): ?string
    {
        return $value ? substr($value, 0, 5) : null;
    }

    public function getJamSelesaiAttribute($value): ?string
    {
        return $value ? substr($value, 0, 5) : null;
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }
}
