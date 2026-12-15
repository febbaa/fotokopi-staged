@php
    $tabs = ['master.services' => 'Layanan', 'master.categories' => 'Kategori', 'master.items' => 'Bahan', 'master.users' => 'Pengguna'];
@endphp
<x-page-header title="Master data">
    <nav class="tabs" aria-label="Bagian master data">
        @foreach ($tabs as $route => $label)
            @if (Route::has($route) && ($route !== 'master.users' || auth()->user()->can('manage-users')))
                <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif class="tab">{{ $label }}</a>
            @endif
        @endforeach
    </nav>
</x-page-header>
