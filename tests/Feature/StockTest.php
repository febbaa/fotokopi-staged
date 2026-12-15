<?php

namespace Tests\Feature;

use App\Actions\RecordStockIn;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Item;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    private function as(Role $role): User
    {
        return tap(User::factory()->create(['role' => $role]), fn ($u) => $this->actingAs($u));
    }

    public function test_stock_in_adds_balance_and_writes_one_movement(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $item = Item::create(['nama' => 'Kertas A4', 'satuan' => 'lembar', 'stok_minimum' => 10]);

        app(RecordStockIn::class)->execute($item, 500, 'Supplier Maju', $admin);
        app(RecordStockIn::class)->execute($item, 250, null, $admin);

        $this->assertSame(750, $item->fresh()->stok_saat_ini);
        $this->assertSame(2, StockMovement::count());
        $m = StockMovement::oldest('id')->first();
        $this->assertSame(StockMovementType::Masuk, $m->tipe);
        $this->assertSame(500, $m->qty);
        $this->assertSame('Supplier Maju', $m->catatan);
        $this->assertSame($admin->id, $m->user_id);
    }

    public function test_stock_in_rejects_non_positive_quantity_without_side_effects(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $item = Item::create(['nama' => 'Kertas A4', 'satuan' => 'lembar']);

        foreach ([0, -5] as $qty) {
            try {
                app(RecordStockIn::class)->execute($item, $qty, null, $admin);
                $this->fail('Jumlah tidak valid harus ditolak.');
            } catch (ValidationException) {
            }
        }

        $this->assertSame(0, $item->fresh()->stok_saat_ini);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_status_follows_minimum(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $item = Item::create(['nama' => 'Toner', 'satuan' => 'pcs', 'stok_minimum' => 5])->fresh();
        $this->assertSame('habis', $item->status()->value);

        app(RecordStockIn::class)->execute($item, 5, null, $admin);
        $this->assertSame('menipis', $item->fresh()->status()->value);

        app(RecordStockIn::class)->execute($item, 1, null, $admin);
        $this->assertSame('aman', $item->fresh()->status()->value);
    }

    public function test_stock_page_access_per_role(): void
    {
        foreach ([Role::Owner, Role::Admin, Role::Staff] as $role) {
            $this->as($role);
            $this->get('/stok')->assertOk();
        }

        auth()->logout();
        $this->get('/stok')->assertRedirect('/masuk');
    }

    public function test_only_admin_can_record_stock_in(): void
    {
        $item = Item::create(['nama' => 'Kertas A4', 'satuan' => 'lembar']);

        foreach ([Role::Owner, Role::Staff] as $role) {
            $this->as($role);
            Livewire::test('pages::stok.index')
                ->set('item_id', $item->id)->set('qty', 100)->call('save')->assertForbidden();
        }

        $this->assertSame(0, $item->fresh()->stok_saat_ini);

        $this->as(Role::Admin);
        Livewire::test('pages::stok.index')
            ->set('item_id', $item->id)->set('qty', 100)->set('catatan', 'Toko Sinar')
            ->call('save')->assertHasNoErrors();

        $this->assertSame(100, $item->fresh()->stok_saat_ini);
    }

    public function test_stock_in_form_validation(): void
    {
        $this->as(Role::Admin);
        $aktif = Item::create(['nama' => 'Kertas A4', 'satuan' => 'lembar']);
        $mati = Item::create(['nama' => 'Lama', 'satuan' => 'pcs', 'aktif' => false]);

        Livewire::test('pages::stok.index')->call('save')->assertHasErrors(['item_id', 'qty']);
        Livewire::test('pages::stok.index')->set('item_id', $aktif->id)->set('qty', 0)->call('save')->assertHasErrors('qty');
        Livewire::test('pages::stok.index')->set('item_id', $mati->id)->set('qty', 5)->call('save')->assertHasErrors('item_id');

        $this->assertSame(0, StockMovement::count());
    }

    public function test_seeded_stock_goes_through_ledger_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $orders = Order::count();
        $movements = StockMovement::count();
        $this->seed(DatabaseSeeder::class);
        $this->assertGreaterThan(0, $orders);
        $this->assertSame(today()->subDays(2)->toDateString(), Order::min('created_at') ? substr(Order::min('created_at'), 0, 10) : null);
        $this->assertSame(today()->toDateString(), substr(Order::max('created_at'), 0, 10));
        $this->assertStringStartsWith('OR-'.today()->format('Ymd').'-0001', Order::whereDate('created_at', today())->orderBy('id')->value('nomor'));
        $this->assertSame($orders, Order::count());
        $this->assertSame($movements, StockMovement::count());

        $this->assertGreaterThan(0, StockMovement::count());
        foreach (Item::all() as $item) {
            $this->assertSame((int) StockMovement::where('item_id', $item->id)->sum('qty'), $item->stok_saat_ini);
        }
        $this->assertTrue(Item::all()->contains(fn (Item $i) => $i->status()->value === 'menipis'));
    }
}
