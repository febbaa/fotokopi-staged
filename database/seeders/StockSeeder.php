<?php

namespace Database\Seeders;

use App\Actions\RecordStockIn;
use App\Enums\Role;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Stok awal lewat ledger (RecordStockIn). Bahan yang sudah punya mutasi dilewati, jadi aman diulang.
 * php artisan db:seed --class=StockSeeder
 */
class StockSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 1, 'Seeder demo hanya untuk lingkungan lokal.');

        $admin = User::where('role', Role::Admin)->firstOrFail();

        // Sebagian sengaja di bawah minimum agar alert terlihat.
        $awal = [
            'Kertas A4 80gr' => 2000, 'Kertas A3' => 80, 'Toner Hitam' => 12,
            'Tinta Warna' => 5, 'Cover Jilid' => 100, 'Spiral Kawat' => 100,
        ];

        foreach ($awal as $nama => $qty) {
            $item = Item::where('nama', $nama)->first();
            if ($item && ! $item->movements()->exists()) {
                app(RecordStockIn::class)->execute($item, $qty, 'Stok awal', $admin);
            }
        }
    }
}
