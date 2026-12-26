package com.example.uas_kel3.ui.penjualan

import android.content.Intent
import android.os.Bundle
import androidx.activity.viewModels
import com.example.uas_kel3.R
import com.example.uas_kel3.data.remote.Penjualan
import com.example.uas_kel3.databinding.ActivityListBinding
import com.example.uas_kel3.databinding.ItemRiwayatPenjualanBinding
import com.example.uas_kel3.databinding.ViewChartPenjualanBinding
import com.example.uas_kel3.ui.common.BaseActivity
import com.example.uas_kel3.ui.common.SimpleAdapter
import com.example.uas_kel3.ui.common.SimpleBarChartView
import com.example.uas_kel3.ui.common.StateHelper
import com.example.uas_kel3.util.Format
import com.example.uas_kel3.util.Resource
import com.example.uas_kel3.util.statusLabel
import com.example.uas_kel3.util.visible

class RiwayatPenjualanActivity : BaseActivity<ActivityListBinding>(ActivityListBinding::inflate) {
    private val vm: RiwayatPenjualanViewModel by viewModels()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setupToolbar(binding.toolbar, "Riwayat Penjualan")
        val chartCard = ViewChartPenjualanBinding.inflate(layoutInflater, binding.header, true)
        val state = StateHelper(binding.state, binding.recycler)

        val adapter = SimpleAdapter<Penjualan, ItemRiwayatPenjualanBinding>(
            ItemRiwayatPenjualanBinding::inflate, { a, b -> a.id == b.id },
        ) { p ->
            tvTanggal.text = Format.tanggal(p.tanggal)
            tvInfo.text = "${statusLabel(p.status)}  ·  ${p.totalTerjual ?: 0} porsi terjual"
            tvTotal.text = Format.rupiah(p.total)
            root.setOnClickListener {
                startActivity(Intent(this@RiwayatPenjualanActivity, DetailPenjualanActivity::class.java).putExtra("id", p.id))
            }
        }
        binding.recycler.adapter = adapter
        binding.swipe.setColorSchemeResources(R.color.primary)
        binding.swipe.setOnRefreshListener { vm.load() }

        vm.list.observe(this) { res ->
            binding.swipe.isRefreshing = false
            when (res) {
                Resource.Loading -> {
                    binding.header.visible(false)
                    state.loading()
                }
                is Resource.Error -> {
                    binding.header.visible(false)
                    state.error(res.message) { vm.load() }
                }
                is Resource.Success -> {
                    val items = res.data
                    adapter.submitList(items)
                    state.list(items, "Belum ada riwayat penjualan")
                    binding.header.visible(items.isNotEmpty())
                    if (items.isNotEmpty()) {
                        val totalOmzet = items.sumOf { it.total }
                        val rata = totalOmzet / items.size
                        chartCard.tvTotalOmzet.text = Format.rupiah(totalOmzet)
                        chartCard.tvRataOmzet.text = Format.rupiah(rata)
                        val latest7 = items.sortedBy { it.tanggal }.takeLast(7)
                        chartCard.tvChartTitle.text = "Tren Omzet (${latest7.size} Hari Terakhir)"
                        chartCard.barChart.setData(
                            latest7.map { p ->
                                val parts = p.tanggal.take(10).split("-")
                                val label = if (parts.size == 3) "${parts[2]}/${parts[1]}" else p.tanggal
                                SimpleBarChartView.Entry(label, p.total)
                            },
                        )
                    }
                }
            }
        }
        if (vm.list.value == null) vm.load()
    }
}
