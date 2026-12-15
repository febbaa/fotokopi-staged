<?php

namespace Tests\Feature;

use App\Actions\CreateOrder;
use App\Actions\RecordStockIn;
use App\Enums\OrderStatus;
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

class OrderPagesTest extends TestCase
{
    use RefreshDatabase;

    private Item $a4;

    private Service $fc;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->a4 = Item::create(['nama' => 'Kertas A4', 'satuan' => 'lembar', 'stok_minimum' => 10]);
        app(RecordStockIn::class)->execute($this->a4, 100, null, $admin);

        $this->fc = Service::create([
            'kode' => 'FC', 'nama' => 'Fotokopi A4', 'category_id' => Category::create(['nama' => 'Cetak'])->id,
            'satuan' => 'lembar', 'harga' => 300,
        ]);
        $this->fc->items()->attach($this->a4->id, ['qty_per_unit' => 1]);
    }

    private function as(Role $role): User
    {
        return tap(User::factory()->create(['role' => $role]), fn ($u) => $this->actingAs($u));
    }

    private function makeOrder(int $qty = 1, array $extra = []): Order
    {
        return app(CreateOrder::class)->execute(User::where('role', Role::Admin)->first(), $extra + [
            'nama_pelanggan' => null, 'metode_bayar' => 'tunai', 'status' => 'antri', 'diskon_persen' => 0, 'catatan' => null,
            'lines' => [['service_id' => $this->fc->id, 'qty' => $qty, 'spesifikasi' => null]],
        ]);
    }

    public function test_order_pages_access_per_role(): void
    {
        $order = $this->makeOrder();
        $urls = ['/order', '/order/baru', "/order/{$order->id}"];

        $this->as(Role::Owner);
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }

        foreach ([Role::Staff, Role::Admin] as $role) {
            $this->as($role);
            foreach ($urls as $url) {
                $this->get($url)->assertOk();
            }
        }

        auth()->logout();
        $this->get('/order')->assertRedirect('/masuk');
    }

    public function test_create_form_saves_order_and_deducts_stock(): void
    {
        $this->as(Role::Staff);

        Livewire::test('pages::orders.create')
            ->set('nama_pelanggan', 'Siti')
            ->set('lines.0.service_id', $this->fc->id)->set('lines.0.qty', 20)
            ->set('diskon_persen', 10)->set('status', 'selesai')
            ->call('save')->assertHasNoErrors()->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(5400, $order->total);
        $this->assertSame(600, $order->diskon);
        $this->assertSame(OrderStatus::Selesai, $order->status);
        $this->assertSame(80, $this->a4->fresh()->stok_saat_ini);
    }

    public function test_create_form_shows_stock_shortage_and_validates(): void
    {
        $this->as(Role::Staff);

        Livewire::test('pages::orders.create')
            ->set('lines.0.service_id', $this->fc->id)->set('lines.0.qty', 101)
            ->call('save')->assertHasErrors('stok')->assertSee('Kertas A4')->assertSee('sisa 100 lembar');

        Livewire::test('pages::orders.create')->call('save')->assertHasErrors('lines.0.service_id');
        Livewire::test('pages::orders.create')
            ->set('lines.0.service_id', $this->fc->id)->set('lines.0.qty', 0)->call('save')->assertHasErrors('lines.0.qty');
        Livewire::test('pages::orders.create')
            ->set('lines.0.service_id', $this->fc->id)->set('diskon_persen', 150)->call('save')->assertHasErrors('diskon_persen');

        $this->assertSame(0, Order::count());
        $this->assertSame(100, $this->a4->fresh()->stok_saat_ini);
    }

    public function test_owner_cannot_save_order(): void
    {
        $this->as(Role::Owner);

        Livewire::test('pages::orders.create')
            ->set('lines.0.service_id', $this->fc->id)->call('save')->assertForbidden();

        $this->assertSame(0, Order::count());
    }

    public function test_list_filters_by_status_search_and_date(): void
    {
        $this->as(Role::Staff);
        $lama = $this->makeOrder(1, ['nama_pelanggan' => 'Andi Lama']);
        $lama->forceFill(['created_at' => '2026-12-01 10:00:00'])->save();
        $baru = $this->makeOrder(1, ['nama_pelanggan' => 'Budi Baru', 'status' => 'proses']);

        Livewire::test('pages::orders.index')->assertSee($lama->nomor)->assertSee($baru->nomor)
            ->set('status', 'proses')->assertSee($baru->nomor)->assertDontSee($lama->nomor)
            ->set('status', '')->set('cari', 'andi')->assertSee($lama->nomor)->assertDontSee($baru->nomor)
            ->set('cari', '')->set('dari', '2026-12-10')->assertSee($baru->nomor)->assertDontSee($lama->nomor)
            ->set('dari', '')->set('sampai', '2026-12-05')->assertSee($lama->nomor)->assertDontSee($baru->nomor);
    }

    public function test_list_has_no_n_plus_one(): void
    {
        $this->as(Role::Staff);
        $count = function () {
            DB::enableQueryLog();
            DB::flushQueryLog();
            Livewire::test('pages::orders.index');

            return count(DB::getQueryLog());
        };

        $this->makeOrder();
        $withOne = $count();
        foreach (range(1, 8) as $_) {
            $this->makeOrder();
        }

        $this->assertSame($withOne, $count());
    }

    public function test_staff_moves_status_forward_but_cannot_go_back_or_cancel(): void
    {
        $order = $this->makeOrder();
        $this->as(Role::Staff);

        $page = Livewire::test('pages::orders.show', ['order' => $order])
            ->call('changeStatus', 'selesai')->assertHasNoErrors();
        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);

        $page->call('changeStatus', 'antri')->assertForbidden();
        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);

        Livewire::test('pages::orders.show', ['order' => $order])
            ->set('alasan', 'coba')->call('cancel')->assertForbidden();
        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);
        $this->assertSame(99, $this->a4->fresh()->stok_saat_ini);
    }

    public function test_admin_cancels_with_reason_and_stock_returns(): void
    {
        $order = $this->makeOrder(10);
        $this->as(Role::Admin);
        $this->assertSame(90, $this->a4->fresh()->stok_saat_ini);

        Livewire::test('pages::orders.show', ['order' => $order])
            ->call('cancel')->assertHasErrors('alasan')
            ->set('alasan', 'Pelanggan salah pesan')->call('cancel')->assertHasNoErrors()
            ->assertSee('Pelanggan salah pesan');

        $this->assertSame(OrderStatus::Batal, $order->fresh()->status);
        $this->assertSame(100, $this->a4->fresh()->stok_saat_ini);

        // Admin bisa memundurkan status order aktif.
        $aktif = $this->makeOrder(1, ['status' => 'selesai']);
        Livewire::test('pages::orders.show', ['order' => $aktif])->call('changeStatus', 'antri')->assertHasNoErrors();
        $this->assertSame(OrderStatus::Antri, $aktif->fresh()->status);
    }
}
