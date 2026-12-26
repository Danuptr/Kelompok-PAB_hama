<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class QrToken extends Model
{
    public const MASA_BERLAKU_JAM = 12;

    protected $fillable = ['token', 'dibuat_oleh', 'berlaku_sampai', 'aktif'];

    protected function casts(): array
    {
        return ['berlaku_sampai' => 'datetime', 'aktif' => 'boolean'];
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('aktif', true)->where('berlaku_sampai', '>', now());
    }
}
