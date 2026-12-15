<?php

use App\Livewire\Concerns\HasReportPeriod;
use App\Queries\ReportQueries;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Laporan stok')] class extends Component
{
    use HasReportPeriod;

    public function mount(): void
    {
        $this->initPeriod();
    }

    public function with(ReportQueries $queries): array
    {
        $period = $this->period();

        return ['rows' => $period ? $queries->stockSummary(...$period) : collect()];
    }
};
?>

<div class="space-y-6">
    <x-report-tabs />
    <x-report-period title="Laporan stok" :dari="$dari" :sampai="$sampai" :error="$this->periodError()" />

    <section class="panel overflow-x-auto" aria-label="Stok bahan">
        <table class="table">
            <thead><tr>
                <th>Bahan</th><th class="num">Stok sekarang</th><th>Status</th>
                <th class="num">Masuk</th><th class="num">Pemakaian</th><th class="num">Penyesuaian</th>
            </tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr wire:key="b{{ $r['nama'] }}">
                    <td class="font-medium">{{ $r['nama'] }}</td>
                    <td class="num">{{ number_format($r['stok_saat_ini'], 0, ',', '.') }} {{ $r['satuan'] }}</td>
                    <td><x-stok-status :status="$r['status']" /></td>
                    <td class="num">{{ number_format($r['masuk'], 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($r['pemakaian'], 0, ',', '.') }}</td>
                    <td class="num">{{ $r['penyesuaian'] > 0 ? '+' : '' }}{{ number_format($r['penyesuaian'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-3 text-muted">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="mt-3 text-xs text-muted">Stok sekarang dan status adalah kondisi saat ini. Masuk, pemakaian (keluar order dikurangi batal order), dan penyesuaian opname dihitung pada periode terpilih.</p>
    </section>
</div>
