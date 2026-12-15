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
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Matriks hak akses PRD bagian 5: peran x halaman, peran x aksi. Satu tempat untuk melihat seluruh aturan. */
class PermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Item $item;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->item = Item::create(['nama' => 'Kertas A4', 'satuan' => 'lembar', 'stok_minimum' => 10]);
        app(RecordStockIn::class)->execute($this->item, 100, null, $this->admin);
        $this->service = Service::create([
            'kode' => 'FC', 'nama' => 'Fotokopi', 'category_id' => Category::create(['nama' => 'Cetak'])->id,
            'satuan' => 'lembar', 'harga' => 300,
        ]);
        $this->service->items()->attach($this->item->id, ['qty_per_unit' => 1]);
    }

    public static function roles(): array
    {
        return ['owner' => [Role::Owner], 'admin' => [Role::Admin], 'staff' => [Role::Staff]];
    }

    private function makeOrder(string $status = 'antri'): Order
    {
        return app(CreateOrder::class)->execute($this->admin, [
            'nama_pelanggan' => null, 'metode_bayar' => 'tunai', 'status' => $status, 'diskon_persen' => 0, 'catatan' => null,
            'lines' => [['service_id' => $this->service->id, 'qty' => 1, 'spesifikasi' => null]],
        ]);
    }

    #[DataProvider('roles')]
    public function test_gate_matrix(Role $role): void
    {
        $allowed = [
            'view-reports' => [Role::Owner, Role::Admin],
            'manage-orders' => [Role::Admin, Role::Staff],
            'cancel-order' => [Role::Admin],
            'revert-order-status' => [Role::Admin],
            'manage-master' => [Role::Admin],
            'manage-stock' => [Role::Admin],
            'view-stock' => [Role::Owner, Role::Admin, Role::Staff],
            'manage-users' => [Role::Admin],
        ];

        $user = User::factory()->create(['role' => $role]);
        $inactive = User::factory()->create(['role' => $role, 'aktif' => false]);

        foreach ($allowed as $ability => $roles) {
            $this->assertSame(in_array($role, $roles, true), Gate::forUser($user)->allows($ability), "$role->value / $ability");
            $this->assertFalse(Gate::forUser($inactive)->allows($ability), "nonaktif $role->value / $ability");
        }
    }

    #[DataProvider('roles')]
    public function test_page_matrix(Role $role): void
    {
        $order = $this->makeOrder();
        $this->actingAs(User::factory()->create(['role' => $role]));

        $pages = [
            '/' => [Role::Owner, Role::Admin, Role::Staff],
            '/dashboard' => [Role::Owner, Role::Admin],
            '/laporan/penjualan' => [Role::Owner, Role::Admin],
            '/laporan/layanan' => [Role::Owner, Role::Admin],
            '/laporan/stok' => [Role::Owner, Role::Admin],
            '/order' => [Role::Admin, Role::Staff],
            '/order/baru' => [Role::Admin, Role::Staff],
            "/order/{$order->id}" => [Role::Admin, Role::Staff],
            '/stok' => [Role::Owner, Role::Admin, Role::Staff],
            '/stok/opname' => [Role::Admin],
            '/master/layanan' => [Role::Admin],
            '/master/kategori' => [Role::Admin],
            '/master/bahan' => [Role::Admin],
            '/master/pengguna' => [Role::Admin],
        ];

        foreach ($pages as $url => $roles) {
            $response = $this->get($url);
            in_array($role, $roles, true) ? $response->assertOk() : $response->assertForbidden();
        }
    }

    #[DataProvider('roles')]
    public function test_action_matrix(Role $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));
        $target = User::factory()->create(['role' => Role::Staff]);
        $spare = Service::create(['kode' => 'SP', 'nama' => 'Cadangan', 'category_id' => $this->service->category_id, 'satuan' => 'lembar', 'harga' => 100]);
        $forward = $this->makeOrder();
        $backward = $this->makeOrder('selesai');
        $toCancel = $this->makeOrder();
        $stock = fn () => $this->item->fresh()->stok_saat_ini;
        $orders = Order::count();

        // [nama, aksi, efek terjadi?, peran yang boleh]
        $cases = [
            ['kategori simpan', fn () => Livewire::test('pages::master.categories')->call('create')->set('nama', 'Baru')->call('save'),
                fn () => Category::where('nama', 'Baru')->exists(), [Role::Admin]],
            ['bahan simpan', fn () => Livewire::test('pages::master.items')->call('create')->set('nama', 'Bahan Baru')->call('save'),
                fn () => Item::where('nama', 'Bahan Baru')->exists(), [Role::Admin]],
            ['layanan nonaktifkan', fn () => Livewire::test('pages::master.services')->call('toggle', $spare->id),
                fn () => ! $spare->fresh()->aktif, [Role::Admin]],
            ['pengguna simpan', fn () => Livewire::test('pages::master.users')->call('create')->set('name', 'Baru')
                ->set('email', 'baru@x.test')->set('password', 'rahasia123')->set('role', 'staff')->call('save'),
                fn () => User::where('email', 'baru@x.test')->exists(), [Role::Admin]],
            ['pengguna nonaktifkan', fn () => Livewire::test('pages::master.users')->call('toggle', $target->id),
                fn () => ! $target->fresh()->aktif, [Role::Admin]],
            ['stok masuk', fn () => Livewire::test('pages::stok.index')->set('item_id', $this->item->id)->set('qty', 50)->call('save'),
                fn () => $stock() === 100 - 3 + 50, [Role::Admin]],
            ['opname', fn () => Livewire::test('pages::stok.opname')->set('alasan', 'Cek')->set("fisik.{$this->item->id}", 1)->call('save'),
                fn () => $stock() === 1, [Role::Admin]],
            ['buat order', fn () => Livewire::test('pages::orders.create')->set('lines.0.service_id', $this->service->id)->call('save'),
                fn () => Order::count() > $orders, [Role::Admin, Role::Staff]],
            ['status maju', fn () => Livewire::test('pages::orders.show', ['order' => $forward])->call('changeStatus', 'proses'),
                fn () => $forward->fresh()->status === OrderStatus::Proses, [Role::Admin, Role::Staff]],
            ['status mundur', fn () => Livewire::test('pages::orders.show', ['order' => $backward])->call('changeStatus', 'antri'),
                fn () => $backward->fresh()->status === OrderStatus::Antri, [Role::Admin]],
            ['batalkan order', fn () => Livewire::test('pages::orders.show', ['order' => $toCancel])->set('alasan', 'Uji')->call('cancel'),
                fn () => $toCancel->fresh()->status === OrderStatus::Batal, [Role::Admin]],
        ];

        foreach ($cases as [$name, $act, $happened, $roles]) {
            $permitted = in_array($role, $roles, true);
            $result = $act();

            $permitted ? $result->assertOk() : $result->assertForbidden();
            $this->assertSame($permitted, $happened(), "$role->value / $name");
        }
    }
}
