<?php

namespace Tests\Feature;

use App\Actions\MoveStock;
use App\Actions\PerformStockOpname;
use App\Actions\RecordStockIn;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class StockOpnameTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Item $a4;

    private Item $toner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->a4 = Item::create(['nama' => 'Kertas A4', 'satuan' => 'lembar', 'stok_minimum' => 10]);
        $this->toner = Item::create(['nama' => 'Toner', 'satuan' => 'pcs', 'stok_minimum' => 2]);
        app(RecordStockIn::class)->execute($this->a4, 100, null, $this->admin);
        app(RecordStockIn::class)->execute($this->toner, 8, null, $this->admin);
    }

    private function opname(array $counts, string $alasan = 'Opname akhir bulan'): Collection
    {
        return app(PerformStockOpname::class)->execute($counts, $alasan, $this->admin);
    }

    public function test_shortage_and_surplus_create_signed_adjustment_movements(): void
    {
        $this->opname([$this->a4->id => 92, $this->toner->id => 11]);

        $this->assertSame(92, $this->a4->fresh()->stok_saat_ini);
        $this->assertSame(11, $this->toner->fresh()->stok_saat_ini);

        $m = StockMovement::where('tipe', StockMovementType::Penyesuaian)->get()->keyBy('item_id');
        $this->assertCount(2, $m);
        $this->assertSame(-8, $m[$this->a4->id]->qty);
        $this->assertSame(3, $m[$this->toner->id]->qty);
        $this->assertSame('Opname: Opname akhir bulan', $m[$this->a4->id]->catatan);
        $this->assertSame($this->admin->id, $m[$this->a4->id]->user_id);
    }

    public function test_matching_count_makes_no_movement_and_zero_is_valid(): void
    {
        $result = $this->opname([$this->a4->id => 100, $this->toner->id => 0]);

        $this->assertCount(1, $result); // hanya toner (8 -> 0); A4 sama, dilewati
        $this->assertSame(100, $this->a4->fresh()->stok_saat_ini);
        $this->assertSame(0, $this->toner->fresh()->stok_saat_ini);
        $this->assertSame(1, StockMovement::where('tipe', StockMovementType::Penyesuaian)->count());
    }

    public function test_difference_is_computed_from_current_balance_not_from_a_stale_view(): void
    {
        // Pemakaian terjadi setelah halaman dibuka: saldo sekarang 60, bukan 100.
        app(MoveStock::class)->execute($this->a4->fresh(), StockMovementType::KeluarOrder, -40, $this->admin);

        $this->opname([$this->a4->id => 55]);

        $this->assertSame(-5, StockMovement::where('tipe', StockMovementType::Penyesuaian)->value('qty'));
        $this->assertSame(55, $this->a4->fresh()->stok_saat_ini);
    }

    public function test_invalid_input_is_rejected_without_side_effects(): void
    {
        $cases = [
            'negatif' => [[$this->a4->id => -1], 'Alasan'],
            'bukan angka' => [[$this->a4->id => 'abc'], 'Alasan'],
            'pecahan' => [[$this->a4->id => 1.5], 'Alasan'],
            'bahan tidak ada' => [[9999 => 5], 'Alasan'],
            'kosong' => [[], 'Alasan'],
            'tanpa alasan' => [[$this->a4->id => 50], ''],
            'alasan spasi' => [[$this->a4->id => 50], '   '],
            'alasan terlalu panjang' => [[$this->a4->id => 50], str_repeat('x', 201)],
        ];

        foreach ($cases as $name => [$counts, $alasan]) {
            try {
                $this->opname($counts, $alasan);
                $this->fail("Harus ditolak: $name");
            } catch (ValidationException) {
            }
        }

        $this->assertSame(100, $this->a4->fresh()->stok_saat_ini);
        $this->assertSame(0, StockMovement::where('tipe', StockMovementType::Penyesuaian)->count());
    }

    public function test_one_bad_row_rolls_back_the_whole_opname(): void
    {
        try {
            $this->opname([$this->a4->id => 50, 9999 => 5]);
            $this->fail('Harus ditolak.');
        } catch (ValidationException) {
        }

        $this->assertSame(100, $this->a4->fresh()->stok_saat_ini);
    }

    public function test_ledger_still_matches_balance_after_opname(): void
    {
        $this->opname([$this->a4->id => 70, $this->toner->id => 20]);

        foreach ([$this->a4, $this->toner] as $item) {
            $this->assertSame((int) StockMovement::where('item_id', $item->id)->sum('qty'), $item->fresh()->stok_saat_ini);
        }
    }

    public function test_opname_page_is_admin_only(): void
    {
        foreach ([Role::Owner, Role::Staff] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get('/stok/opname')->assertForbidden();
            Livewire::test('pages::stok.opname')->set('alasan', 'x')->set("fisik.{$this->a4->id}", 1)->call('save')->assertForbidden();
        }
        $this->assertSame(100, $this->a4->fresh()->stok_saat_ini);

        $this->actingAs($this->admin);
        $this->get('/stok/opname')->assertOk()->assertSee('Kertas A4');
    }

    public function test_opname_page_saves_only_filled_rows_and_validates(): void
    {
        $this->actingAs($this->admin);

        Livewire::test('pages::stok.opname')->set("fisik.{$this->a4->id}", 90)->call('save')->assertHasErrors('alasan');
        Livewire::test('pages::stok.opname')->set('alasan', 'Cek')->call('save')->assertHasErrors('fisik');
        Livewire::test('pages::stok.opname')->set('alasan', 'Cek')->set("fisik.{$this->a4->id}", -3)->call('save')->assertHasErrors("fisik.{$this->a4->id}");
        $this->assertSame(0, StockMovement::where('tipe', StockMovementType::Penyesuaian)->count());

        Livewire::test('pages::stok.opname')
            ->set('alasan', 'Opname Desember')->set("fisik.{$this->a4->id}", 90)->set("fisik.{$this->toner->id}", '')
            ->call('save')->assertHasNoErrors()->assertSee('Kertas A4')->assertSee('-10');

        // Hitungan sama dengan sistem: tersimpan tanpa mutasi dan pesannya tampil.
        Livewire::test('pages::stok.opname')
            ->set('alasan', 'Cek ulang')->set("fisik.{$this->a4->id}", 90)->call('save')->assertHasNoErrors()
            ->assertSee('tidak ada penyesuaian');
        $this->assertSame(1, StockMovement::where('tipe', StockMovementType::Penyesuaian)->count());

        $this->assertSame(90, $this->a4->fresh()->stok_saat_ini);
        $this->assertSame(8, $this->toner->fresh()->stok_saat_ini); // dikosongkan = tidak dihitung
        $this->assertSame(1, StockMovement::where('tipe', StockMovementType::Penyesuaian)->count());
    }
}
