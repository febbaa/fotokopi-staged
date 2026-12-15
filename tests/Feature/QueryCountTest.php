<?php

namespace Tests\Feature;

use App\Actions\CreateOrder;
use App\Actions\RecordStockIn;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Halaman daftar utama tidak boleh menambah query seiring bertambahnya data (tanpa N+1). */
class QueryCountTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->service = Service::create([
            'kode' => 'FC', 'nama' => 'Fotokopi', 'category_id' => Category::create(['nama' => 'Cetak'])->id,
            'satuan' => 'lembar', 'harga' => 300,
        ]);
        $this->grow(1);
    }

    /** Tambah data: bahan baru yang dipakai layanan, stok masuk, dan order. */
    private function grow(int $n): void
    {
        foreach (range(1, $n) as $i) {
            $item = Item::create(['nama' => 'Bahan '.Item::count().'-'.$i, 'satuan' => 'pcs', 'stok_minimum' => 5]);
            app(RecordStockIn::class)->execute($item, 50, null, $this->admin);
            $this->service->items()->attach($item->id, ['qty_per_unit' => 1]);
            app(CreateOrder::class)->execute($this->admin, [
                'nama_pelanggan' => 'Pelanggan', 'metode_bayar' => 'tunai', 'status' => 'antri', 'diskon_persen' => 0, 'catatan' => null,
                'lines' => [['service_id' => $this->service->id, 'qty' => 1, 'spesifikasi' => null]],
            ]);
        }
    }

    private function queries(callable $render): int
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $render();

        return count(DB::getQueryLog());
    }

    /** @return array<string, callable> */
    private function pages(): array
    {
        $first = fn () => Order::value('id');

        return [
            'daftar order' => fn () => Livewire::test('pages::orders.index'),
            'detail order' => fn () => Livewire::test('pages::orders.show', ['order' => Order::find($first())]),
            'stok' => fn () => Livewire::test('pages::stok.index'),
            'opname' => fn () => Livewire::test('pages::stok.opname'),
            'dashboard' => fn () => Livewire::test('pages::dashboard'),
            'laporan penjualan' => fn () => Livewire::test('pages::laporan.penjualan'),
            'laporan layanan' => fn () => Livewire::test('pages::laporan.layanan'),
            'laporan stok' => fn () => Livewire::test('pages::laporan.stok'),
            'master layanan' => fn () => Livewire::test('pages::master.services'),
            'master bahan' => fn () => Livewire::test('pages::master.items'),
        ];
    }

    public function test_pages_do_not_add_queries_as_data_grows(): void
    {
        $this->actingAs($this->admin);
        $pages = $this->pages();

        $small = array_map(fn ($render) => $this->queries($render), $pages);
        $this->grow(12);
        $large = array_map(fn ($render) => $this->queries($render), $pages);

        foreach ($small as $name => $count) {
            $this->assertSame($count, $large[$name], "N+1 di halaman $name: $count query dengan 1 order, {$large[$name]} dengan 13 order");
        }
    }
}
