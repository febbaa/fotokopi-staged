@props(['title', 'sub' => null])
<header class="mb-6 flex flex-wrap items-end justify-between gap-4 print:mb-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">{{ $title }}</h1>
        @if ($sub)<p class="mt-0.5 text-muted">{{ $sub }}</p>@endif
    </div>
    <div class="flex flex-wrap items-center gap-2 print:hidden">{{ $slot }}</div>
</header>
