<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::app')] #[Title('Order')] class extends Component
{
    use WithPagination;

    #[Url(as: 'dari')]
    public string $dari = '';

    #[Url(as: 'sampai')]
    public string $sampai = '';

    #[Url(as: 'status')]
    public string $status = '';

    #[Url(as: 'cari')]
    public string $cari = '';

    public function updated(string $name): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function orders()
    {
        $dari = $this->parseDate($this->dari);
        $sampai = $this->parseDate($this->sampai);
        $status = OrderStatus::tryFrom($this->status);
        $cari = trim($this->cari);

        return Order::query()
            ->with('creator:id,name')
            ->when($dari, fn ($q) => $q->where('created_at', '>=', $dari->startOfDay()))
            ->when($sampai, fn ($q) => $q->where('created_at', '<=', $sampai->endOfDay()))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('nomor', 'like', '%'.addcslashes($cari, '%_\\').'%')
                ->orWhere('nama_pelanggan', 'like', '%'.addcslashes($cari, '%_\\').'%')))
            ->latest('id')
            ->paginate(15);
    }

    public function resetFilters(): void
    {
        $this->reset('dari', 'sampai', 'status', 'cari');
        $this->resetPage();
    }

    private function parseDate(string $value): ?Carbon
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? Carbon::parse($value) : null;
    }
};
?>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold tracking-tight">Order</h1>
        <a href="{{ route('orders.create') }}" class="btn btn-primary">Order baru</a>
    </div>

    <form class="card grid gap-4 sm:grid-cols-2 lg:grid-cols-5" wire:submit.prevent>
        <div>
            <label for="dari" class="mb-1 block text-xs font-semibold text-muted">Dari tanggal</label>
            <input id="dari" type="date" wire:model.live="dari" class="input">
        </div>
        <div>
            <label for="sampai" class="mb-1 block text-xs font-semibold text-muted">Sampai tanggal</label>
            <input id="sampai" type="date" wire:model.live="sampai" class="input">
        </div>
        <div>
            <label for="status" class="mb-1 block text-xs font-semibold text-muted">Status</label>
            <select id="status" wire:model.live="status" class="input">
                <option value="">Semua status</option>
                @foreach (OrderStatus::cases() as $s)
                    <option value="{{ $s->value }}">{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="cari" class="mb-1 block text-xs font-semibold text-muted">Cari nomor / pelanggan</label>
            <input id="cari" type="search" wire:model.live.debounce.400ms="cari" class="input">
        </div>
        <div class="flex items-end"><button type="button" wire:click="resetFilters" class="btn w-full">Reset</button></div>
    </form>

    <section class="card overflow-x-auto" aria-label="Daftar order">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-line text-left text-xs text-muted">
                <th class="p-3">Nomor</th><th class="p-3">Waktu</th><th class="p-3">Pelanggan</th>
                <th class="p-3 text-right">Nilai order</th><th class="p-3">Status</th><th class="p-3">Dibuat oleh</th>
            </tr></thead>
            <tbody>
            @forelse ($this->orders as $o)
                <tr wire:key="o{{ $o->id }}" class="border-b border-line/60">
                    <td class="p-3 font-medium whitespace-nowrap"><a href="{{ route('orders.show', $o) }}" class="text-brand underline">{{ $o->nomor }}</a></td>
                    <td class="p-3 whitespace-nowrap">{{ $o->created_at->format('d/m/Y H:i') }}</td>
                    <td class="p-3">{{ $o->nama_pelanggan ?? '-' }}</td>
                    <td class="p-3 text-right"><x-rupiah :value="$o->total" /></td>
                    <td class="p-3"><x-order-status :status="$o->status" /></td>
                    <td class="p-3">{{ $o->creator->name }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-3 text-muted">Tidak ada order yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="mt-3">{{ $this->orders->links() }}</div>
    </section>
</div>
