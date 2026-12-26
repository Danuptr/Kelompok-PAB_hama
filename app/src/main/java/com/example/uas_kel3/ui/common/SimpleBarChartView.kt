package com.example.uas_kel3.ui.common

import android.content.Context
import android.graphics.Canvas
import android.graphics.Paint
import android.graphics.RectF
import android.util.AttributeSet
import android.view.View
import androidx.core.content.ContextCompat
import com.example.uas_kel3.R

/** Grafik batang sederhana tanpa library eksternal, mengikuti palet warna aplikasi. */
class SimpleBarChartView @JvmOverloads constructor(
    context: Context,
    attrs: AttributeSet? = null,
) : View(context, attrs) {

    data class Entry(val label: String, val value: Long)

    private var entries: List<Entry> = emptyList()
    private val density = resources.displayMetrics.density
    private val scaledDensity = resources.displayMetrics.scaledDensity

    private val barPaint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
        color = ContextCompat.getColor(context, R.color.primary)
        style = Paint.Style.FILL
    }
    private val trackPaint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
        color = ContextCompat.getColor(context, R.color.surface_container)
        style = Paint.Style.FILL
    }
    private val labelPaint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
        color = ContextCompat.getColor(context, R.color.on_surface_variant)
        textSize = 10f * scaledDensity
        textAlign = Paint.Align.CENTER
    }
    private val valuePaint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
        color = ContextCompat.getColor(context, R.color.on_surface)
        textSize = 10f * scaledDensity
        textAlign = Paint.Align.CENTER
        isFakeBoldText = true
    }
    private val rect = RectF()

    fun setData(items: List<Entry>) {
        entries = items
        invalidate()
    }

    override fun onDraw(canvas: Canvas) {
        super.onDraw(canvas)
        if (entries.isEmpty()) return

        val topSpace = 20f * density
        val bottomSpace = 22f * density
        val chartHeight = (height - topSpace - bottomSpace).coerceAtLeast(1f)
        val maxVal = entries.maxOf { it.value }.coerceAtLeast(1L)
        val slotWidth = width.toFloat() / entries.size
        val barWidth = (slotWidth * 0.56f).coerceAtMost(36f * density)
        val corner = 6f * density
        val baseline = topSpace + chartHeight

        entries.forEachIndexed { index, item ->
            val cx = slotWidth * index + slotWidth / 2f
            val left = cx - barWidth / 2f
            val right = cx + barWidth / 2f

            // Track latar belakang bar
            rect.set(left, topSpace, right, baseline)
            canvas.drawRoundRect(rect, corner, corner, trackPaint)

            // Batang nilai
            val ratio = (item.value.toFloat() / maxVal).coerceIn(0f, 1f)
            val barHeight = (chartHeight * ratio).coerceAtLeast(if (item.value > 0) 6f * density else 0f)
            if (barHeight > 0f) {
                rect.set(left, baseline - barHeight, right, baseline)
                canvas.drawRoundRect(rect, corner, corner, barPaint)
            }

            // Label nilai singkat di atas batang
            canvas.drawText(shortMoney(item.value), cx, (baseline - barHeight - 6f * density).coerceAtLeast(12f * density), valuePaint)
            // Label tanggal di bawah
            canvas.drawText(item.label, cx, height - 4f * density, labelPaint)
        }
    }

    private fun shortMoney(v: Long): String = when {
        v >= 1_000_000L -> String.format("%.1fjt", v / 1_000_000.0).replace(".0jt", "jt")
        v >= 1_000L -> "${v / 1_000L}rb"
        else -> v.toString()
    }
}
