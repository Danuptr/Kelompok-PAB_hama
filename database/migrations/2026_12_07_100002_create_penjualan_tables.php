<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penjualan', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->enum('status', ['buka', 'tutup'])->default('buka');
            $table->unsignedBigInteger('total')->default(0);
            $table->foreignId('ditutup_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditutup_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('penjualan_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_id')->constrained('penjualan')->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained('menus');
            $table->unsignedInteger('harga');
            $table->unsignedInteger('qty_bawa')->default(0);
            $table->unsignedInteger('qty_terjual')->default(0);
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->timestamps();
            $table->unique(['penjualan_id', 'menu_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penjualan_detail');
        Schema::dropIfExists('penjualan');
    }
};
