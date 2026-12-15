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

<div>
    <x-page-header title="Dashboard" :sub="now()->translatedFormat('l, j F Y')" />

    @if ($low->isNotEmpty())
        <div class="flash flash-warn mb-6 flex flex-wrap items-center gap-x-3" role="alert">
            <x-icon name="alert" size="18" />
            <span><strong>Perhatian stok:</strong> {{ $low->count() }} bahan menipis atau habis.</span>
            <a href="{{ route('stok.index') }}" class="font-semibold underline">Lihat stok</a>
        </div>
    @endif

    <dl class="panel mb-6 grid divide-line-soft p-0 sm:grid-cols-2 sm:divide-x xl:grid-cols-4" aria-label="Ringkasan hari ini">
        @foreach ([
            ['Nilai order hari ini', null, $today['nilai']],
            ['Jumlah order hari ini', number_format($today['jumlah'], 0, ',', '.'), null],
            ['Order selesai hari ini', number_format($today['selesai'], 0, ',', '.'), null],
            ['Bahan menipis atau habis', number_format($low->count(), 0, ',', '.'), null],
        ] as [$label, $teks, $rupiah])
            <div class="px-5 py-4">
                <dt class="text-sm font-semibold text-muted">{{ $label }}</dt>
                <dd class="mt-1 text-3xl font-bold tracking-tight">@if ($rupiah !== null)<x-rupiah :value="$rupiah" />@else{{ $teks }}@endif</dd>
            </div>
        @endforeach
    </dl>

    <div class="mb-6 grid items-start gap-6 xl:grid-cols-[1fr_26rem]">
        <section class="panel" aria-labelledby="grafik">
            <h2 id="grafik" class="panel-title mb-4 flex items-center gap-2"><i class="size-3 rounded-sm bg-cyan" aria-hidden="true"></i> Nilai order 7 hari terakhir</h2>
            <x-bar-chart :days="$days" />
            <p class="mt-3 text-sm text-muted">Order yang dibatalkan tidak dihitung. Angka dalam rupiah (rb = ribu, jt = juta).</p>
        </section>

        <section class="panel overflow-x-auto" aria-labelledby="menipis">
            <h2 id="menipis">Stok menipis</h2>
            <table class="table">
                <thead><tr><th>Bahan</th><th class="num">Stok</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($low as $i)
                    <tr wire:key="i{{ $i->id }}">
                        <td class="font-medium">{{ $i->nama }}</td>
                        <td class="num">{{ number_format($i->stok_saat_ini, 0, ',', '.') }} {{ $i->satuan }}</td>
                        <td><x-stok-status :status="$i->status()" /></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-muted">Semua bahan aman.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
    </div>

    <section class="panel overflow-x-auto" aria-labelledby="terbaru">
        <h2 id="terbaru">Order terbaru</h2>
        <table class="table">
            <thead><tr><th>Nomor</th><th class="num">Nilai order</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($latest as $o)
                <tr wire:key="o{{ $o->id }}">
                    <td class="whitespace-nowrap font-semibold">
                        @can('manage-orders')<a href="{{ route('orders.show', $o) }}" class="underline decoration-line underline-offset-4 hover:decoration-ink">{{ $o->nomor }}</a>@else{{ $o->nomor }}@endcan
                    </td>
                    <td class="num"><x-rupiah :value="$o->total" /></td>
                    <td><x-order-status :status="$o->status" /></td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-muted">Belum ada order.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</div>
