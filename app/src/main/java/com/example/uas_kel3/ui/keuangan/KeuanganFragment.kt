package com.example.uas_kel3.ui.keuangan

import android.content.Intent
import android.os.Bundle
import android.view.View
import androidx.core.widget.doAfterTextChanged
import androidx.fragment.app.viewModels
import com.example.uas_kel3.R
import com.example.uas_kel3.data.remote.Transaksi
import com.example.uas_kel3.databinding.FragmentListBinding
import com.example.uas_kel3.databinding.ItemSimpleBinding
import com.example.uas_kel3.databinding.ViewSaldoBinding
import com.example.uas_kel3.ui.common.BaseFragment
import com.example.uas_kel3.ui.common.SimpleAdapter
import com.example.uas_kel3.ui.common.StateHelper
import com.example.uas_kel3.ui.common.pickRange
import com.example.uas_kel3.ui.common.setupFilter
import com.example.uas_kel3.util.Format
import com.example.uas_kel3.util.Resource
import com.example.uas_kel3.util.color
import com.example.uas_kel3.util.shareText
import com.example.uas_kel3.util.toast
import com.example.uas_kel3.util.value
import com.example.uas_kel3.util.visible

/** Tab Keuangan: saldo, list transaksi, cari deskripsi, filter jenis + rentang tanggal. */
class KeuanganFragment : BaseFragment<FragmentListBinding>(FragmentListBinding::inflate) {
    private val vm: KeuanganViewModel by viewModels()
    private var started = false

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        val b = binding
        b.toolbar.title = "Keuangan Usaha"
        b.toolbar.inflateMenu(R.menu.menu_keuangan)
        val saldo = ViewSaldoBinding.inflate(layoutInflater, b.header, true)
        b.header.visible(true)
        b.tilSearch.visible(true)
        b.tilSearch.hint = "Cari catatan transaksi..."
        b.chipScroll.visible(true)
        b.fab.visible(true)
        b.chips.setupFilter(listOf("Semua" to null, "Pemasukan" to "pemasukan", "Pengeluaran" to "pengeluaran"), vm.jenis) {
            vm.jenis = it
            vm.load()
        }

        fun renderRange() {
            saldo.rangeBar.visible(vm.dari != null)
            saldo.tvRange.text = "Tanggal ${Format.tanggalPendek(vm.dari)} – ${Format.tanggalPendek(vm.sampai)}"
        }
        renderRange()
        b.toolbar.setOnMenuItemClickListener { item ->
            when (item.itemId) {
                R.id.action_tanggal -> childFragmentManager.pickRange("Filter tanggal") { dari, sampai -> vm.setRange(dari, sampai); renderRange() }
                R.id.action_share -> bagikanLaporan()
            }
            true
        }
        saldo.btnClearRange.setOnClickListener { vm.setRange(null, null); renderRange() }

        vm.saldo.observe(viewLifecycleOwner) {
            saldo.tvSaldo.text = Format.rupiah(it.saldo)
            saldo.tvMasuk.text = Format.rupiah(it.totalPemasukan)
            saldo.tvKeluar.text = Format.rupiah(it.totalPengeluaran)
        }

        val state = StateHelper(b.state, b.recycler)
        val adapter = SimpleAdapter<Transaksi, ItemSimpleBinding>(ItemSimpleBinding::inflate, { x, y -> x.id == y.id }) { t ->
            tvTitle.text = t.deskripsi
            tvSub.text = Format.tanggal(t.tanggal)
            tvTag.visible(true)
            tvTag.text = when (t.sumber) {
                "penjualan" -> "Otomatis · Penjualan"
                "gaji" -> "Otomatis · Gaji"
                else -> "Manual"
            }
            tvValue.text = (if (t.isPemasukan) "+" else "-") + Format.rupiah(t.nominal)
            tvValue.setTextColor(root.context.color(if (t.isPemasukan) R.color.success else R.color.error))
            root.setOnClickListener {
                if (t.isManual) startActivity(TransaksiFormActivity.intent(requireContext(), t))
                else requireContext().toast("Transaksi otomatis tidak bisa diubah")
            }
        }
        b.recycler.adapter = adapter
        b.swipe.setColorSchemeResources(R.color.primary)
        b.swipe.setOnRefreshListener { vm.load() }
        b.etSearch.doAfterTextChanged { vm.search(it?.toString()?.trim().orEmpty()) }
        b.fab.setOnClickListener { startActivity(Intent(requireContext(), TransaksiFormActivity::class.java)) }

        vm.list.observe(viewLifecycleOwner) { res ->
            b.swipe.isRefreshing = false
            when (res) {
                Resource.Loading -> if (adapter.itemCount == 0) state.loading()
                is Resource.Error -> state.error(res.message) { vm.load() }
                is Resource.Success -> {
                    adapter.submitList(res.data)
                    val filtered = b.etSearch.value.isNotEmpty() || vm.jenis != null || vm.dari != null
                    state.list(res.data, if (filtered) "Tidak ada transaksi yang cocok" else "Belum ada transaksi. Tekan + untuk mencatat.")
                }
            }
        }
    }

    override fun onResume() {
        super.onResume()
        if (!isHidden) vm.load()
        started = true
    }

    override fun refresh() {
        if (started) vm.load()
    }

    private fun bagikanLaporan() {
        val items = (vm.list.value as? Resource.Success)?.data
        if (items == null) {
            requireContext().toast("Data keuangan belum dimuat")
            return
        }
        val saldo = vm.saldo.value
        val sb = StringBuilder()
        sb.appendLine("LAPORAN KEUANGAN - ${getString(R.string.app_name)}")
        if (vm.dari != null) {
            sb.appendLine("Periode: ${Format.tanggalPendek(vm.dari)} - ${Format.tanggalPendek(vm.sampai)}")
        }
        vm.jenis?.let { sb.appendLine("Filter: ${it.replaceFirstChar(Char::uppercase)}") }
        if (saldo != null) {
            sb.appendLine("Saldo Saat Ini: ${Format.rupiah(saldo.saldo)}")
            sb.appendLine("Total Pemasukan: ${Format.rupiah(saldo.totalPemasukan)}")
            sb.appendLine("Total Pengeluaran: ${Format.rupiah(saldo.totalPengeluaran)}")
        }
        sb.appendLine("------------------------------")
        if (items.isEmpty()) {
            sb.appendLine("(Belum ada transaksi pada filter ini)")
        } else {
            val masukFilter = items.filter { it.isPemasukan }.sumOf { it.nominal }
            val keluarFilter = items.filter { !it.isPemasukan }.sumOf { it.nominal }
            sb.appendLine("Daftar Transaksi (${items.size}):")
            items.take(30).forEach { t ->
                val tanda = if (t.isPemasukan) "+" else "-"
                sb.appendLine("- [${Format.tanggalPendek(t.tanggal)}] ${t.deskripsi}: $tanda${Format.rupiah(t.nominal)}")
            }
            if (items.size > 30) sb.appendLine("... dan ${items.size - 30} transaksi lainnya")
            sb.appendLine("------------------------------")
            sb.appendLine("Subtotal Masuk: ${Format.rupiah(masukFilter)}")
            sb.appendLine("Subtotal Keluar: ${Format.rupiah(keluarFilter)}")
        }
        requireContext().shareText("Laporan Keuangan ${getString(R.string.app_name)}", sb.toString())
    }
}
