<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->string('satuan', 20); // satuan terkecil: lembar, pcs
            $table->unsignedInteger('stok_minimum')->default(0);
            // unsigned = DB menolak stok negatif sebagai lapis terakhir.
            $table->unsignedInteger('stok_saat_ini')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
