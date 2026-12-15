<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Snapshot: nama dan harga satuan disalin saat transaksi, tidak ikut berubah bersama master.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained();
            $table->string('nama_snapshot');
            $table->unsignedInteger('qty');
            $table->unsignedInteger('harga_satuan');
            $table->unsignedInteger('subtotal');
            $table->string('spesifikasi', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
