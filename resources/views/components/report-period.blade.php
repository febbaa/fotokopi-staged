@props(['title', 'dari', 'sampai', 'error' => null])
<form class="card grid gap-4 sm:grid-cols-3 print:hidden" wire:submit.prevent>
    <div>
        <label for="dari" class="mb-1 block text-xs font-semibold text-muted">Dari tanggal</label>
        <input id="dari" type="date" wire:model.live="dari" class="input">
    </div>
    <div>
        <label for="sampai" class="mb-1 block text-xs font-semibold text-muted">Sampai tanggal</label>
        <input id="sampai" type="date" wire:model.live="sampai" class="input">
    </div>
    <div class="flex items-end"><button type="button" onclick="window.print()" class="btn w-full">Cetak</button></div>
    @if ($error) <p class="text-sm text-danger sm:col-span-3" role="alert">{{ $error }}</p> @endif
</form>
<div class="hidden print:block">
    <h1 class="text-xl font-bold">{{ $title }}</h1>
    @unless ($error)
        <p class="text-sm">Periode {{ \Illuminate\Support\Carbon::parse($dari)->format('d/m/Y') }} sampai {{ \Illuminate\Support\Carbon::parse($sampai)->format('d/m/Y') }}</p>
    @endunless
</div>
