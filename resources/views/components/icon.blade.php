@props(['name', 'size' => 20])
@php
    // Satu keluarga ikon garis (stroke 1.75), digambar sendiri; tanpa pustaka.
    $paths = [
        'dashboard' => 'M4 20V10M10 20V4M16 20v-7M22 20H2',
        'order' => 'M6 2h9l5 5v15H6zM14 2v6h6M9 13h8M9 17h8',
        'stok' => 'M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8',
        'laporan' => 'M3 3v18h18M7 15l4-4 3 3 5-6',
        'master' => 'M4 5c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3zM4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5',
        'plus' => 'M12 5v14M5 12h14',
        'x' => 'M6 6l12 12M18 6L6 18',
        'check' => 'M5 12l5 5L20 7',
        'logout' => 'M9 21H5V3h4M16 17l5-5-5-5M21 12H9',
        'alert' => 'M12 3l10 18H2zM12 10v5M12 18v.01',
        'arrow-right' => 'M5 12h14M13 6l6 6-6 6',
        'arrow-left' => 'M19 12H5M11 6l-6 6 6 6',
        'print' => 'M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z',
        'search' => 'M11 19a8 8 0 100-16 8 8 0 000 16zM21 21l-4.3-4.3',
    ];
@endphp
<svg {{ $attributes }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] }}"/></svg>
