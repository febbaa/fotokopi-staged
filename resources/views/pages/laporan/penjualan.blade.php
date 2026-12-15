<?php

use App\Livewire\Concerns\HasReportPeriod;
use App\Queries\ReportQueries;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Laporan penjualan')] class extends Component
{
    use HasReportPeriod;

    public function mount(): void
    {
        $this->initPeriod();
    }

    public function with(ReportQueries $queries): array
    {
        $period = $this->period();

        return ['rows' => $period ? $queries->dailySales(...$period) : collect()];
    }
};
?>

<div class="space-y-6">
    <x-report-tabs />
    <x-report-period title="Laporan penjualan per periode" :dari="$dari" :sampai="$sampai" :error="$this->periodError()" />

    <section class="card overflow-x-auto" aria-label="Penjualan per hari">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-line text-left text-xs text-muted">
                <th class="p-3">Tanggal</th><th class="p-3 text-right">Jumlah order</th><th class="p-3 text-right">Nilai order</th>
            </tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr wire:key="d{{ $r['tanggal'] }}" class="border-b border-line/60">
                    <td class="p-3">{{ \Illuminate\Support\Carbon::parse($r['tanggal'])->format('d/m/Y') }}</td>
                    <td class="p-3 text-right">{{ number_format($r['jumlah'], 0, ',', '.') }}</td>
                    <td class="p-3 text-right"><x-rupiah :value="$r['nilai']" /></td>
                </tr>
            @empty
                <tr><td colspan="3" class="p-3 text-muted">Tidak ada order pada periode ini.</td></tr>
            @endforelse
            </tbody>
            @if ($rows->isNotEmpty())
                <tfoot><tr class="font-bold">
                    <td class="p-3">Total</td>
                    <td class="p-3 text-right">{{ number_format($rows->sum('jumlah'), 0, ',', '.') }}</td>
                    <td class="p-3 text-right"><x-rupiah :value="$rows->sum('nilai')" /></td>
                </tr></tfoot>
            @endif
        </table>
        <p class="mt-3 text-xs text-muted">Order yang dibatalkan tidak dihitung. Nilai order dihitung setelah diskon.</p>
    </section>
</div>
