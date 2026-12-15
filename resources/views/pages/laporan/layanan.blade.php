<?php

use App\Livewire\Concerns\HasReportPeriod;
use App\Queries\ReportQueries;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Laporan per layanan')] class extends Component
{
    use HasReportPeriod;

    public function mount(): void
    {
        $this->initPeriod();
    }

    public function with(ReportQueries $queries): array
    {
        $period = $this->period();

        return ['rows' => $period ? $queries->salesByService(...$period) : collect()];
    }
};
?>

<div class="space-y-6">
    <x-report-tabs />
    <x-report-period title="Laporan penjualan per layanan" :dari="$dari" :sampai="$sampai" :error="$this->periodError()" />

    <section class="panel overflow-x-auto" aria-label="Penjualan per layanan">
        <table class="table">
            <thead><tr>
                <th>Kode</th><th>Layanan</th><th class="num">Jumlah terjual</th>
                <th class="num">Jumlah order</th><th class="num">Nilai item</th>
            </tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr wire:key="l{{ $r['kode'] }}">
                    <td>{{ $r['kode'] }}</td>
                    <td class="font-medium">{{ $r['nama'] }}</td>
                    <td class="num">{{ number_format($r['qty'], 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($r['jumlah_order'], 0, ',', '.') }}</td>
                    <td class="num"><x-rupiah :value="$r['nilai']" /></td>
                </tr>
            @empty
                <tr><td colspan="5" class="p-3 text-muted">Tidak ada penjualan pada periode ini.</td></tr>
            @endforelse
            </tbody>
            @if ($rows->isNotEmpty())
                <tfoot><tr class="font-bold">
                    <td class="p-3" colspan="2">Total</td>
                    <td class="num">{{ number_format($rows->sum('qty'), 0, ',', '.') }}</td>
                    <td></td>
                    <td class="num"><x-rupiah :value="$rows->sum('nilai')" /></td>
                </tr></tfoot>
            @endif
        </table>
        <p class="mt-3 text-xs text-muted">Nilai item adalah harga satuan dikali jumlah, sebelum diskon order, jadi totalnya bisa lebih besar dari Nilai order di laporan penjualan. Order yang dibatalkan tidak dihitung.</p>
    </section>
</div>
