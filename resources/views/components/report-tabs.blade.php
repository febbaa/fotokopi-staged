@php
    $tabs = ['laporan.penjualan' => 'Penjualan', 'laporan.layanan' => 'Per layanan', 'laporan.stok' => 'Stok'];
@endphp
<div class="flex flex-wrap items-center justify-between gap-4 print:hidden">
    <h1 class="text-2xl font-bold tracking-tight">Laporan</h1>
    <div role="tablist" class="flex flex-wrap gap-1.5">
        @foreach ($tabs as $route => $label)
            <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif
               class="btn {{ request()->routeIs($route) ? 'btn-primary' : '' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>
