<?php

use App\Queries\ReportQueries;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Dashboard')] class extends Component
{
    public function with(ReportQueries $queries): array
    {
        return [
            'today' => $queries->summaryForDay(now()),
            'days' => $queries->lastDays(7),
            'low' => $queries->lowStock(),
            'latest' => $queries->latestOrders(5),
        ];
    }
};
?>

<div class="space-y-6">
    <h1 class="text-2xl font-bold tracking-tight">Dashboard</h1>

    @if ($low->isNotEmpty())
        <div class="card border-warn text-sm" role="alert">
            <span class="font-semibold text-warn">Perhatian stok:</span>
            {{ $low->count() }} bahan menipis atau habis.
            <a href="{{ route('stok.index') }}" class="text-brand underline">Lihat stok</a>
        </div>
    @endif

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan hari ini">
        <div class="card"><div class="text-xs font-semibold text-muted">Nilai order hari ini</div><div class="mt-1 text-2xl font-bold"><x-rupiah :value="$today['nilai']" /></div></div>
        <div class="card"><div class="text-xs font-semibold text-muted">Jumlah order hari ini</div><div class="mt-1 text-2xl font-bold">{{ number_format($today['jumlah'], 0, ',', '.') }}</div></div>
        <div class="card"><div class="text-xs font-semibold text-muted">Order selesai hari ini</div><div class="mt-1 text-2xl font-bold">{{ number_format($today['selesai'], 0, ',', '.') }}</div></div>
        <div class="card"><div class="text-xs font-semibold text-muted">Bahan menipis atau habis</div><div class="mt-1 text-2xl font-bold">{{ number_format($low->count(), 0, ',', '.') }}</div></div>
    </section>

    <section class="card" aria-labelledby="grafik">
        <h2 id="grafik" class="mb-4 font-semibold">Nilai order 7 hari terakhir</h2>
        <x-bar-chart :days="$days" />
        <p class="mt-3 text-xs text-muted">Order yang dibatalkan tidak dihitung. Angka dalam rupiah (rb = ribu, jt = juta).</p>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card overflow-x-auto" aria-labelledby="terbaru">
            <h2 id="terbaru" class="mb-3 font-semibold">Order terbaru</h2>
            <table class="w-full text-sm">
                <thead><tr class="border-b border-line text-left text-xs text-muted">
                    <th class="p-3">Nomor</th><th class="p-3 text-right">Nilai order</th><th class="p-3">Status</th>
                </tr></thead>
                <tbody>
                @forelse ($latest as $o)
                    <tr wire:key="o{{ $o->id }}" class="border-b border-line/60">
                        <td class="p-3 font-medium whitespace-nowrap">
                            @can('manage-orders')<a href="{{ route('orders.show', $o) }}" class="text-brand underline">{{ $o->nomor }}</a>@else{{ $o->nomor }}@endcan
                        </td>
                        <td class="p-3 text-right"><x-rupiah :value="$o->total" /></td>
                        <td class="p-3"><x-order-status :status="$o->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="p-3 text-muted">Belum ada order.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>

        <section class="card overflow-x-auto" aria-labelledby="menipis">
            <h2 id="menipis" class="mb-3 font-semibold">Stok menipis</h2>
            <table class="w-full text-sm">
                <thead><tr class="border-b border-line text-left text-xs text-muted">
                    <th class="p-3">Bahan</th><th class="p-3 text-right">Stok</th><th class="p-3">Status</th>
                </tr></thead>
                <tbody>
                @forelse ($low as $i)
                    <tr wire:key="i{{ $i->id }}" class="border-b border-line/60">
                        <td class="p-3 font-medium">{{ $i->nama }}</td>
                        <td class="p-3 text-right">{{ number_format($i->stok_saat_ini, 0, ',', '.') }} {{ $i->satuan }}</td>
                        <td class="p-3"><x-stok-status :status="$i->status()" /></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="p-3 text-muted">Semua bahan aman.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
    </div>
</div>
