package com.example.uas_kel3.ui.penjualan

import android.content.Intent
import android.os.Bundle
import android.view.View
import androidx.core.widget.doAfterTextChanged
import androidx.fragment.app.viewModels
import com.example.uas_kel3.R
import com.example.uas_kel3.data.SessionManager
import com.example.uas_kel3.data.remote.Penjualan
import com.example.uas_kel3.data.remote.PenjualanDetail
import com.example.uas_kel3.data.remote.PenjualanItem
import com.example.uas_kel3.databinding.FragmentPenjualanBinding
import com.example.uas_kel3.databinding.ItemPenjualanRowBinding
import com.example.uas_kel3.ui.common.BaseFragment
import com.example.uas_kel3.ui.common.MainTabsActivity
import com.example.uas_kel3.ui.common.StateHelper
import com.example.uas_kel3.ui.common.bindCommon
import com.example.uas_kel3.util.Format
import com.example.uas_kel3.util.Resource
import com.example.uas_kel3.util.color
import com.example.uas_kel3.util.confirm
import com.example.uas_kel3.util.loadFoto
import com.example.uas_kel3.util.statusLabel
import com.example.uas_kel3.util.toast
import com.example.uas_kel3.util.value
import com.example.uas_kel3.util.visible

/** Tab Penjualan: isi jumlah terjual per menu, sisa = dibawa - terjual, lalu Tutup Toko. */
class PenjualanFragment : BaseFragment<FragmentPenjualanBinding>(FragmentPenjualanBinding::inflate) {
    private val vm: PenjualanViewModel by viewModels()
    private lateinit var state: StateHelper
    private var rows: List<Pair<PenjualanDetail, ItemPenjualanRowBinding>> = emptyList()

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        state = StateHelper(binding.state, binding.content)
        val isOwner = SessionManager.isOwner
        if (isOwner) {
            binding.toolbar.inflateMenu(R.menu.menu_penjualan)
            binding.toolbar.setOnMenuItemClickListener {
                startActivity(Intent(requireContext(), RiwayatPenjualanActivity::class.java)); true
            }
        }
        binding.btnTutup.visible(isOwner)
        binding.swipe.setColorSchemeResources(R.color.primary)
        binding.swipe.setOnRefreshListener { vm.load() }

        vm.bindCommon(viewLifecycleOwner, { requireContext().toast(it) }, onBusy = {
            binding.btnSimpan.isEnabled = !it
            binding.btnTutup.isEnabled = !it
        })
        vm.penjualan.observe(viewLifecycleOwner) { res ->
            binding.swipe.isRefreshing = false
            when (res) {
                Resource.Loading -> if (rows.isEmpty()) state.loading()
                is Resource.Error -> state.error(res.message) { vm.load() }
                is Resource.Success -> render(res.data)
            }
        }

        binding.btnKeMenu.setOnClickListener {
            (activity as? MainTabsActivity)?.selectTab(R.id.tab_menu)
        }
        binding.btnSimpan.setOnClickListener { collect()?.let { vm.simpan(it) } }
        binding.btnTutup.setOnClickListener {
            val items = collect() ?: return@setOnClickListener
            requireContext().confirm(
                "Tutup Toko?",
                "Penjualan hari ini akan dikunci, total masuk ke saldo, dan stok semua menu kembali ke 0.",
                "Tutup Toko",
            ) { vm.tutup(items) }
        }

        if (savedInstanceState == null || vm.penjualan.value == null) vm.load()
    }

    override fun refresh() {
        if (view != null) vm.load()
    }

    private fun render(p: Penjualan) {
        state.content()
        val nama = SessionManager.name?.takeIf { it.isNotBlank() } ?: if (SessionManager.isOwner) "Owner" else "Karyawan"
        binding.tvSapaan.text = "Halo, $nama"
        binding.tvTanggal.text = Format.tanggal(p.tanggal)
        binding.tvStatus.text = if (p.isTutup) "Tutup" else "Buka Sekarang"
        binding.tvStatus.setBackgroundResource(if (p.isTutup) R.drawable.bg_pill_closed else R.drawable.bg_pill_open)
        binding.tvStatus.setTextColor(requireContext().color(R.color.white))

        val detail = p.detail.orEmpty().filter { p.isTutup || it.qtyBawa > 0 || it.qtyTerjual > 0 }
        binding.tvInfo.text = when {
            p.isTutup -> "Toko ditutup pukul ${Format.jam(p.ditutupPada)} · Data terkunci"
            detail.isEmpty() -> "Stok harian masih kosong. Isi stok dulu di tab Menu."
            else -> "Ketuk + / - atau Tandai Habis untuk catat porsi terjual."
        }
        binding.btnKeMenu.visible(!p.isTutup && detail.isEmpty())
        binding.actions.visible(!p.isTutup)

        binding.rows.removeAllViews()
        rows = detail.map { d ->
            val row = ItemPenjualanRowBinding.inflate(layoutInflater, binding.rows, true)
            row.ivFoto.loadFoto(d.menu?.fotoUrl)
            row.tvNama.text = d.menu?.nama ?: "Menu #${d.menuId}"
            row.tvHarga.text = Format.rupiah(d.harga)
            row.etTerjual.setText(d.qtyTerjual.toString())
            row.etTerjual.isEnabled = !p.isTutup
            row.btnMinus.visible(!p.isTutup)
            row.btnPlus.visible(!p.isTutup)
            row.btnHabis.visible(!p.isTutup && d.qtyBawa > 0)
            row.btnMinus.setOnClickListener { setQty(row, (terjual(row) - 1).coerceAtLeast(0)) }
            row.btnPlus.setOnClickListener { setQty(row, (terjual(row) + 1).coerceAtMost(d.qtyBawa)) }
            row.btnHabis.setOnClickListener { setQty(row, d.qtyBawa) }
            row.etTerjual.doAfterTextChanged { updateRow(d, row); updateTotal() }
            updateRow(d, row)
            d to row
        }
        updateTotal()
    }

    private fun setQty(row: ItemPenjualanRowBinding, qty: Int) {
        val text = qty.toString()
        row.etTerjual.setText(text)
        row.etTerjual.setSelection(text.length)
    }

    private fun terjual(row: ItemPenjualanRowBinding) = row.etTerjual.value.toIntOrNull() ?: 0

    private fun updateRow(d: PenjualanDetail, row: ItemPenjualanRowBinding) {
        val qty = terjual(row)
        row.tvStok.text = "Bawa ${d.qtyBawa} · Sisa ${d.qtyBawa - qty}"
        row.tvSubtotal.text = Format.rupiah(d.harga * qty)
        row.tilTerjual.error = if (qty > d.qtyBawa) "Maks ${d.qtyBawa}" else null
        row.btnMinus.isEnabled = qty > 0
        row.btnPlus.isEnabled = qty < d.qtyBawa
    }

    private fun updateTotal() {
        val bawa = rows.sumOf { (d, _) -> d.qtyBawa }
        val terjualAll = rows.sumOf { (_, row) -> terjual(row) }
        binding.tvSumDibawa.text = bawa.toString()
        binding.tvSumTerjual.text = terjualAll.toString()
        binding.tvSumSisa.text = (bawa - terjualAll).coerceAtLeast(0).toString()
        binding.tvTotal.text = Format.rupiah(rows.sumOf { (d, row) -> d.harga * terjual(row) })
    }

    /** Ambil input terjual; null jika ada yang melebihi jumlah dibawa. */
    private fun collect(): List<PenjualanItem>? {
        val invalid = rows.filter { (d, row) -> terjual(row) > d.qtyBawa }
        if (invalid.isNotEmpty()) {
            requireContext().toast("Terjual ${invalid.first().first.menu?.nama} melebihi jumlah dibawa")
            invalid.first().second.etTerjual.requestFocus()
            return null
        }
        return rows.map { (d, row) -> PenjualanItem(d.menuId, terjual(row)) }
    }
}
