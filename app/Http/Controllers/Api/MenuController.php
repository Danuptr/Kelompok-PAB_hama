<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Penjualan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MenuController extends Controller
{
    /** GET /menus?q= */
    public function index(Request $request): JsonResponse
    {
        $menus = Menu::query()
            ->when($request->q, fn ($q, $v) => $q->where('nama', 'like', "%{$v}%"))
            ->orderBy('nama')
            ->get();

        return $this->ok($menus);
    }

    /** POST /menus (multipart) */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'harga' => ['required', 'integer', 'min:0'],
            'stok' => ['nullable', 'integer', 'min:0'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->simpanFoto($request->file('foto'), 'menus');
        }

        $data['stok'] ??= 0;

        return $this->ok(Menu::create($data), 'Menu ditambahkan', 201);
    }

    /** GET /menus/{menu} */
    public function show(Menu $menu): JsonResponse
    {
        return $this->ok($menu);
    }

    /** PUT /menus/{menu} (multipart: POST + _method=PUT) */
    public function update(Request $request, Menu $menu): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['sometimes', 'required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'harga' => ['sometimes', 'required', 'integer', 'min:0'],
            'stok' => ['sometimes', 'required', 'integer', 'min:0'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ]);

        if (isset($data['stok']) && ($error = $this->cekStok($menu, $data['stok']))) {
            return $this->fail($error);
        }

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->simpanFoto($request->file('foto'), 'menus', $menu->foto);
        } else {
            unset($data['foto']);
        }

        $menu->update($data);

        return $this->ok($menu->fresh(), 'Menu diperbarui');
    }

    /** PATCH /menus/{menu}/stok */
    public function updateStok(Request $request, Menu $menu): JsonResponse
    {
        $data = $request->validate([
            'stok' => ['required', 'integer', 'min:0'],
        ]);

        if ($error = $this->cekStok($menu, $data['stok'])) {
            return $this->fail($error);
        }

        $menu->update($data);

        return $this->ok($menu->fresh(), 'Stok diperbarui');
    }

    /**
     * DELETE /menus/{menu}
     * Menu yang pernah terjual hanya disembunyikan (soft delete).
     */
    public function destroy(Menu $menu): JsonResponse
    {
        $pernahTerjual = $menu->penjualanDetail()->where('qty_terjual', '>', 0)->exists();

        if ($pernahTerjual) {
            $menu->delete();

            return $this->ok(null, 'Menu disembunyikan, riwayat penjualan tetap ada');
        }

        $menu->penjualanDetail()->delete();

        if ($menu->foto) {
            Storage::disk('public')->delete($menu->foto);
        }

        $menu->forceDelete();

        return $this->ok(null, 'Menu dihapus');
    }

    /** Stok baru tidak boleh di bawah jumlah terjual hari ini. */
    private function cekStok(Menu $menu, int $stok): ?string
    {
        $terjual = Penjualan::where('tanggal', now()->toDateString())
            ->where('status', 'buka')
            ->first()
            ?->detail()->where('menu_id', $menu->id)->value('qty_terjual') ?? 0;

        return $stok < $terjual
            ? "Stok tidak boleh kurang dari jumlah terjual hari ini ({$terjual})"
            : null;
    }
}
