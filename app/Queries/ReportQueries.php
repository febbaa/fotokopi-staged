<?php

namespace App\Queries;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Enums\StockStatus;
use App\Models\Item;
use App\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Agregasi dashboard dan laporan, semuanya di database. Order Batal tidak dihitung ("Nilai order").
 * Tidak ada input pengguna di ekspresi mentah; rentang tanggal selalu lewat binding.
 */
class ReportQueries
{
    /** @return array{nilai: int, jumlah: int, selesai: int} */
    public function summaryForDay(CarbonInterface $day): array
    {
        $row = Order::counted()
            ->whereBetween('created_at', $this->bounds($day, $day))
            ->selectRaw('COALESCE(SUM(total), 0) as nilai, COUNT(*) as jumlah, COALESCE(SUM(status IN (?, ?)), 0) as selesai', [
                OrderStatus::Selesai->value, OrderStatus::Diambil->value,
            ])
            ->first();

        return ['nilai' => (int) $row->nilai, 'jumlah' => (int) $row->jumlah, 'selesai' => (int) $row->selesai];
    }

    /**
     * Nilai order per hari untuk $days hari berakhir di $until; hari tanpa order tetap muncul dengan 0.
     *
     * @return array<int, array{tanggal: Carbon, nilai: int, jumlah: int}>
     */
    public function lastDays(int $days = 7, ?CarbonInterface $until = null): array
    {
        $until = Carbon::instance($until ?? now())->startOfDay();
        $from = $until->copy()->subDays($days - 1);
        $byDate = $this->dailySales($from, $until)->keyBy('tanggal');

        return array_map(function (int $i) use ($from, $byDate) {
            $date = $from->copy()->addDays($i);
            $row = $byDate->get($date->toDateString());

            return ['tanggal' => $date, 'nilai' => $row['nilai'] ?? 0, 'jumlah' => $row['jumlah'] ?? 0];
        }, range(0, $days - 1));
    }

    /** @return Collection<int, array{tanggal: string, jumlah: int, nilai: int}> hanya hari yang ada ordernya */
    public function dailySales(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Order::counted()
            ->whereBetween('created_at', $this->bounds($from, $to))
            ->selectRaw('DATE(created_at) as tanggal, COUNT(*) as jumlah, SUM(total) as nilai')
            ->groupBy('tanggal')->orderBy('tanggal')
            ->get()
            ->map(fn ($r) => ['tanggal' => (string) $r->tanggal, 'jumlah' => (int) $r->jumlah, 'nilai' => (int) $r->nilai]);
    }

    /**
     * Penjualan per layanan. Nilai = jumlah subtotal item (sebelum diskon order), jadi total semua baris
     * bisa lebih besar dari "Nilai order" pada laporan per periode.
     *
     * @return Collection<int, array{kode: string, nama: string, qty: int, nilai: int, jumlah_order: int}>
     */
    public function salesByService(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('services', 'services.id', '=', 'order_items.service_id')
            ->where('orders.status', '!=', OrderStatus::Batal->value)
            ->whereBetween('orders.created_at', $this->bounds($from, $to))
            ->selectRaw('services.kode, services.nama, SUM(order_items.qty) as qty, SUM(order_items.subtotal) as nilai, COUNT(DISTINCT order_items.order_id) as jumlah_order')
            ->groupBy('services.id', 'services.kode', 'services.nama')
            ->orderByDesc('nilai')->orderBy('services.kode')
            ->get()
            ->map(fn ($r) => [
                'kode' => $r->kode, 'nama' => $r->nama, 'qty' => (int) $r->qty,
                'nilai' => (int) $r->nilai, 'jumlah_order' => (int) $r->jumlah_order,
            ]);
    }

    /**
     * Stok sekarang plus mutasi dalam periode per bahan. Pemakaian = keluar order dikurangi batal order
     * (bersih); penyesuaian bertanda. Bahan tanpa mutasi tetap muncul.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function stockSummary(CarbonInterface $from, CarbonInterface $to): Collection
    {
        [$start, $end] = $this->bounds($from, $to);

        return Item::query()
            ->leftJoin('stock_movements', function ($join) use ($start, $end) {
                $join->on('stock_movements.item_id', '=', 'items.id')
                    ->where('stock_movements.created_at', '>=', $start)
                    ->where('stock_movements.created_at', '<=', $end);
            })
            ->selectRaw(
                'items.id, items.nama, items.satuan, items.stok_minimum, items.stok_saat_ini, '
                .'COALESCE(SUM(CASE WHEN stock_movements.tipe = ? THEN stock_movements.qty END), 0) as masuk, '
                .'COALESCE(-SUM(CASE WHEN stock_movements.tipe IN (?, ?) THEN stock_movements.qty END), 0) as pemakaian, '
                .'COALESCE(SUM(CASE WHEN stock_movements.tipe = ? THEN stock_movements.qty END), 0) as penyesuaian',
                [StockMovementType::Masuk->value, StockMovementType::KeluarOrder->value, StockMovementType::BatalOrder->value, StockMovementType::Penyesuaian->value],
            )
            ->groupBy('items.id', 'items.nama', 'items.satuan', 'items.stok_minimum', 'items.stok_saat_ini')
            ->orderBy('items.nama')
            ->get()
            ->map(fn ($r) => [
                'nama' => $r->nama, 'satuan' => $r->satuan, 'stok_minimum' => (int) $r->stok_minimum,
                'stok_saat_ini' => (int) $r->stok_saat_ini,
                'status' => StockStatus::for((int) $r->stok_saat_ini, (int) $r->stok_minimum),
                'masuk' => (int) $r->masuk, 'pemakaian' => (int) $r->pemakaian, 'penyesuaian' => (int) $r->penyesuaian,
            ]);
    }

    /** Bahan aktif yang menipis atau habis; yang habis dulu. */
    public function lowStock(): Collection
    {
        return Item::query()->where('aktif', true)->whereColumn('stok_saat_ini', '<=', 'stok_minimum')
            ->orderBy('stok_saat_ini')->orderBy('nama')->get();
    }

    /** Order terbaru dari semua status (status tampil sebagai teks di daftar). */
    public function latestOrders(int $limit = 5): Collection
    {
        return Order::query()->latest('id')->limit($limit)->get();
    }

    /** @return array{0: Carbon, 1: Carbon} awal hari $from sampai akhir hari $to */
    private function bounds(CarbonInterface $from, CarbonInterface $to): array
    {
        return [Carbon::instance($from)->startOfDay(), Carbon::instance($to)->endOfDay()];
    }
}
