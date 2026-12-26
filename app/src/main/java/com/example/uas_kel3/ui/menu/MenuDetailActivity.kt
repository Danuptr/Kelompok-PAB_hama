package com.example.uas_kel3.ui.menu

import android.content.Intent
import android.os.Bundle
import android.text.InputType
import androidx.activity.viewModels
import com.example.uas_kel3.R
import com.example.uas_kel3.data.SessionManager
import com.example.uas_kel3.data.remote.Menu
import com.example.uas_kel3.databinding.ActivityMenuDetailBinding
import com.example.uas_kel3.databinding.DialogInputBinding
import com.example.uas_kel3.ui.common.BaseActivity
import com.example.uas_kel3.ui.common.StateHelper
import com.example.uas_kel3.ui.common.bindCommon
import com.example.uas_kel3.util.Format
import com.example.uas_kel3.util.Resource
import com.example.uas_kel3.util.confirm
import com.example.uas_kel3.util.loadFoto
import com.example.uas_kel3.util.toast
import com.example.uas_kel3.util.value
import com.example.uas_kel3.util.visible
import com.google.android.material.dialog.MaterialAlertDialogBuilder

/** Halaman detail sajian: foto besar, info lengkap, atur stok cepat, ubah, dan hapus menu. */
class MenuDetailActivity : BaseActivity<ActivityMenuDetailBinding>(ActivityMenuDetailBinding::inflate) {
    private val vm: MenuFormViewModel by viewModels()
    private var menuId = 0
    private var current: Menu? = null

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        menuId = intent.getIntExtra("id", 0)
        setupToolbar(binding.toolbar, "Detail Sajian")
        val state = StateHelper(binding.state, binding.content)

        vm.bindCommon(this, ::toast, onBusy = {
            binding.progress.visible(it)
            binding.btnUbah.isEnabled = !it
            binding.btnHapus.isEnabled = !it
            binding.btnAturStok.isEnabled = !it
        }, onDone = { finish() })

        vm.menu.observe(this) { res ->
            when (res) {
                Resource.Loading -> {
                    if (current == null) {
                        state.loading()
                        binding.bottomActions.visible(false)
                    }
                }
                is Resource.Error -> {
                    state.error(res.message) { vm.load(menuId) }
                    binding.bottomActions.visible(false)
                }
                is Resource.Success -> {
                    state.content()
                    binding.bottomActions.visible(SessionManager.isOwner)
                    render(res.data)
                }
            }
        }

        binding.btnAturStok.setOnClickListener { current?.let(::editStok) }
        binding.btnUbah.setOnClickListener {
            startActivity(Intent(this, MenuFormActivity::class.java).putExtra("id", menuId))
        }
        binding.btnHapus.setOnClickListener {
            val nama = current?.nama ?: "menu ini"
            confirm(
                "Hapus $nama?",
                "Menu yang pernah terjual hanya disembunyikan agar riwayat penjualan tetap utuh.",
                "Hapus",
            ) { vm.delete(menuId) }
        }
    }

    override fun onResume() {
        super.onResume()
        if (menuId != 0) vm.load(menuId)
    }

    private fun render(m: Menu) {
        current = m
        binding.ivFoto.loadFoto(m.fotoUrl)
        binding.tvNama.text = m.nama
        binding.tvHarga.text = Format.rupiah(m.harga)
        binding.tvDeskripsi.text = m.deskripsi?.takeIf { it.isNotBlank() } ?: "Belum ada deskripsi untuk sajian ini."
        binding.tvStokInfo.text = "${m.stok} porsi"
        val adaStok = m.stok > 0
        binding.tvStokBadge.text = if (adaStok) "Tersedia · ${m.stok} porsi" else "Stok Habis"
        binding.tvStokBadge.setBackgroundResource(if (adaStok) R.drawable.bg_pill_open else R.drawable.bg_pill_closed)
    }

    private fun editStok(menu: Menu) {
        val dialog = DialogInputBinding.inflate(layoutInflater)
        dialog.til.hint = "Stok ${menu.nama} (porsi)"
        dialog.et.inputType = InputType.TYPE_CLASS_NUMBER
        dialog.et.setText(menu.stok.toString())
        dialog.et.selectAll()
        MaterialAlertDialogBuilder(this)
            .setTitle("Atur Stok Harian")
            .setMessage("Jumlah porsi yang dibawa ke lapak hari ini.")
            .setView(dialog.root)
            .setNegativeButton("Batal", null)
            .setPositiveButton("Simpan") { _, _ ->
                val stok = dialog.et.value.toIntOrNull()
                if (stok == null || stok < 0) toast("Stok harus angka 0 atau lebih")
                else vm.updateStok(menu.id, stok)
            }
            .show()
    }
}
