<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Item;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function as(Role $role): User
    {
        return tap(User::factory()->create(['role' => $role]), fn ($u) => $this->actingAs($u));
    }

    public function test_only_admin_can_open_master_pages(): void
    {
        foreach (['layanan', 'kategori', 'bahan', 'pengguna'] as $page) {
            foreach ([Role::Owner, Role::Staff] as $role) {
                $this->as($role);
                $this->get("/master/$page")->assertForbidden();
            }
            $this->as(Role::Admin);
            $this->get("/master/$page")->assertOk();
        }
    }

    public function test_category_create_edit_toggle(): void
    {
        $this->as(Role::Admin);

        Livewire::test('pages::master.categories')
            ->call('create')->set('nama', 'Cetak')->call('save')->assertHasNoErrors();
        $cat = Category::firstOrFail();

        Livewire::test('pages::master.categories')
            ->call('create')->set('nama', 'Cetak')->call('save')->assertHasErrors('nama'); // duplikat
        Livewire::test('pages::master.categories')
            ->call('edit', $cat->id)->set('nama', 'Cetak Digital')->call('save')->assertHasNoErrors()
            ->call('toggle', $cat->id);

        $this->assertSame('Cetak Digital', $cat->fresh()->nama);
        $this->assertFalse($cat->fresh()->aktif);
    }

    public function test_item_form_never_sets_stock(): void
    {
        $this->as(Role::Admin);

        Livewire::test('pages::master.items')
            ->call('create')->set('nama', 'Kertas A4')->set('satuan', 'lembar')->set('stok_minimum', 50)
            ->call('save')->assertHasNoErrors();

        $this->assertSame(0, Item::firstOrFail()->stok_saat_ini);
    }

    public function test_service_saves_with_ingredient_mapping_and_rejects_duplicates(): void
    {
        $this->as(Role::Admin);
        $cat = Category::create(['nama' => 'Cetak']);
        $a4 = Item::create(['nama' => 'Kertas A4', 'satuan' => 'lembar']);
        $toner = Item::create(['nama' => 'Toner', 'satuan' => 'pcs']);

        $form = fn () => Livewire::test('pages::master.services')
            ->call('create')->set('kode', 'PR-BW')->set('nama', 'Print BW')->set('category_id', $cat->id)
            ->set('satuan', 'lembar')->set('harga', 500);

        $form()->set('satuan', 'lbr')->call('save')->assertHasErrors('satuan');

        $form()->set('bahan', [
            ['item_id' => $a4->id, 'qty_per_unit' => 1],
            ['item_id' => $a4->id, 'qty_per_unit' => 2],
        ])->call('save')->assertHasErrors('bahan.0.item_id');

        $form()->set('bahan', [
            ['item_id' => $a4->id, 'qty_per_unit' => 1],
            ['item_id' => $toner->id, 'qty_per_unit' => 3],
        ])->call('save')->assertHasNoErrors();

        $service = Service::with('items')->firstOrFail();
        $this->assertSame(500, $service->harga);
        $this->assertEquals([1, 3], $service->items->sortBy('id')->pluck('pivot.qty_per_unit')->values()->all());

        // Ubah: mapping diganti (sync), harga lama order tidak terkait di sini.
        Livewire::test('pages::master.services')
            ->call('edit', $service->id)->set('bahan', [['item_id' => $toner->id, 'qty_per_unit' => 2]])
            ->call('save')->assertHasNoErrors();
        $this->assertCount(1, $service->fresh()->items);
    }

    public function test_user_create_hashes_password_and_admin_cannot_lock_self(): void
    {
        $admin = $this->as(Role::Admin);

        Livewire::test('pages::master.users')
            ->call('create')->set('name', 'Budi')->set('email', 'budi@x.test')->set('password', 'rahasia123')
            ->set('role', 'staff')->call('save')->assertHasNoErrors();
        $budi = User::where('email', 'budi@x.test')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $budi->password));
        $this->assertSame(Role::Staff, $budi->role);

        Livewire::test('pages::master.users')
            ->call('create')->set('name', 'X')->set('email', 'x@x.test')->set('password', 'pendek')
            ->call('save')->assertHasErrors('password');

        Livewire::test('pages::master.users')
            ->call('edit', $admin->id)->set('role', 'staff')->set('aktif', false)->call('save');
        $this->assertSame(Role::Admin, $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->aktif);

        Livewire::test('pages::master.users')->call('toggle', $admin->id);
        $this->assertTrue($admin->fresh()->aktif);
    }
}
