<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gaji', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->date('tanggal');
            $table->unsignedInteger('gaji_pokok')->default(0);
            $table->unsignedInteger('bonus')->default(0);
            $table->string('keterangan_bonus')->nullable();
            $table->unsignedInteger('total')->default(0);
            $table->enum('status', ['belum', 'sudah'])->default('belum');
            $table->timestamp('dibayar_pada')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'tanggal']);
        });

        Schema::create('jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('shift_id')->constrained('shifts');
            $table->date('tanggal');
            $table->enum('status', ['terjadwal', 'hadir', 'izin', 'sakit', 'alpa'])->default('terjadwal');
            $table->timestamp('checkin_at')->nullable();
            $table->unsignedInteger('gaji_shift')->nullable();
            $table->foreignId('gaji_id')->nullable()->constrained('gaji')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'shift_id', 'tanggal']);
        });

        Schema::create('pengajuan_izin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_id')->constrained('jadwal')->cascadeOnDelete();
            $table->enum('jenis', ['izin', 'sakit']);
            $table->text('alasan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_izin');
        Schema::dropIfExists('jadwal');
        Schema::dropIfExists('gaji');
    }
};
