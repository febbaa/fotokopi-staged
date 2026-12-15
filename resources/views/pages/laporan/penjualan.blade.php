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

    <section class="panel overflow-x-auto" aria-label="Penjualan per hari">
        <table class="table">
            <thead><tr>
                <th>Tanggal</th><th class="num">Jumlah order</th><th class="num">Nilai order</th>
            </tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr wire:key="d{{ $r['tanggal'] }}">
                    <td>{{ \Illuminate\Support\Carbon::parse($r['tanggal'])->format('d/m/Y') }}</td>
                    <td class="num">{{ number_format($r['jumlah'], 0, ',', '.') }}</td>
                    <td class="num"><x-rupiah :value="$r['nilai']" /></td>
                </tr>
            @empty
                <tr><td colspan="3" class="p-3 text-muted">Tidak ada order pada periode ini.</td></tr>
            @endforelse
            </tbody>
            @if ($rows->isNotEmpty())
                <tfoot><tr class="font-bold">
                    <td>Total</td>
                    <td class="num">{{ number_format($rows->sum('jumlah'), 0, ',', '.') }}</td>
                    <td class="num"><x-rupiah :value="$rows->sum('nilai')" /></td>
                </tr></tfoot>
            @endif
        </table>
        <p class="mt-3 text-xs text-muted">Order yang dibatalkan tidak dihitung. Nilai order dihitung setelah diskon.</p>
    </section>
</div>
