<?php

namespace Database\Seeders;

use App\Actions\CancelOrder;
use App\Actions\ChangeOrderStatus;
use App\Actions\CreateOrder;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Order contoh 3 hari terakhir, dibuat lewat action (stok ikut terpotong via ledger).
 * Dilewati jika sudah ada order, jadi aman diulang. php artisan db:seed --class=OrderSeeder
 */
class OrderSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 1, 'Seeder demo hanya untuk lingkungan lokal.');

        if (Order::exists()) {
            return;
        }

        $admin = User::where('email', 'admin@fotokopi.test')->firstOrFail();
        $staff = User::where('email', 'staff@fotokopi.test')->firstOrFail();
        $hariIni = Carbon::today(); // sebelum setTestNow, kalau tidak today() ikut bergeser
        $service = fn (string $kode) => Service::where('kode', $kode)->firstOrFail()->id;

        // [hari lalu, jam, pembuat, pelanggan, metode, status, diskon %, [[kode, qty, spesifikasi]]]
        $contoh = [
            [2, '09:15', $staff, 'Rina', 'tunai', 'diambil', 0, [['FC-BW', 50, null]]],
            [2, '13:40', $admin, 'CV Maju Jaya', 'transfer', 'diambil', 10, [['PR-CL', 20, 'Brosur'], ['JL-SP', 5, 'Cover biru']]],
            [1, '10:05', $staff, null, 'tunai', 'selesai', 0, [['PR-BW', 30, null]]],
            [1, '15:30', $staff, 'Dewi', 'qris', 'diambil', 0, [['JL-SP', 2, 'Skripsi']]],
            [0, '08:50', $staff, 'Agus', 'tunai', 'proses', 0, [['PR-A3', 20, 'Poster']]],
            [0, '09:30', $staff, null, 'qris', 'antri', 5, [['FC-BW', 100, 'Bolak-balik']]],
            [0, '10:10', $staff, 'Salah input', 'tunai', 'antri', 0, [['PR-BW', 10, null]]],
        ];

        foreach ($contoh as $n => [$hariLalu, $jam, $pembuat, $pelanggan, $metode, $status, $persen, $baris]) {
            Carbon::setTestNow($hariIni->copy()->subDays($hariLalu)->setTimeFromTimeString($jam));

            $order = app(CreateOrder::class)->execute($pembuat, [
                'nama_pelanggan' => $pelanggan,
                'metode_bayar' => $metode,
                'status' => in_array($status, ['antri', 'proses', 'selesai'], true) ? $status : 'selesai',
                'diskon_persen' => $persen,
                'catatan' => null,
                'lines' => array_map(fn ($b) => ['service_id' => $service($b[0]), 'qty' => $b[1], 'spesifikasi' => $b[2]], $baris),
            ]);

            if ($status === 'diambil') {
                app(ChangeOrderStatus::class)->execute($order, OrderStatus::Diambil, $admin);
            }
            if ($n === array_key_last($contoh)) {
                app(CancelOrder::class)->execute($order, 'Salah input pelanggan', $admin);
            }
        }

        Carbon::setTestNow();
    }
}
