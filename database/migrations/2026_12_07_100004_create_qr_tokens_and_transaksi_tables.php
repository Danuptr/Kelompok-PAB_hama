<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->timestamp('berlaku_sampai');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('transaksi', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->enum('jenis', ['pemasukan', 'pengeluaran']);
            $table->string('deskripsi');
            $table->unsignedBigInteger('nominal');
            $table->enum('sumber', ['manual', 'penjualan', 'gaji'])->default('manual');
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['sumber', 'referensi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('qr_tokens');
    }
};
