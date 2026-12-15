<?php

use App\Actions\RecordStockIn;
use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::app')] #[Title('Stok')] class extends Component
{
    use WithPagination;

    public int|string $item_id = '';
    public int|string $qty = '';
    public string $catatan = '';

    protected function rules(): array
    {
        return [
            'item_id' => ['required', Rule::exists('items', 'id')->where('aktif', true)],
            'qty' => ['required', 'integer', 'min:1', 'max:1000000'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['item_id' => 'Bahan', 'qty' => 'Jumlah', 'catatan' => 'Catatan'];
    }

    #[Computed]
    public function items()
    {
        return Item::query()->orderBy('nama')->get();
    }

    #[Computed]
    public function movements()
    {
        return StockMovement::with(['item:id,nama,satuan', 'user:id,name'])->latest('id')->paginate(15);
    }

    public function save(RecordStockIn $recordStockIn): void
    {
        $this->authorize('manage-stock');
        $data = $this->validate();

        $recordStockIn->execute(Item::findOrFail($data['item_id']), (int) $data['qty'], $data['catatan'] ?: null, auth()->user());

        $this->reset('item_id', 'qty', 'catatan');
        $this->resetPage();
        unset($this->items, $this->movements);
        session()->flash('ok', 'Stok masuk tercatat.');
    }
};
?>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold tracking-tight">Stok</h1>
        @can('manage-stock') <a href="{{ route('stok.opname') }}" class="btn">Stok opname</a> @endcan
    </div>

    @if (session('ok'))
        <p class="card border-ok text-sm text-ok" role="status">{{ session('ok') }}</p>
    @endif

    @can('manage-stock')
        <form wire:submit="save" class="card grid max-w-3xl gap-4 sm:grid-cols-4">
            <h2 class="font-semibold sm:col-span-4">Stok masuk</h2>
            <div class="sm:col-span-2">
                <label for="item" class="mb-1 block text-xs font-semibold text-muted">Bahan</label>
                <select id="item" wire:model="item_id" class="input">
                    <option value="">Pilih bahan</option>
                    @foreach ($this->items->where('aktif', true) as $i)
                        <option value="{{ $i->id }}">{{ $i->nama }} ({{ $i->satuan }})</option>
                    @endforeach
                </select>
                @error('item_id') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="qty" class="mb-1 block text-xs font-semibold text-muted">Jumlah</label>
                <input id="qty" type="number" min="1" wire:model="qty" class="input">
                @error('qty') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="catatan" class="mb-1 block text-xs font-semibold text-muted">Catatan / supplier</label>
                <input id="catatan" wire:model="catatan" class="input">
                @error('catatan') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-4"><button class="btn btn-primary">Catat stok masuk</button></div>
        </form>
    @endcan

    <section class="card overflow-x-auto" aria-labelledby="daftar-stok">
        <h2 id="daftar-stok" class="mb-3 font-semibold">Stok bahan</h2>
        <table class="w-full text-sm">
            <thead><tr class="border-b border-line text-left text-xs text-muted">
                <th class="p-3">Bahan</th><th class="p-3 text-right">Stok</th><th class="p-3">Satuan</th>
                <th class="p-3 text-right">Minimum</th><th class="p-3">Status</th>
            </tr></thead>
            <tbody>
            @foreach ($this->items as $i)
                <tr wire:key="s{{ $i->id }}" class="border-b border-line/60">
                    <td class="p-3 font-medium">{{ $i->nama }} @unless ($i->aktif)<span class="text-xs text-muted">(nonaktif)</span>@endunless</td>
                    <td class="p-3 text-right">{{ number_format($i->stok_saat_ini, 0, ',', '.') }}</td>
                    <td class="p-3">{{ $i->satuan }}</td>
                    <td class="p-3 text-right">{{ number_format($i->stok_minimum, 0, ',', '.') }}</td>
                    <td class="p-3"><x-stok-status :status="$i->status()" /></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <section class="card overflow-x-auto" aria-labelledby="riwayat">
        <h2 id="riwayat" class="mb-3 font-semibold">Riwayat mutasi</h2>
        <table class="w-full text-sm">
            <thead><tr class="border-b border-line text-left text-xs text-muted">
                <th class="p-3">Waktu</th><th class="p-3">Bahan</th><th class="p-3">Tipe</th>
                <th class="p-3 text-right">Jumlah</th><th class="p-3">Catatan</th><th class="p-3">Oleh</th>
            </tr></thead>
            <tbody>
            @forelse ($this->movements as $m)
                <tr wire:key="m{{ $m->id }}" class="border-b border-line/60">
                    <td class="p-3 whitespace-nowrap">{{ $m->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                    <td class="p-3 font-medium">{{ $m->item->nama }}</td>
                    <td class="p-3">{{ $m->tipe->label() }}</td>
                    <td class="p-3 text-right">{{ $m->qty > 0 ? '+' : '' }}{{ number_format($m->qty, 0, ',', '.') }} {{ $m->item->satuan }}</td>
                    <td class="p-3">{{ $m->catatan ?? '-' }}</td>
                    <td class="p-3">{{ $m->user->name }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-3 text-muted">Belum ada mutasi stok.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="mt-3">{{ $this->movements->links() }}</div>
    </section>
</div>
