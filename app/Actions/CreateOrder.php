<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Models\Item;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOrder
{
    public function __construct(private MoveStock $moveStock) {}

    /**
     * Buat order, simpan item (snapshot), dan potong stok dalam satu transaksi.
     *
     * @param  array{nama_pelanggan?: ?string, metode_bayar: string, status: string, diskon_persen: int, catatan?: ?string, lines: array<int, array{service_id: int, qty: int, spesifikasi?: ?string}>}  $data
     */
    public function execute(User $user, array $data): Order
    {
        $status = OrderStatus::tryFrom((string) $data['status']);
        $metode = PaymentMethod::tryFrom((string) $data['metode_bayar']);
        $persen = (int) $data['diskon_persen'];
        $lines = array_values($data['lines'] ?? []);

        if (! $status || ! in_array($status, OrderStatus::forNewOrder(), true)) {
            throw ValidationException::withMessages(['status' => 'Status awal order tidak valid.']);
        }
        if (! $metode) {
            throw ValidationException::withMessages(['metode_bayar' => 'Metode bayar tidak valid.']);
        }
        if ($persen < 0 || $persen > 100) {
            throw ValidationException::withMessages(['diskon_persen' => 'Diskon harus antara 0 dan 100 persen.']);
        }
        if ($lines === []) {
            throw ValidationException::withMessages(['lines' => 'Tambahkan minimal satu item.']);
        }
        foreach ($lines as $i => $line) {
            if ((int) $line['qty'] < 1) {
                throw ValidationException::withMessages(["lines.$i.qty" => 'Jumlah minimal 1.']);
            }
        }

        // 3 percobaan: dua order pertama di hari yang sama bisa saling deadlock saat mengambil nomor.
        return DB::transaction(function () use ($user, $data, $status, $metode, $persen, $lines) {
            [$rows, $need] = $this->priceLines($lines);
            $subtotal = array_sum(array_column($rows, 'subtotal'));
            $diskon = intdiv($subtotal * $persen, 100); // pembulatan ke bawah, rupiah utuh

            $items = $this->lockAndCheckStock($need);

            $order = Order::create([
                'nomor' => $this->nextNumber(),
                'nama_pelanggan' => $data['nama_pelanggan'] ?: null,
                'metode_bayar' => $metode,
                'status' => $status,
                'diskon_persen' => $persen,
                'diskon' => $diskon,
                'total' => $subtotal - $diskon,
                'catatan' => $data['catatan'] ?? null,
                'dibuat_oleh' => $user->id,
            ]);
            $order->items()->createMany($rows);

            foreach ($need as $itemId => $qty) {
                $this->moveStock->execute($items[$itemId], StockMovementType::KeluarOrder, -$qty, $user, null, $order->id);
            }

            return $order->load('items');
        }, 3);
    }

    /** @return array{0: array<int, array<string, mixed>>, 1: array<int, int>} baris item (snapshot) dan kebutuhan bahan per item_id */
    private function priceLines(array $lines): array
    {
        $services = Service::with('items')
            ->whereIn('id', collect($lines)->pluck('service_id'))->where('aktif', true)->get()->keyBy('id');

        $rows = [];
        $need = [];
        foreach ($lines as $i => $line) {
            $service = $services->get((int) $line['service_id']);
            if (! $service) {
                throw ValidationException::withMessages(["lines.$i.service_id" => 'Layanan tidak tersedia.']);
            }

            $qty = (int) $line['qty'];
            $rows[] = [
                'service_id' => $service->id,
                'nama_snapshot' => $service->nama,
                'qty' => $qty,
                'harga_satuan' => $service->harga,
                'subtotal' => $service->harga * $qty,
                'spesifikasi' => $line['spesifikasi'] ?? null,
            ];
            foreach ($service->items as $bahan) {
                $need[$bahan->id] = ($need[$bahan->id] ?? 0) + $qty * $bahan->pivot->qty_per_unit;
            }
        }

        return [$rows, $need];
    }

    /**
     * Kunci baris bahan (urut id agar tidak saling deadlock), lalu tolak jika ada yang kurang.
     *
     * @param  array<int, int>  $need
     * @return Collection<int, Item>
     */
    private function lockAndCheckStock(array $need)
    {
        $items = Item::whereIn('id', array_keys($need))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $short = [];
        foreach ($need as $itemId => $qty) {
            $item = $items[$itemId];
            if ($item->stok_saat_ini < $qty) {
                $short[] = "Stok {$item->nama} tidak cukup: sisa {$item->stok_saat_ini} {$item->satuan}, dibutuhkan {$qty} {$item->satuan}.";
            }
        }
        if ($short) {
            throw ValidationException::withMessages(['stok' => $short]);
        }

        return $items;
    }

    /** OR-YYYYMMDD-0001; urutan reset tiap hari. Dipanggil di dalam transaksi, baris terakhir dikunci. */
    private function nextNumber(): string
    {
        $prefix = 'OR-'.now()->format('Ymd').'-';
        $last = Order::where('nomor', 'like', $prefix.'%')->lockForUpdate()->max('nomor');

        return $prefix.str_pad((string) ($last ? (int) substr($last, -4) + 1 : 1), 4, '0', STR_PAD_LEFT);
    }
}
