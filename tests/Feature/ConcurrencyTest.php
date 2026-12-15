<?php

namespace Tests\Feature;

use App\Actions\RecordStockIn;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Service;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Permintaan benar-benar bersamaan: beberapa proses PHP terpisah memakai database test yang sama.
 * Memakai DatabaseMigrations (bukan RefreshDatabase) agar data ter-commit dan terlihat oleh proses lain.
 */
#[Group('concurrency')]
class ConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    private User $admin;

    private Item $item;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->item = Item::create(['nama' => 'Kertas A4', 'satuan' => 'lembar', 'stok_minimum' => 10]);
        $this->service = Service::create([
            'kode' => 'FC', 'nama' => 'Fotokopi', 'category_id' => Category::create(['nama' => 'Cetak'])->id,
            'satuan' => 'lembar', 'harga' => 300,
        ]);
        $this->service->items()->attach($this->item->id, ['qty_per_unit' => 1]);
    }

    /**
     * Jalankan $count proses yang masing-masing membuat order berisi $qty lembar, mulai pada detik yang sama.
     *
     * @return array<int, array<string, mixed>>
     */
    private function placeOrdersConcurrently(int $count, int $qty): array
    {
        $startAt = microtime(true) + 6; // waktu tunggu agar semua proses selesai booting sebelum mulai
        $processes = [];
        foreach (range(1, $count) as $_) {
            $process = new Process(
                [PHP_BINARY, base_path('tests/Support/concurrent-order.php'), $this->service->id, $this->admin->id, $qty, (string) $startAt],
                base_path(),
                ['APP_ENV' => 'testing'],
            );
            $process->setTimeout(90)->start();
            $processes[] = $process;
        }

        return array_map(function (Process $p) {
            $p->wait();
            $result = json_decode($p->getOutput(), true);
            $this->assertIsArray($result, 'Proses anak gagal: '.$p->getOutput().$p->getErrorOutput());
            $this->assertArrayNotHasKey('fatal', $result, $result['fatal'] ?? '');

            return $result;
        }, $processes);
    }

    private function assertLedgerMatchesBalance(): void
    {
        $item = $this->item->fresh();
        $this->assertGreaterThanOrEqual(0, $item->stok_saat_ini);
        $this->assertSame((int) StockMovement::where('item_id', $item->id)->sum('qty'), $item->stok_saat_ini);
    }

    public function test_concurrent_orders_cannot_oversell_stock(): void
    {
        app(RecordStockIn::class)->execute($this->item, 10, null, $this->admin);

        // 4 order serentak masing-masing butuh 8 lembar dari stok 10: hanya satu boleh lolos.
        $results = $this->placeOrdersConcurrently(4, 8);

        $this->assertCount(1, array_filter($results, fn ($r) => $r['ok']), json_encode($results));
        foreach (array_filter($results, fn ($r) => ! $r['ok']) as $rejected) {
            $this->assertStringContainsString('Kertas A4', $rejected['errors']['stok'][0]);
        }
        $this->assertSame(1, Order::count());
        $this->assertSame(2, $this->item->fresh()->stok_saat_ini);
        $this->assertLedgerMatchesBalance();
    }

    public function test_concurrent_orders_use_up_stock_exactly_without_going_negative(): void
    {
        app(RecordStockIn::class)->execute($this->item, 12, null, $this->admin);

        // 6 order serentak masing-masing 4 lembar dari stok 12: tepat tiga yang lolos, stok berakhir 0.
        $results = $this->placeOrdersConcurrently(6, 4);

        $this->assertCount(3, array_filter($results, fn ($r) => $r['ok']), json_encode($results));
        $this->assertSame(3, Order::count());
        $this->assertSame(0, $this->item->fresh()->stok_saat_ini);
        $this->assertLedgerMatchesBalance();
    }

    public function test_concurrent_orders_get_unique_sequential_numbers(): void
    {
        app(RecordStockIn::class)->execute($this->item, 1000, null, $this->admin);

        $results = $this->placeOrdersConcurrently(6, 1);

        $this->assertCount(6, array_filter($results, fn ($r) => $r['ok']), json_encode($results));
        $expected = array_map(fn ($n) => 'OR-'.now()->format('Ymd').'-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT), range(1, 6));
        $numbers = Order::orderBy('nomor')->pluck('nomor')->all();
        $this->assertSame($expected, $numbers);
        $this->assertSame(994, $this->item->fresh()->stok_saat_ini);
        $this->assertLedgerMatchesBalance();
    }
}
