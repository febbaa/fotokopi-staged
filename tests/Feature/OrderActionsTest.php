<?php

namespace Tests\Feature;

use App\Actions\CancelOrder;
use App\Actions\ChangeOrderStatus;
use App\Actions\CreateOrder;
use App\Actions\RecordStockIn;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Service;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private Item $a4;

    private Item $spiral;

    private Service $fc;

    private Service $jilid;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->staff = User::factory()->create(['role' => Role::Staff]);
        $kategori = Category::create(['nama' => 'Cetak']);

        $this->a4 = Item::create(['nama' => 'Kertas A4', 'satuan' => 'lembar', 'stok_minimum' => 10]);
        $this->spiral = Item::create(['nama' => 'Spiral', 'satuan' => 'pcs', 'stok_minimum' => 2]);
        app(RecordStockIn::class)->execute($this->a4, 100, null, $this->admin);
        app(RecordStockIn::class)->execute($this->spiral, 10, null, $this->admin);

        // Fotokopi memakai 1 lembar/halaman; jilid memakai 2 lembar A4 + 1 spiral per buku.
        $this->fc = Service::create(['kode' => 'FC', 'nama' => 'Fotokopi A4', 'category_id' => $kategori->id, 'satuan' => 'lembar', 'harga' => 300]);
        $this->fc->items()->attach($this->a4->id, ['qty_per_unit' => 1]);
        $this->jilid = Service::create(['kode' => 'JL', 'nama' => 'Jilid Spiral', 'category_id' => $kategori->id, 'satuan' => 'buku', 'harga' => 8000]);
        $this->jilid->items()->attach([$this->a4->id => ['qty_per_unit' => 2], $this->spiral->id => ['qty_per_unit' => 1]]);
    }

    private function order(array $lines, array $extra = [], ?User $by = null): Order
    {
        return app(CreateOrder::class)->execute($by ?? $this->staff, $extra + [
            'nama_pelanggan' => 'Budi',
            'metode_bayar' => 'tunai',
            'status' => 'antri',
            'diskon_persen' => 0,
            'catatan' => null,
            'lines' => $lines,
        ]);
    }

    private function line(Service $s, int $qty, ?string $spek = null): array
    {
        return ['service_id' => $s->id, 'qty' => $qty, 'spesifikasi' => $spek];
    }

    public function test_create_order_deducts_stock_per_ingredient_across_lines(): void
    {
        $order = $this->order([$this->line($this->fc, 10), $this->line($this->jilid, 3, 'Cover biru')]);

        // A4: 10 (fotokopi) + 3*2 (jilid) = 16; spiral: 3.
        $this->assertSame(84, $this->a4->fresh()->stok_saat_ini);
        $this->assertSame(7, $this->spiral->fresh()->stok_saat_ini);

        $out = StockMovement::where('tipe', StockMovementType::KeluarOrder)->get();
        $this->assertCount(2, $out); // satu mutasi per bahan, bukan per baris
        $this->assertEqualsCanonicalizing([-16, -3], $out->pluck('qty')->all());
        $this->assertTrue($out->every(fn ($m) => $m->order_id === $order->id && $m->user_id === $this->staff->id));

        $this->assertSame($this->staff->id, $order->dibuat_oleh);
        $this->assertSame(3000 + 24000, $order->total);
        $this->assertSame('Cover biru', $order->items->firstWhere('service_id', $this->jilid->id)->spesifikasi);
    }

    public function test_price_and_name_are_snapshotted(): void
    {
        $order = $this->order([$this->line($this->fc, 10)]);

        $this->fc->update(['harga' => 999, 'nama' => 'Nama baru']);

        $item = $order->fresh()->items->first();
        $this->assertSame(300, $item->harga_satuan);
        $this->assertSame('Fotokopi A4', $item->nama_snapshot);
        $this->assertSame(3000, $item->subtotal);
        $this->assertSame(3000, $order->fresh()->total);
    }

    public function test_percent_discount_floors_to_whole_rupiah(): void
    {
        $order = $this->order([$this->line($this->fc, 11)], ['diskon_persen' => 10]); // subtotal 3300

        $this->assertSame(330, $order->diskon);
        $this->assertSame(2970, $order->total);

        $odd = $this->order([$this->line($this->fc, 1)], ['diskon_persen' => 15]); // 300 * 15% = 45
        $this->assertSame(45, $odd->diskon);

        $floor = $this->order([$this->line($this->fc, 3)], ['diskon_persen' => 33]); // 900 * 33% = 297
        $this->assertSame(297, $floor->diskon);
        $this->assertSame(603, $floor->total);
    }

    public function test_insufficient_stock_is_rejected_with_clear_message_and_nothing_changes(): void
    {
        // Baris pertama cukup, baris kedua membuat A4 kurang (60 + 2*25 = 110 > 100).
        try {
            $this->order([$this->line($this->fc, 60), $this->line($this->jilid, 25)]);
            $this->fail('Order harus ditolak.');
        } catch (ValidationException $e) {
            $message = $e->errors()['stok'][0];
            $this->assertStringContainsString('Kertas A4', $message);
            $this->assertStringContainsString('sisa 100 lembar', $message);
            $this->assertStringContainsString('110', $message);
        }

        $this->assertSame(0, Order::count());
        $this->assertSame(100, $this->a4->fresh()->stok_saat_ini);
        $this->assertSame(10, $this->spiral->fresh()->stok_saat_ini);
        $this->assertSame(0, StockMovement::where('tipe', StockMovementType::KeluarOrder)->count());
    }

    public function test_order_can_use_all_remaining_stock_but_not_one_more(): void
    {
        $this->order([$this->line($this->fc, 100)]);
        $this->assertSame(0, $this->a4->fresh()->stok_saat_ini);

        $this->expectException(ValidationException::class);
        $this->order([$this->line($this->fc, 1)]);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->fc->update(['aktif' => false]);

        $cases = [
            'layanan nonaktif' => [[$this->line($this->fc, 1)], []],
            'tanpa item' => [[], []],
            'qty nol' => [[$this->line($this->jilid, 0)], []],
            'diskon di atas 100' => [[$this->line($this->jilid, 1)], ['diskon_persen' => 101]],
            'status batal' => [[$this->line($this->jilid, 1)], ['status' => 'batal']],
        ];

        foreach ($cases as $name => [$lines, $extra]) {
            try {
                $this->order($lines, $extra);
                $this->fail("Harus ditolak: $name");
            } catch (ValidationException) {
            }
        }

        $this->assertSame(0, Order::count());
        $this->assertSame(100, $this->a4->fresh()->stok_saat_ini);
    }

    public function test_order_can_start_as_selesai(): void
    {
        $this->assertSame(OrderStatus::Selesai, $this->order([$this->line($this->fc, 1)], ['status' => 'selesai'])->status);
    }

    public function test_order_numbers_are_sequential_per_day_and_reset(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $first = $this->order([$this->line($this->fc, 1)]);
        $second = $this->order([$this->line($this->fc, 1)]);

        $this->travelTo('2026-12-16 08:00:00');
        $next = $this->order([$this->line($this->fc, 1)]);

        $this->assertSame('OR-20261215-0001', $first->nomor);
        $this->assertSame('OR-20261215-0002', $second->nomor);
        $this->assertSame('OR-20261216-0001', $next->nomor);
    }

    public function test_cancel_returns_stock_with_reverse_movements_and_keeps_history(): void
    {
        $order = $this->order([$this->line($this->fc, 10), $this->line($this->jilid, 3)]);

        app(CancelOrder::class)->execute($order, 'Salah input', $this->admin);

        $this->assertSame(100, $this->a4->fresh()->stok_saat_ini);
        $this->assertSame(10, $this->spiral->fresh()->stok_saat_ini);

        $order->refresh();
        $this->assertSame(OrderStatus::Batal, $order->status);
        $this->assertSame('Salah input', $order->alasan_batal);
        $this->assertSame($this->admin->id, $order->dibatalkan_oleh);
        $this->assertNotNull($order->dibatalkan_pada);

        $this->assertSame(2, StockMovement::where('tipe', StockMovementType::KeluarOrder)->count()); // tidak dihapus
        $back = StockMovement::where('tipe', StockMovementType::BatalOrder)->get();
        $this->assertCount(2, $back);
        $this->assertTrue($back->every(fn ($m) => $m->qty > 0 && $m->order_id === $order->id && $m->user_id === $this->admin->id));
    }

    public function test_cancel_needs_reason_and_works_once_for_any_non_cancelled_status(): void
    {
        $order = $this->order([$this->line($this->fc, 5)], ['status' => 'selesai']);
        app(ChangeOrderStatus::class)->execute($order, OrderStatus::Diambil, $this->staff);

        foreach (['', '   '] as $reason) {
            try {
                app(CancelOrder::class)->execute($order, $reason, $this->admin);
                $this->fail('Alasan wajib.');
            } catch (ValidationException) {
            }
        }
        $this->assertSame(95, $this->a4->fresh()->stok_saat_ini);

        app(CancelOrder::class)->execute($order, 'Pelanggan batal', $this->admin);
        $this->assertSame(100, $this->a4->fresh()->stok_saat_ini);

        $this->expectException(ValidationException::class);
        app(CancelOrder::class)->execute($order, 'Dua kali', $this->admin);
    }

    public function test_status_moves_forward_for_staff_backward_only_for_admin(): void
    {
        $order = $this->order([$this->line($this->fc, 1)]);
        $change = app(ChangeOrderStatus::class);

        $change->execute($order, OrderStatus::Proses, $this->staff);
        $change->execute($order, OrderStatus::Diambil, $this->staff); // boleh melompat maju
        $this->assertSame(OrderStatus::Diambil, $order->fresh()->status);

        try {
            $change->execute($order, OrderStatus::Selesai, $this->staff);
            $this->fail('Staff tidak boleh mundur.');
        } catch (AuthorizationException) {
        }
        $this->assertSame(OrderStatus::Diambil, $order->fresh()->status);

        $change->execute($order, OrderStatus::Selesai, $this->admin);
        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);
    }

    public function test_status_cannot_change_to_same_to_batal_or_from_batal(): void
    {
        $order = $this->order([$this->line($this->fc, 1)]);
        $change = app(ChangeOrderStatus::class);

        foreach ([OrderStatus::Antri, OrderStatus::Batal] as $target) {
            try {
                $change->execute($order, $target, $this->admin);
                $this->fail("Harus ditolak: {$target->value}");
            } catch (ValidationException) {
            }
        }

        app(CancelOrder::class)->execute($order, 'Batal', $this->admin);
        $this->expectException(ValidationException::class);
        $change->execute($order->fresh(), OrderStatus::Proses, $this->admin);
    }
}
