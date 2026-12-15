<?php

use App\Actions\CancelOrder;
use App\Actions\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Detail order')] class extends Component
{
    public Order $order;
    public string $alasan = '';
    public bool $showCancel = false;

    public function mount(Order $order): void
    {
        $this->order = $order;
    }

    #[Computed]
    public function detail()
    {
        return Order::with(['items', 'creator:id,name', 'canceller:id,name', 'movements.item:id,nama,satuan'])
            ->findOrFail($this->order->id);
    }

    /** Status tujuan yang boleh dipilih user ini dari status sekarang. */
    #[Computed]
    public function targets(): array
    {
        $current = $this->detail->status;
        if ($current === OrderStatus::Batal) {
            return [];
        }

        $canRevert = auth()->user()->can('revert-order-status');

        return array_values(array_filter(
            [OrderStatus::Antri, OrderStatus::Proses, OrderStatus::Selesai, OrderStatus::Diambil],
            fn ($s) => $s !== $current && ($s->rank() > $current->rank() || $canRevert),
        ));
    }

    public function changeStatus(string $to, ChangeOrderStatus $change): void
    {
        $this->authorize('manage-orders');
        $this->resetValidation();
        $target = OrderStatus::tryFrom($to) ?? abort(422);

        $change->execute($this->order, $target, auth()->user());
        unset($this->detail, $this->targets);
    }

    public function cancel(CancelOrder $cancelOrder): void
    {
        $this->authorize('cancel-order');
        $this->resetValidation();

        $cancelOrder->execute($this->order, $this->alasan, auth()->user());
        $this->reset('alasan', 'showCancel');
        unset($this->detail, $this->targets);
    }
};
?>

<div class="space-y-6">
    @php($o = $this->detail)
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold tracking-tight">{{ $o->nomor }}</h1>
            <x-order-status :status="$o->status" />
        </div>
        <a href="{{ route('orders.index') }}" class="btn">Kembali ke daftar</a>
    </div>

    @error('status') <p class="card border-danger text-sm text-danger" role="alert">{{ $message }}</p> @enderror

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card overflow-x-auto lg:col-span-2" aria-labelledby="item-order">
            <h2 id="item-order" class="mb-3 font-semibold">Item</h2>
            <table class="w-full text-sm">
                <thead><tr class="border-b border-line text-left text-xs text-muted">
                    <th class="p-3">Layanan</th><th class="p-3 text-right">Jumlah</th>
                    <th class="p-3 text-right">Harga satuan</th><th class="p-3 text-right">Subtotal</th>
                </tr></thead>
                <tbody>
                @foreach ($o->items as $i)
                    <tr wire:key="it{{ $i->id }}" class="border-b border-line/60">
                        <td class="p-3"><div class="font-medium">{{ $i->nama_snapshot }}</div>
                            @if ($i->spesifikasi)<div class="text-xs text-muted">{{ $i->spesifikasi }}</div>@endif</td>
                        <td class="p-3 text-right">{{ number_format($i->qty, 0, ',', '.') }}</td>
                        <td class="p-3 text-right"><x-rupiah :value="$i->harga_satuan" /></td>
                        <td class="p-3 text-right"><x-rupiah :value="$i->subtotal" /></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <dl class="mt-4 ml-auto max-w-xs space-y-1 text-sm">
                <div class="flex justify-between"><dt>Subtotal</dt><dd><x-rupiah :value="$o->total + $o->diskon" /></dd></div>
                <div class="flex justify-between"><dt>Diskon ({{ $o->diskon_persen }}%)</dt><dd>- <x-rupiah :value="$o->diskon" /></dd></div>
                <div class="flex justify-between border-t border-line pt-1 text-base font-bold"><dt>Nilai order</dt><dd><x-rupiah :value="$o->total" /></dd></div>
            </dl>
        </section>

        <div class="space-y-6">
            <section class="card space-y-1.5 text-sm" aria-labelledby="info">
                <h2 id="info" class="mb-2 font-semibold">Informasi</h2>
                <div><span class="text-muted">Pelanggan:</span> {{ $o->nama_pelanggan ?? '-' }}</div>
                <div><span class="text-muted">Metode bayar:</span> {{ $o->metode_bayar->label() }}</div>
                <div><span class="text-muted">Catatan:</span> {{ $o->catatan ?? '-' }}</div>
                <div><span class="text-muted">Dibuat:</span> {{ $o->created_at->format('d/m/Y H:i') }} oleh {{ $o->creator->name }}</div>
                @if ($o->status === OrderStatus::Batal)
                    <div class="mt-2 border-t border-line pt-2 text-danger">
                        <div class="font-semibold">Dibatalkan {{ $o->dibatalkan_pada->format('d/m/Y H:i') }} oleh {{ $o->canceller->name }}</div>
                        <div>Alasan: {{ $o->alasan_batal }}</div>
                    </div>
                @endif
            </section>

            @if ($this->targets)
                <section class="card space-y-3" aria-labelledby="ubah-status">
                    <h2 id="ubah-status" class="font-semibold">Ubah status</h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($this->targets as $t)
                            <button wire:click="changeStatus('{{ $t->value }}')" class="btn {{ $t->rank() > $o->status->rank() ? 'btn-primary' : '' }}">
                                {{ $t->rank() > $o->status->rank() ? '' : 'Mundur ke ' }}{{ $t->label() }}
                            </button>
                        @endforeach
                    </div>
                </section>
            @endif

            @can('cancel-order')
                @if ($o->status !== OrderStatus::Batal)
                    <section class="card space-y-3" aria-labelledby="batal">
                        <h2 id="batal" class="font-semibold">Batalkan order</h2>
                        @if ($showCancel)
                            <form wire:submit="cancel" class="space-y-3">
                                <div>
                                    <label for="alasan" class="mb-1 block text-xs font-semibold text-muted">Alasan (wajib)</label>
                                    <input id="alasan" wire:model="alasan" class="input">
                                    @error('alasan') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                                </div>
                                <p class="text-xs text-muted">Stok bahan dikembalikan lewat mutasi balik. Order tidak bisa diaktifkan lagi; buat order baru bila perlu.</p>
                                <div class="flex gap-2">
                                    <button class="btn btn-primary">Ya, batalkan</button>
                                    <button type="button" wire:click="$set('showCancel', false)" class="btn">Tidak</button>
                                </div>
                            </form>
                        @else
                            <button wire:click="$set('showCancel', true)" class="btn">Batalkan order</button>
                        @endif
                    </section>
                @endif
            @endcan
        </div>
    </div>

    <section class="card overflow-x-auto" aria-labelledby="mutasi">
        <h2 id="mutasi" class="mb-3 font-semibold">Mutasi stok order ini</h2>
        <table class="w-full text-sm">
            <thead><tr class="border-b border-line text-left text-xs text-muted">
                <th class="p-3">Waktu</th><th class="p-3">Bahan</th><th class="p-3">Tipe</th><th class="p-3 text-right">Jumlah</th>
            </tr></thead>
            <tbody>
            @forelse ($o->movements as $m)
                <tr wire:key="mv{{ $m->id }}" class="border-b border-line/60">
                    <td class="p-3 whitespace-nowrap">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                    <td class="p-3 font-medium">{{ $m->item->nama }}</td>
                    <td class="p-3">{{ $m->tipe->label() }}</td>
                    <td class="p-3 text-right">{{ $m->qty > 0 ? '+' : '' }}{{ number_format($m->qty, 0, ',', '.') }} {{ $m->item->satuan }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="p-3 text-muted">Tidak ada mutasi stok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</div>
