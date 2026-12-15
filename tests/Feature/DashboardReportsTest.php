<?php

namespace Tests\Feature;

use App\Actions\CancelOrder;
use App\Actions\CreateOrder;
use App\Actions\RecordStockIn;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Service $fc;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $a4 = Item::create(['nama' => 'Kertas A4', 'satuan' => 'lembar', 'stok_minimum' => 10]);
        Item::create(['nama' => 'Toner', 'satuan' => 'pcs', 'stok_minimum' => 5]); // habis
        $this->fc = Service::create([
            'kode' => 'FC', 'nama' => 'Fotokopi A4', 'category_id' => Category::create(['nama' => 'Cetak'])->id,
            'satuan' => 'lembar', 'harga' => 300,
        ]);
        $this->fc->items()->attach($a4->id, ['qty_per_unit' => 1]);

        $this->travelTo('2026-12-01 08:00:00');
        app(RecordStockIn::class)->execute($a4, 1000, null, $this->admin);

        $this->placeOrder('2026-12-10 09:00:00', 10);                 // 3000
        $this->placeOrder('2026-12-15 10:00:00', 20, 'selesai');      // 6000
        app(CancelOrder::class)->execute($this->placeOrder('2026-12-15 11:00:00', 5), 'Salah', $this->admin);
        $this->travelTo('2026-12-15 12:00:00');
    }

    private function placeOrder(string $at, int $qty, string $status = 'antri'): Order
    {
        $this->travelTo($at);

        return app(CreateOrder::class)->execute($this->admin, [
            'nama_pelanggan' => null, 'metode_bayar' => 'tunai', 'status' => $status, 'diskon_persen' => 0, 'catatan' => null,
            'lines' => [['service_id' => $this->fc->id, 'qty' => $qty, 'spesifikasi' => null]],
        ]);
    }

    private function as(Role $role): User
    {
        return tap(User::factory()->create(['role' => $role]), fn ($u) => $this->actingAs($u));
    }

    public function test_dashboard_and_reports_are_for_owner_and_admin_only(): void
    {
        $urls = ['/dashboard', '/laporan/penjualan', '/laporan/layanan', '/laporan/stok'];

        $this->as(Role::Staff);
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }

        foreach ([Role::Owner, Role::Admin] as $role) {
            $this->as($role);
            foreach ($urls as $url) {
                $this->get($url)->assertOk();
            }
            $this->get('/laporan')->assertRedirect('/laporan/penjualan');
        }

        auth()->logout();
        $this->get('/dashboard')->assertRedirect('/masuk');
    }

    public function test_menu_entries_follow_the_report_gate(): void
    {
        $this->as(Role::Owner);
        $this->get('/dashboard')->assertSee('Dashboard')->assertSee('Laporan')->assertDontSee('Master Data')->assertDontSee('Beranda');

        $this->as(Role::Staff);
        $this->get('/order')->assertDontSee('>Dashboard<', false)->assertDontSee('>Laporan<', false);
    }

    public function test_dashboard_shows_kpis_without_cancelled_orders_and_stock_alert(): void
    {
        $this->as(Role::Owner);

        Livewire::test('pages::dashboard')
            ->assertSee('Nilai order hari ini')
            ->assertSee('Rp 6.000')                 // order 5 yang dibatalkan tidak masuk
            ->assertSee('Order selesai hari ini')
            ->assertSee('1 bahan menipis atau habis')
            ->assertSee('Toner')
            ->assertSee('Habis')
            ->assertSee('Nilai order 7 hari terakhir');
    }

    public function test_owner_sees_order_numbers_on_dashboard_without_links(): void
    {
        $this->as(Role::Owner);
        $nomor = Order::orderByDesc('id')->value('nomor');

        $this->get('/dashboard')->assertSee($nomor)->assertDontSee('/order/', false);

        $this->as(Role::Admin);
        $this->get('/dashboard')->assertSee('/order/', false);
    }

    public function test_sales_report_defaults_to_this_month_and_filters_by_period(): void
    {
        $this->as(Role::Admin);

        Livewire::test('pages::laporan.penjualan')
            ->assertSet('dari', '2026-12-01')->assertSet('sampai', '2026-12-15')
            ->assertSee('10/12/2026')->assertSee('15/12/2026')->assertSee('Rp 9.000')
            ->set('dari', '2026-12-11')
            ->assertDontSee('10/12/2026')->assertSee('15/12/2026')->assertSee('Rp 6.000');
    }

    public function test_report_period_validation(): void
    {
        $this->as(Role::Admin);

        Livewire::test('pages::laporan.penjualan')
            ->set('dari', '2026-12-20')->set('sampai', '2026-12-10')
            ->assertSee('tidak boleh setelah')->assertSee('Tidak ada order pada periode ini');

        Livewire::test('pages::laporan.layanan')->set('dari', 'bukan-tanggal')
            ->assertSee('Isi tanggal dengan benar')->assertSee('Tidak ada penjualan pada periode ini');

        Livewire::test('pages::laporan.layanan')->set('dari', '2026-02-31')->assertSee('Isi tanggal dengan benar');
    }

    public function test_service_and_stock_reports_render_period_data(): void
    {
        $this->as(Role::Owner);

        Livewire::test('pages::laporan.layanan')
            ->assertSee('Fotokopi A4')->assertSee('30')->assertSee('Rp 9.000');   // 10 + 20 lembar; batal tidak ikut

        Livewire::test('pages::laporan.stok')
            ->assertSee('Kertas A4')->assertSee('Toner')->assertSee('Penyesuaian')->assertSee('1.000');
    }
}
