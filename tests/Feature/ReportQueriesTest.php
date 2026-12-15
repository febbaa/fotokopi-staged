<?php

namespace Tests\Feature;

use App\Actions\CancelOrder;
use App\Actions\CreateOrder;
use App\Actions\PerformStockOpname;
use App\Actions\RecordStockIn;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Queries\ReportQueries;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportQueriesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Item $a4;

    private Item $spiral;

    private Item $toner;

    private Service $fc;

    private Service $jilid;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $kategori = Category::create(['nama' => 'Cetak']);
        $this->a4 = Item::create(['nama' => 'Kertas A4', 'satuan' => 'lembar', 'stok_minimum' => 10]);
        $this->spiral = Item::create(['nama' => 'Spiral', 'satuan' => 'pcs', 'stok_minimum' => 2]);
        $this->toner = Item::create(['nama' => 'Toner', 'satuan' => 'pcs', 'stok_minimum' => 5]);

        $this->fc = Service::create(['kode' => 'FC', 'nama' => 'Fotokopi A4', 'category_id' => $kategori->id, 'satuan' => 'lembar', 'harga' => 300]);
        $this->fc->items()->attach($this->a4->id, ['qty_per_unit' => 1]);
        $this->jilid = Service::create(['kode' => 'JL', 'nama' => 'Jilid Spiral', 'category_id' => $kategori->id, 'satuan' => 'buku', 'harga' => 8000]);
        $this->jilid->items()->attach([$this->a4->id => ['qty_per_unit' => 2], $this->spiral->id => ['qty_per_unit' => 1]]);

        $this->travelTo('2026-12-01 08:00:00');
        app(RecordStockIn::class)->execute($this->a4, 1000, null, $this->admin);
        app(RecordStockIn::class)->execute($this->spiral, 50, null, $this->admin);

        $this->placeOrder('2026-12-05 09:00:00', $this->fc, 1);                       // di luar 7 hari terakhir
        $this->placeOrder('2026-12-14 09:00:00', $this->fc, 10, 'selesai');           // kemarin: 3000
        $this->placeOrder('2026-12-15 10:00:00', $this->fc, 20);                      // hari ini: 6000, antri
        $this->placeOrder('2026-12-15 11:00:00', $this->jilid, 2, 'diambil', 10);     // hari ini: 16000 - 1600 = 14400
        $batal = $this->placeOrder('2026-12-15 12:00:00', $this->fc, 5);              // dibatalkan: tidak dihitung
        app(CancelOrder::class)->execute($batal, 'Salah input', $this->admin);

        $this->travelTo('2026-12-15 13:00:00');
        app(PerformStockOpname::class)->execute([$this->a4->id => 900], 'Opname', $this->admin); // 1000-35 = 965 -> 900 (-65)

        $this->queries = new ReportQueries;
    }

    private ReportQueries $queries;

    private function placeOrder(string $at, Service $service, int $qty, string $status = 'antri', int $persen = 0): Order
    {
        $this->travelTo($at);
        $order = app(CreateOrder::class)->execute($this->admin, [
            'nama_pelanggan' => null, 'metode_bayar' => 'tunai', 'status' => $status === 'diambil' ? 'selesai' : $status,
            'diskon_persen' => $persen, 'catatan' => null,
            'lines' => [['service_id' => $service->id, 'qty' => $qty, 'spesifikasi' => null]],
        ]);
        if ($status === 'diambil') {
            $order->update(['status' => 'diambil']);
        }

        return $order;
    }

    public function test_today_summary_excludes_cancelled_and_counts_selesai_and_diambil(): void
    {
        $s = $this->queries->summaryForDay(Carbon::parse('2026-12-15'));

        $this->assertSame(20400, $s['nilai']);   // 6000 + 14400, order batal tidak dihitung
        $this->assertSame(2, $s['jumlah']);
        $this->assertSame(1, $s['selesai']);     // hanya yang diambil; yang antri belum
        $this->assertSame(['nilai' => 3000, 'jumlah' => 1, 'selesai' => 1], $this->queries->summaryForDay(Carbon::parse('2026-12-14')));
        $this->assertSame(['nilai' => 0, 'jumlah' => 0, 'selesai' => 0], $this->queries->summaryForDay(Carbon::parse('2026-12-10')));
    }

    public function test_last_seven_days_are_filled_in_order_and_exclude_older_data(): void
    {
        $days = $this->queries->lastDays(7, Carbon::parse('2026-12-15'));

        $this->assertCount(7, $days);
        $this->assertSame('2026-12-09', $days[0]['tanggal']->toDateString());
        $this->assertSame('2026-12-15', $days[6]['tanggal']->toDateString());
        $this->assertSame([0, 0, 0, 0, 0, 3000, 20400], array_column($days, 'nilai'));
        $this->assertSame([0, 0, 0, 0, 0, 1, 2], array_column($days, 'jumlah'));
    }

    public function test_daily_sales_groups_by_day_within_period(): void
    {
        $rows = $this->queries->dailySales(Carbon::parse('2026-12-01'), Carbon::parse('2026-12-15'));

        $this->assertSame(['2026-12-05', '2026-12-14', '2026-12-15'], $rows->pluck('tanggal')->all());
        $this->assertSame([300, 3000, 20400], $rows->pluck('nilai')->all());
        $this->assertSame([1, 1, 2], $rows->pluck('jumlah')->all());

        $one = $this->queries->dailySales(Carbon::parse('2026-12-15'), Carbon::parse('2026-12-15'));
        $this->assertCount(1, $one);
        $this->assertSame(20400, $one[0]['nilai']);
    }

    public function test_sales_by_service_sums_items_before_discount_and_skips_cancelled(): void
    {
        $rows = $this->queries->salesByService(Carbon::parse('2026-12-01'), Carbon::parse('2026-12-15'));

        $this->assertSame(['JL', 'FC'], $rows->pluck('kode')->all()); // urut nilai terbesar
        $jl = $rows->firstWhere('kode', 'JL');
        $fc = $rows->firstWhere('kode', 'FC');
        $this->assertSame([2, 16000, 1], [$jl['qty'], $jl['nilai'], $jl['jumlah_order']]);  // sebelum diskon order
        $this->assertSame([31, 9300, 3], [$fc['qty'], $fc['nilai'], $fc['jumlah_order']]);  // 1 + 10 + 20, batal tidak ikut
    }

    public function test_stock_summary_aggregates_movements_in_period_and_lists_idle_items(): void
    {
        $all = $this->queries->stockSummary(Carbon::parse('2026-12-01'), Carbon::parse('2026-12-15'))->keyBy('nama');

        $a4 = $all['Kertas A4'];
        $this->assertSame(1000, $a4['masuk']);
        $this->assertSame(35, $a4['pemakaian']);        // 1 + 10 + 20 + 2*2; order batal nol bersih
        $this->assertSame(-65, $a4['penyesuaian']);
        $this->assertSame(900, $a4['stok_saat_ini']);
        $this->assertSame('aman', $a4['status']->value);

        $idle = $all['Toner'];
        $this->assertSame([0, 0, 0, 0], [$idle['masuk'], $idle['pemakaian'], $idle['penyesuaian'], $idle['stok_saat_ini']]);
        $this->assertSame('habis', $idle['status']->value);

        $today = $this->queries->stockSummary(Carbon::parse('2026-12-15'), Carbon::parse('2026-12-15'))->keyBy('nama');
        $this->assertSame(0, $today['Kertas A4']['masuk']);   // stok masuk terjadi 1 Desember
        $this->assertSame(24, $today['Kertas A4']['pemakaian']); // 20 + 2*2; 5 dipakai lalu dibatalkan
        $this->assertSame(-65, $today['Kertas A4']['penyesuaian']);
    }

    public function test_low_stock_and_latest_orders(): void
    {
        $low = $this->queries->lowStock();
        $this->assertSame(['Toner'], $low->pluck('nama')->all());

        $this->spiral->forceFill(['stok_saat_ini' => 2])->save();
        $this->assertSame(['Toner', 'Spiral'], $this->queries->lowStock()->pluck('nama')->all()); // habis dulu

        $latest = $this->queries->latestOrders(3);
        $this->assertCount(3, $latest);
        $this->assertTrue($latest->first()->created_at->gte($latest->last()->created_at));
        $this->assertTrue($latest->contains(fn ($o) => $o->status->value === 'batal')); // daftar terbaru menampilkan semua status
    }
}
