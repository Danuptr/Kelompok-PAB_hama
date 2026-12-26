<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Akun owner dummy + data contoh.
     * Login owner: username "owner", password "password".
     */
    public function run(): void
    {
        User::updateOrCreate(['username' => 'owner'], [
            'name' => 'Mba Sari',
            'password' => 'password',
            'role' => User::ROLE_OWNER,
            'status' => 'aktif',
            'tanggal_masuk' => now()->toDateString(),
        ]);

        User::updateOrCreate(['username' => 'budi'], [
            'name' => 'Budi Santoso',
            'password' => 'password',
            'role' => User::ROLE_KARYAWAN,
            'status' => 'aktif',
            'tanggal_masuk' => now()->toDateString(),
        ]);

        User::updateOrCreate(['username' => 'rina'], [
            'name' => 'Rina Lestari',
            'password' => 'password',
            'role' => User::ROLE_KARYAWAN,
            'status' => 'menunggu',
        ]);

        foreach ([
            ['nama' => 'Shift 1', 'jam_mulai' => '05:00', 'jam_selesai' => '10:00', 'gaji' => 100000],
            ['nama' => 'Shift 2', 'jam_mulai' => '10:00', 'jam_selesai' => '16:00', 'gaji' => 250000],
        ] as $shift) {
            Shift::updateOrCreate(['nama' => $shift['nama']], $shift);
        }

        foreach ([
            ['nama' => 'Nasi Uduk', 'deskripsi' => 'Nasi uduk, bihun, telur balado, orek tempe', 'harga' => 12000],
            ['nama' => 'Nasi Kuning', 'deskripsi' => 'Nasi kuning, ayam suwir, telur dadar, sambal', 'harga' => 13000],
            ['nama' => 'Lontong Sayur', 'deskripsi' => 'Lontong, sayur labu, telur, kerupuk', 'harga' => 12000],
            ['nama' => 'Bubur Ayam', 'deskripsi' => 'Bubur, ayam suwir, cakwe, kacang', 'harga' => 11000],
            ['nama' => 'Teh Manis', 'deskripsi' => 'Teh manis hangat', 'harga' => 4000],
        ] as $menu) {
            Menu::updateOrCreate(['nama' => $menu['nama']], $menu + ['stok' => 0]);
        }
    }
}
