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

    <section class="card overflow-x-auto" aria-label="Stok bahan">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-line text-left text-xs text-muted">
                <th class="p-3">Bahan</th><th class="p-3 text-right">Stok sekarang</th><th class="p-3">Status</th>
                <th class="p-3 text-right">Masuk</th><th class="p-3 text-right">Pemakaian</th><th class="p-3 text-right">Penyesuaian</th>
            </tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr wire:key="b{{ $r['nama'] }}" class="border-b border-line/60">
                    <td class="p-3 font-medium">{{ $r['nama'] }}</td>
                    <td class="p-3 text-right">{{ number_format($r['stok_saat_ini'], 0, ',', '.') }} {{ $r['satuan'] }}</td>
                    <td class="p-3"><x-stok-status :status="$r['status']" /></td>
                    <td class="p-3 text-right">{{ number_format($r['masuk'], 0, ',', '.') }}</td>
                    <td class="p-3 text-right">{{ number_format($r['pemakaian'], 0, ',', '.') }}</td>
                    <td class="p-3 text-right">{{ $r['penyesuaian'] > 0 ? '+' : '' }}{{ number_format($r['penyesuaian'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-3 text-muted">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="mt-3 text-xs text-muted">Stok sekarang dan status adalah kondisi saat ini. Masuk, pemakaian (keluar order dikurangi batal order), dan penyesuaian opname dihitung pada periode terpilih.</p>
    </section>
</div>
