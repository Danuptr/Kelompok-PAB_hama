<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Penjualan;
use App\Models\Transaksi;
use App\Services\PenjualanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenjualanController extends Controller
{
    public function __construct(private PenjualanService $service) {}

    /** GET /penjualan/hari-ini — dibuat otomatis dari stok menu. */
    public function hariIni(): JsonResponse
    {
        $penjualan = DB::transaction(fn () => $this->service->sinkron($this->service->hariIni()));

        return $this->ok($penjualan);
    }

    /** PUT /penjualan/hari-ini — items: [{menu_id, qty_terjual}] */
    public function simpan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer', 'distinct'],
            'items.*.qty_terjual' => ['required', 'integer', 'min:0'],
        ]);

        return DB::transaction(function () use ($data) {
            $id = $this->service->hariIni()->id;
            $penjualan = $this->service->sinkron(Penjualan::lockForUpdate()->find($id));

            if ($penjualan->isTutup()) {
                return $this->fail('Penjualan hari ini sudah ditutup');
            }

            $detail = $penjualan->detail->keyBy('menu_id');
            $errors = [];

            foreach ($data['items'] as $i => $item) {
                $row = $detail->get($item['menu_id']);

                if (! $row) {
                    $errors["items.$i.menu_id"] = ['Menu tidak ada di penjualan hari ini'];
                } elseif ($item['qty_terjual'] > $row->qty_bawa) {
                    $nama = $row->menu?->nama ?? 'menu';
                    $errors["items.$i.qty_terjual"] = ["Terjual {$nama} tidak boleh lebih dari dibawa ({$row->qty_bawa})"];
                }
            }

            if ($errors) {
                return $this->fail(collect($errors)->flatten()->first(), 422, ['errors' => $errors]);
            }

            foreach ($data['items'] as $item) {
                $row = $detail->get($item['menu_id']);
                $row->update([
                    'qty_terjual' => $item['qty_terjual'],
                    'subtotal' => $row->harga * $item['qty_terjual'],
                ]);
            }

            return $this->ok($this->service->hitungTotal($penjualan), 'Penjualan disimpan');
        });
    }

    /** POST /penjualan/hari-ini/tutup — kunci, catat pemasukan, stok ke 0. */
    public function tutup(Request $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $penjualan = Penjualan::lockForUpdate()->find($this->service->hariIni()->id);

            if ($penjualan->isTutup()) {
                return $this->fail('Penjualan hari ini sudah ditutup');
            }

            $penjualan = $this->service->sinkron($penjualan);

            // Simpan riwayat yang bermakna saja.
            $penjualan->detail()->where('qty_bawa', 0)->where('qty_terjual', 0)->delete();

            $penjualan->update([
                'status' => 'tutup',
                'total' => (int) $penjualan->detail()->sum('subtotal'),
                'ditutup_oleh' => $request->user()->id,
                'ditutup_pada' => now(),
            ]);

            if ($penjualan->total > 0) {
                Transaksi::create([
                    'tanggal' => $penjualan->tanggal,
                    'jenis' => 'pemasukan',
                    'deskripsi' => 'Penjualan '.$penjualan->tanggal->format('d-m-Y'),
                    'nominal' => $penjualan->total,
                    'sumber' => 'penjualan',
                    'referensi_id' => $penjualan->id,
                    'dibuat_oleh' => $request->user()->id,
                ]);
            }

            Menu::query()->update(['stok' => 0]);

            return $this->ok(
                $penjualan->load(['detail' => fn ($q) => $q->with('menu')->orderBy('menu_id')]),
                'Toko ditutup, total masuk ke saldo',
            );
        });
    }

    /** GET /penjualan?dari=&sampai= */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
            'status' => ['nullable', 'in:buka,tutup'],
        ]);

        $list = Penjualan::query()
            ->when($request->dari, fn ($q, $v) => $q->where('tanggal', '>=', $v))
            ->when($request->sampai, fn ($q, $v) => $q->where('tanggal', '<=', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->withSum('detail as total_terjual', 'qty_terjual')
            ->orderByDesc('tanggal')
            ->get();

        return $this->ok($list);
    }

    /** GET /penjualan/{penjualan} */
    public function show(Penjualan $penjualan): JsonResponse
    {
        return $this->ok($penjualan->load([
            'detail' => fn ($q) => $q->with('menu')->orderBy('menu_id'),
            'penutup:id,name',
        ]));
    }
}
