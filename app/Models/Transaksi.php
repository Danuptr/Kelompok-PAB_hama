<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $fillable = ['tanggal', 'jenis', 'deskripsi', 'nominal', 'sumber', 'referensi_id', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d', 'nominal' => 'integer'];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
