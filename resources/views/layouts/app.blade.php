@php
    $stokPerhatian = auth()->user()->can('view-stock')
        ? \App\Models\Item::where('aktif', true)->whereColumn('stok_saat_ini', '<=', 'stok_minimum')->count()
        : 0;
    $nav = [
        ['Beranda', 'home', null, 'M3 11l9-8 9 8v10h-6v-6H9v6H3z'],
        ['Dashboard', 'dashboard', 'view-reports', 'M4 20V10M10 20V4M16 20v-8M22 20H2'],
        ['Order', 'orders.index', 'manage-orders', 'M6 2h9l5 5v15H6zM14 2v6h6M9 13h8M9 17h8'],
        ['Stok', 'stok.index', 'view-stock', 'M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8'],
        ['Laporan', 'laporan.index', 'view-reports', 'M3 3v18h18M7 15l4-4 3 3 5-6'],
        ['Master Data', 'master.index', 'manage-master', 'M4 5c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3zM4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }} · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-wrap bg-canvas font-sans text-ink antialiased print:bg-white">
    <nav aria-label="Menu utama" class="flex w-full flex-none flex-col gap-1.5 print:hidden border-r border-line bg-white p-4 md:w-58">
        <div class="flex items-center gap-2.5 px-1.5 pb-5">
            <div class="flex size-8 items-center justify-center rounded-lg bg-brand text-sm font-bold text-white">OM</div>
            <div class="text-[15px] font-bold">{{ config('app.name') }}</div>
        </div>

        @foreach ($nav as [$label, $route, $ability, $icon])
            @if (! $ability || auth()->user()->can($ability))
                @if (Route::has($route))
                    <a href="{{ route($route) }}" @if (request()->routeIs(explode('.', $route)[0].'*')) aria-current="page" @endif
                       class="flex min-h-11 items-center gap-3 rounded-lg px-3.5 text-sm {{ request()->routeIs(explode('.', $route)[0].'*') ? 'bg-brand-soft font-semibold text-brand' : 'font-medium hover:bg-canvas' }}">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                        <span>{{ $label }}</span>
                        @if ($route === 'stok.index' && $stokPerhatian > 0)
                            <span class="ml-auto rounded-full bg-warn px-2 py-0.5 text-xs font-semibold text-white" title="Bahan menipis atau habis">{{ $stokPerhatian }} <span class="sr-only">bahan menipis atau habis</span></span>
                        @endif
                    </a>
                @endif
            @endif
        @endforeach

        <div class="mt-auto border-t border-line px-1.5 pt-3.5 text-[13px] text-muted">
            <div class="font-semibold text-ink">{{ auth()->user()->name }}</div>
            <div>{{ auth()->user()->role->label() }}</div>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="btn w-full">Keluar</button>
            </form>
        </div>
    </nav>

    <main class="flex min-w-0 flex-1 basis-140 flex-col gap-6 p-8">
        {{ $slot }}
    </main>
</body>
</html>
