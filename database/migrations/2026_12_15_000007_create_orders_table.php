<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 20)->unique(); // OR-YYYYMMDD-0001
            $table->string('nama_pelanggan', 100)->nullable();
            $table->string('metode_bayar', 10); // hanya dicatat, bukan modul pembayaran
            $table->string('status', 10)->index();
            $table->unsignedTinyInteger('diskon_persen')->default(0);
            $table->unsignedInteger('diskon')->default(0); // rupiah, hasil dari persen
            $table->unsignedInteger('total'); // rupiah, subtotal item dikurangi diskon
            $table->string('catatan', 255)->nullable();
            $table->string('alasan_batal', 255)->nullable();
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users');
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
