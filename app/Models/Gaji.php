<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Gaji extends Model
{
    protected $table = 'gaji';

    protected $fillable = ['user_id', 'tanggal', 'gaji_pokok', 'bonus', 'keterangan_bonus', 'total', 'status', 'dibayar_pada'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'gaji_pokok' => 'integer',
            'bonus' => 'integer',
            'total' => 'integer',
            'dibayar_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    public function hitungTotal(): void
    {
        $this->total = $this->gaji_pokok + $this->bonus;
    }
}
