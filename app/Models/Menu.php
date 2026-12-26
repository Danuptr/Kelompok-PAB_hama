<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Menu extends Model
{
    use SoftDeletes;

    protected $fillable = ['nama', 'deskripsi', 'harga', 'stok', 'foto'];

    protected $hidden = ['deleted_at'];

    protected $appends = ['foto_url'];

    protected function casts(): array
    {
        return ['harga' => 'integer', 'stok' => 'integer'];
    }

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? url('media/'.$this->foto) : null;
    }

    public function penjualanDetail(): HasMany
    {
        return $this->hasMany(PenjualanDetail::class);
    }
}
