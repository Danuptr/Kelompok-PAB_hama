package com.example.uas_kel3.ui.karyawan

import com.example.uas_kel3.R
import com.example.uas_kel3.ui.akun.AkunFragment
import com.example.uas_kel3.ui.common.MainTabsActivity
import com.example.uas_kel3.ui.menu.MenuFragment
import com.example.uas_kel3.ui.penjualan.PenjualanFragment

/** Karyawan: 5 tab — Absen, Penjualan (mode kasir), Menu (cek & stok), Gaji, Akun. */
class KaryawanMainActivity : MainTabsActivity() {
    override val menuRes = R.menu.nav_karyawan

    override fun createTab(itemId: Int) = when (itemId) {
        R.id.tab_penjualan -> PenjualanFragment()
        R.id.tab_menu -> MenuFragment()
        R.id.tab_gaji -> GajiFragment()
        R.id.tab_akun -> AkunFragment()
        else -> AbsenFragment()
    }
}
