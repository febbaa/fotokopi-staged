<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Master data: kategori, bahan, layanan, dan pemetaan layanan ke bahan. Tanpa order.
 * Aman dijalankan berulang. php artisan db:seed --class=MasterDataSeeder
 */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 1, 'Seeder demo hanya untuk lingkungan lokal.');

        $kategori = [];
        foreach (['Fotokopi', 'Cetak', 'Penjilidan', 'Alat Tulis'] as $nama) {
            $kategori[$nama] = Category::firstOrCreate(['nama' => $nama]);
        }

        // nama => [satuan, stok_minimum]
        $bahan = [
            'Kertas A4 80gr' => ['lembar', 500],
            'Kertas A3' => ['lembar', 100],
            'Toner Hitam' => ['pcs', 5],
            'Tinta Warna' => ['pcs', 5],
            'Cover Jilid' => ['pcs', 20],
            'Spiral Kawat' => ['pcs', 20],
        ];
        $items = [];
        foreach ($bahan as $nama => [$satuan, $min]) {
            $items[$nama] = Item::firstOrCreate(['nama' => $nama], ['satuan' => $satuan, 'stok_minimum' => $min]);
        }

        // kode => [nama, kategori, satuan, harga, [bahan => qty per satuan]]
        $layanan = [
            'FC-BW' => ['Fotokopi A4 Hitam Putih', 'Fotokopi', 'lembar', 300, ['Kertas A4 80gr' => 1]],
            'PR-BW' => ['Print A4 Hitam Putih', 'Cetak', 'lembar', 500, ['Kertas A4 80gr' => 1]],
            'PR-CL' => ['Print A4 Warna', 'Cetak', 'lembar', 2000, ['Kertas A4 80gr' => 1]],
            'PR-A3' => ['Print A3 Warna', 'Cetak', 'lembar', 6000, ['Kertas A3' => 1]],
            'JL-SP' => ['Jilid Spiral', 'Penjilidan', 'buku', 8000, ['Cover Jilid' => 2, 'Spiral Kawat' => 1]],
        ];
        foreach ($layanan as $kode => [$nama, $namaKategori, $satuan, $harga, $pakai]) {
            $service = Service::firstOrCreate(['kode' => $kode], [
                'nama' => $nama, 'category_id' => $kategori[$namaKategori]->id, 'satuan' => $satuan, 'harga' => $harga,
            ]);

            foreach ($pakai as $namaBahan => $qty) {
                $service->items()->syncWithoutDetaching([$items[$namaBahan]->id => ['qty_per_unit' => $qty]]);
            }
        }
    }
}
