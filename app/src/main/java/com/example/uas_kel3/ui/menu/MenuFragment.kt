package com.example.uas_kel3.ui.menu

import android.content.Intent
import android.content.res.ColorStateList
import android.os.Bundle
import android.text.InputType
import android.view.View
import androidx.core.widget.doAfterTextChanged
import androidx.fragment.app.viewModels
import com.example.uas_kel3.R
import com.example.uas_kel3.data.SessionManager
import com.example.uas_kel3.data.remote.Menu
import com.example.uas_kel3.databinding.DialogInputBinding
import com.example.uas_kel3.databinding.FragmentListBinding
import com.example.uas_kel3.databinding.ItemMenuBinding
import com.example.uas_kel3.ui.common.BaseFragment
import com.example.uas_kel3.ui.common.SimpleAdapter
import com.example.uas_kel3.ui.common.StateHelper
import com.example.uas_kel3.ui.common.bindCommon
import com.example.uas_kel3.util.Format
import com.example.uas_kel3.util.Resource
import com.example.uas_kel3.util.color
import com.example.uas_kel3.util.loadFoto
import com.example.uas_kel3.util.toast
import com.example.uas_kel3.util.value
import com.example.uas_kel3.util.visible
import com.google.android.material.dialog.MaterialAlertDialogBuilder

/** Tab Menu: cari, lihat foto/harga/stok, ubah stok cepat, tambah/ubah lewat form. */
class MenuFragment : BaseFragment<FragmentListBinding>(FragmentListBinding::inflate) {
    private val vm: MenuListViewModel by viewModels()
    private var started = false

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        binding.toolbar.title = "Daftar Sajian"
        binding.tilSearch.visible(true)
        binding.tilSearch.hint = "Cari menu favorit..."
        binding.fab.visible(SessionManager.isOwner)
        val state = StateHelper(binding.state, binding.recycler)

        val adapter = SimpleAdapter<Menu, ItemMenuBinding>(ItemMenuBinding::inflate, { a, b -> a.id == b.id }) { m ->
            ivFoto.loadFoto(m.fotoUrl)
            tvNama.text = m.nama
            tvDeskripsi.text = m.deskripsi.orEmpty()
            tvDeskripsi.visible(!m.deskripsi.isNullOrBlank())
            tvHarga.text = Format.rupiah(m.harga)
            val adaStok = m.stok > 0
            btnStok.text = if (adaStok) "Stok ${m.stok}" else "Habis"
            btnStok.backgroundTintList = ColorStateList.valueOf(
                root.context.color(if (adaStok) R.color.success_container else R.color.error_container),
            )
            btnStok.setTextColor(root.context.color(if (adaStok) R.color.success else R.color.error))
            btnStok.strokeWidth = 0
            btnStok.setOnClickListener { editStok(m) }
            root.setOnClickListener { openDetail(m.id) }
        }
        binding.recycler.adapter = adapter
        binding.swipe.setColorSchemeResources(R.color.primary)
        binding.swipe.setOnRefreshListener { vm.load() }
        binding.etSearch.doAfterTextChanged { vm.search(it?.toString()?.trim().orEmpty()) }
        binding.fab.setOnClickListener { openForm(0) }

        vm.bindCommon(viewLifecycleOwner, { requireContext().toast(it) })
        vm.menus.observe(viewLifecycleOwner) { res ->
            binding.swipe.isRefreshing = false
            when (res) {
                Resource.Loading -> if (adapter.itemCount == 0) state.loading()
                is Resource.Error -> state.error(res.message) { vm.load() }
                is Resource.Success -> {
                    adapter.submitList(res.data)
                    val emptyMsg = when {
                        binding.etSearch.value.isNotEmpty() -> "Menu tidak ditemukan"
                        SessionManager.isOwner -> "Belum ada menu. Tekan + untuk menambah."
                        else -> "Belum ada daftar menu tersedia."
                    }
                    state.list(res.data, emptyMsg)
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

    private fun openDetail(id: Int) = startActivity(Intent(requireContext(), MenuDetailActivity::class.java).putExtra("id", id))

    private fun openForm(id: Int) = startActivity(Intent(requireContext(), MenuFormActivity::class.java).putExtra("id", id))

    private fun editStok(menu: Menu) {
        val dialog = DialogInputBinding.inflate(layoutInflater)
        dialog.til.hint = "Stok ${menu.nama} (porsi)"
        dialog.et.inputType = InputType.TYPE_CLASS_NUMBER
        dialog.et.setText(menu.stok.toString())
        dialog.et.selectAll()
        MaterialAlertDialogBuilder(requireContext())
            .setTitle("Isi Stok")
            .setMessage("Jumlah porsi yang dibawa ke lapak hari ini.")
            .setView(dialog.root)
            .setNegativeButton("Batal", null)
            .setPositiveButton("Simpan") { _, _ ->
                val stok = dialog.et.value.toIntOrNull()
                if (stok == null || stok < 0) requireContext().toast("Stok harus angka 0 atau lebih")
                else vm.updateStok(menu.id, stok)
            }
            .show()
    }
}
