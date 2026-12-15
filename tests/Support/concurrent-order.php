<?php

/**
 * Dijalankan sebagai proses terpisah oleh ConcurrencyTest (jangan dijalankan manual).
 * Argumen: service_id user_id qty start_at(microtime). Menunggu start_at supaya semua proses mulai bersamaan,
 * lalu membuat satu order lewat CreateOrder dan mencetak hasilnya sebagai JSON.
 */

use App\Actions\CreateOrder;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Pengaman: jangan pernah menyentuh database selain database test.
$database = (string) config('database.connections.'.config('database.default').'.database');
if (! $app->environment('testing') || ! str_ends_with($database, '_test')) {
    fwrite(STDERR, "Hanya boleh dijalankan terhadap database test (sekarang: $database).\n");
    exit(2);
}

[, $serviceId, $userId, $qty, $startAt] = $argv;

$user = User::findOrFail((int) $userId);
DB::connection()->getPdo(); // koneksi siap sebelum balapan dimulai
while (microtime(true) < (float) $startAt) {
    usleep(200);
}

try {
    $order = app(CreateOrder::class)->execute($user, [
        'nama_pelanggan' => null, 'metode_bayar' => 'tunai', 'status' => 'antri', 'diskon_persen' => 0, 'catatan' => null,
        'lines' => [['service_id' => (int) $serviceId, 'qty' => (int) $qty, 'spesifikasi' => null]],
    ]);
    echo json_encode(['ok' => true, 'nomor' => $order->nomor]);
} catch (ValidationException $e) {
    echo json_encode(['ok' => false, 'errors' => $e->errors()]);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'fatal' => $e::class.': '.$e->getMessage()]);
    exit(1);
}
