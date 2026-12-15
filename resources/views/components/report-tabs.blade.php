@php
    $tabs = ['laporan.penjualan' => 'Penjualan', 'laporan.layanan' => 'Per layanan', 'laporan.stok' => 'Stok'];
@endphp
<x-page-header title="Laporan">
    <nav class="tabs" aria-label="Jenis laporan">
        @foreach ($tabs as $route => $label)
            <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif class="tab">{{ $label }}</a>
        @endforeach
    </nav>
</x-page-header>
