<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenjualanDetail extends Model
{
    protected $table = 'penjualan_detail';

    protected $fillable = ['penjualan_id', 'menu_id', 'harga', 'qty_bawa', 'qty_terjual', 'subtotal'];

    protected $appends = ['sisa'];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'qty_bawa' => 'integer',
            'qty_terjual' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function getSisaAttribute(): int
    {
        return max(0, $this->qty_bawa - $this->qty_terjual);
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class)->withTrashed();
    }
}
