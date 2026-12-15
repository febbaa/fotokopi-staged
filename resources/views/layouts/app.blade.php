@php
    $user = auth()->user();
    $stokPerhatian = $user->can('view-stock')
        ? \App\Models\Item::where('aktif', true)->whereColumn('stok_saat_ini', '<=', 'stok_minimum')->count()
        : 0;
    $nav = [
        ['Dashboard', 'dashboard', 'dashboard', 'view-reports'],
        ['Order', 'orders.index', 'order', 'manage-orders'],
        ['Stok', 'stok.index', 'stok', 'view-stock'],
        ['Laporan', 'laporan.index', 'laporan', 'view-reports'],
        ['Master', 'master.index', 'master', 'manage-master'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-canvas font-sans text-ink antialiased md:grid md:grid-cols-[var(--spacing-rail)_1fr] print:block print:bg-white">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">Lompat ke isi</a>

    <nav aria-label="Menu utama" class="flex flex-none items-stretch gap-1 bg-rail p-2 text-rail-text md:sticky md:top-0 md:h-dvh md:flex-col md:px-2 md:py-5 print:hidden">
        <a href="{{ url('/') }}" class="flex items-center justify-center gap-2 px-1 py-2 text-white md:flex-col md:pb-6" aria-label="{{ config('app.name') }}">
            <svg width="26" height="26" viewBox="0 0 26 26" fill="none" aria-hidden="true"><circle cx="13" cy="13" r="7.5" stroke="currentColor" stroke-width="1.75"/><path d="M13 1v24M1 13h24" stroke="currentColor" stroke-width="1.75"/></svg>
            <span class="hidden text-[11px] font-extrabold uppercase tracking-[0.14em] md:inline">{{ config('app.name') }}</span>
        </a>

        @foreach ($nav as [$label, $route, $icon, $ability])
            @if ($user->can($ability) && Route::has($route))
                @php $aktif = request()->routeIs(explode('.', $route)[0].'*'); @endphp
                <a href="{{ route($route) }}" @if ($aktif) aria-current="page" @endif
                   class="relative flex min-h-14 min-w-12 flex-1 flex-col items-center justify-center gap-1 rounded-lg px-1 text-xs font-semibold transition-colors md:flex-none {{ $aktif ? 'bg-white text-ink' : 'hover:bg-white/10 hover:text-white' }}">
                    <x-icon :name="$icon" />
                    <span>{{ $label }}</span>
                    @if ($route === 'stok.index' && $stokPerhatian > 0)
                        <span class="absolute right-2 top-1.5 min-w-5 rounded-full bg-yellow px-1.5 text-center text-[11px] font-bold leading-5 text-ink">{{ $stokPerhatian }}<span class="sr-only"> bahan menipis atau habis</span></span>
                    @endif
                </a>
            @endif
        @endforeach

        <div class="ml-auto flex flex-col items-center gap-2 md:mt-auto md:ml-0">
            <div class="hidden h-1.5 w-12 overflow-hidden rounded-full md:flex" aria-hidden="true"><i class="flex-1 bg-cyan"></i><i class="flex-1 bg-magenta"></i><i class="flex-1 bg-yellow"></i><i class="flex-1 bg-white"></i></div>
            <div class="hidden px-1 text-center text-[11px] leading-tight md:block"><span class="block font-semibold text-white">{{ $user->name }}</span>{{ $user->role->label() }}</div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex min-h-12 min-w-12 flex-col items-center justify-center gap-1 rounded-lg px-1 text-xs font-semibold hover:bg-white/10 hover:text-white">
                    <x-icon name="logout" /><span>Keluar</span>
                </button>
            </form>
        </div>
    </nav>

    <main id="isi" class="min-w-0 p-5 md:p-8 print:p-0">
        {{ $slot }}
    </main>
</body>
</html>
