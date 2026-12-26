package com.example.uas_kel3.ui.penjualan

import android.os.Bundle
import androidx.activity.viewModels
import com.example.uas_kel3.R
import com.example.uas_kel3.data.remote.Penjualan
import com.example.uas_kel3.databinding.ActivityDetailPenjualanBinding
import com.example.uas_kel3.databinding.ItemDetailRowBinding
import com.example.uas_kel3.ui.common.BaseActivity
import com.example.uas_kel3.ui.common.StateHelper
import com.example.uas_kel3.util.Format
import com.example.uas_kel3.util.Resource
import com.example.uas_kel3.util.shareText
import com.example.uas_kel3.util.statusLabel
import com.example.uas_kel3.util.toast

class DetailPenjualanActivity : BaseActivity<ActivityDetailPenjualanBinding>(ActivityDetailPenjualanBinding::inflate) {
    private val vm: DetailPenjualanViewModel by viewModels()
    private var current: Penjualan? = null

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setupToolbar(binding.toolbar, "Detail Penjualan")
        binding.toolbar.inflateMenu(R.menu.menu_share)
        binding.toolbar.setOnMenuItemClickListener {
            val p = current
            if (p == null) toast("Data belum dimuat") else bagikanRekap(p)
            true
        }
        val id = intent.getIntExtra("id", 0)
        val state = StateHelper(binding.state, binding.content)

        vm.detail.observe(this) { res ->
            when (res) {
                Resource.Loading -> state.loading()
                is Resource.Error -> state.error(res.message) { vm.load(id) }
                is Resource.Success -> {
                    state.content()
                    val p = res.data
                    current = p
                    binding.tvTanggal.text = Format.tanggal(p.tanggal)
                    binding.tvInfo.text = if (p.isTutup) {
                        "Ditutup ${Format.jam(p.ditutupPada)}${p.penutup?.let { " oleh ${it.name}" } ?: ""}"
                    } else {
                        statusLabel(p.status)
                    }
                    binding.tvTotal.text = Format.rupiah(p.total)
                    binding.rows.removeAllViews()
                    p.detail.orEmpty().forEach { d ->
                        val row = ItemDetailRowBinding.inflate(layoutInflater, binding.rows, true)
                        row.tvTitle.text = d.menu?.nama ?: "Menu #${d.menuId}"
                        row.tvSub.text = "${Format.rupiah(d.harga)} · dibawa ${d.qtyBawa}, terjual ${d.qtyTerjual}, sisa ${d.sisa}"
                        row.tvValue.text = Format.rupiah(d.subtotal)
                    }
                }
            }
        }
        if (vm.detail.value == null) vm.load(id)
    }

    private fun bagikanRekap(p: Penjualan) {
        val sb = StringBuilder()
        sb.appendLine("REKAP PENJUALAN - ${getString(R.string.app_name)}")
        sb.appendLine("Tanggal: ${Format.tanggal(p.tanggal)}")
        sb.appendLine("Status: ${statusLabel(p.status)}")
        if (p.isTutup) {
            sb.appendLine("Ditutup: ${Format.jam(p.ditutupPada)}${p.penutup?.let { " oleh ${it.name}" } ?: ""}")
        }
        sb.appendLine("------------------------------")
        p.detail.orEmpty().forEach { d ->
            val nama = d.menu?.nama ?: "Menu #${d.menuId}"
            sb.appendLine("- $nama: ${d.qtyTerjual}/${d.qtyBawa} porsi (sisa ${d.sisa}) = ${Format.rupiah(d.subtotal)}")
        }
        sb.appendLine("------------------------------")
        sb.appendLine("TOTAL OMZET: ${Format.rupiah(p.total)}")
        shareText("Rekap Penjualan ${Format.tanggalPendek(p.tanggal)}", sb.toString())
    }
}
