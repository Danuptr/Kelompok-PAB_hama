<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;

class PenjualanService
{
    /** Ambil (atau buat) penjualan hari ini. */
    public function hariIni(): Penjualan
    {
        return Penjualan::firstOrCreate(
            ['tanggal' => now()->toDateString()],
            ['status' => 'buka', 'total' => 0],
        );
    }

    /**
     * Selaraskan baris penjualan yang masih buka dengan stok dan harga menu.
     * Menu aktif dapat satu baris; baris menu terhapus tanpa penjualan dibuang.
     */
    public function sinkron(Penjualan $penjualan): Penjualan
    {
        if ($penjualan->isTutup()) {
            return $penjualan->load('detail.menu');
        }

        $menus = Menu::all()->keyBy('id');
        $detail = $penjualan->detail()->get()->keyBy('menu_id');

        foreach ($menus as $menu) {
            /** @var PenjualanDetail|null $row */
            $row = $detail->get($menu->id);
            $terjual = $row ? min($row->qty_terjual, $menu->stok) : 0;

            $penjualan->detail()->updateOrCreate(
                ['menu_id' => $menu->id],
                [
                    'harga' => $menu->harga,
                    'qty_bawa' => $menu->stok,
                    'qty_terjual' => $terjual,
                    'subtotal' => $menu->harga * $terjual,
                ],
            );
        }

        // Menu yang sudah dihapus: buang barisnya bila belum ada yang terjual.
        $detail->except($menus->keys()->all())
            ->each(fn (PenjualanDetail $row) => $row->qty_terjual === 0 ? $row->delete() : null);

        return $this->hitungTotal($penjualan);
    }

    public function hitungTotal(Penjualan $penjualan): Penjualan
    {
        $penjualan->update(['total' => (int) $penjualan->detail()->sum('subtotal')]);

        return $penjualan->load(['detail' => fn ($q) => $q->with('menu')->orderBy('menu_id')]);
    }
}
