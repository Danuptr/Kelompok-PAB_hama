<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penjualan extends Model
{
    protected $table = 'penjualan';

    protected $fillable = ['tanggal', 'status', 'total', 'ditutup_oleh', 'ditutup_pada'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'total' => 'integer',
            'ditutup_pada' => 'datetime',
            'total_terjual' => 'integer',
        ];
    }

    public function detail(): HasMany
    {
        return $this->hasMany(PenjualanDetail::class);
    }

    public function penutup(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditutup_oleh');
    }

    public function isTutup(): bool
    {
        return $this->status === 'tutup';
    }
}
