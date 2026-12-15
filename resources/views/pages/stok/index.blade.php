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
        <p class="panel border-ok text-sm text-ok" role="status">{{ session('ok') }}</p>
    @endif

    @can('manage-stock')
        <form wire:submit="save" class="panel p-5 grid max-w-3xl gap-4 sm:grid-cols-4">
            <h2 class="font-semibold sm:col-span-4">Stok masuk</h2>
            <div class="sm:col-span-2">
                <label for="item" class="label">Bahan</label>
                <select id="item" wire:model="item_id" class="input">
                    <option value="">Pilih bahan</option>
                    @foreach ($this->items->where('aktif', true) as $i)
                        <option value="{{ $i->id }}">{{ $i->nama }} ({{ $i->satuan }})</option>
                    @endforeach
                </select>
                @error('item_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="qty" class="label">Jumlah</label>
                <input id="qty" type="number" min="1" wire:model="qty" class="input">
                @error('qty') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="catatan" class="label">Catatan / supplier</label>
                <input id="catatan" wire:model="catatan" class="input">
                @error('catatan') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-4"><button class="btn btn-primary">Catat stok masuk</button></div>
        </form>
    @endcan

    <section class="panel overflow-x-auto" aria-labelledby="daftar-stok">
        <h2 id="daftar-stok" class="mb-3 font-semibold">Stok bahan</h2>
        <table class="table">
            <thead><tr>
                <th>Bahan</th><th class="num">Stok</th><th>Satuan</th>
                <th class="num">Minimum</th><th>Status</th>
            </tr></thead>
            <tbody>
            @foreach ($this->items as $i)
                <tr wire:key="s{{ $i->id }}" class="border-b border-line-soft">
                    <td class="font-medium">{{ $i->nama }} @unless ($i->aktif)<span class="text-xs text-muted">(nonaktif)</span>@endunless</td>
                    <td class="num">{{ number_format($i->stok_saat_ini, 0, ',', '.') }}</td>
                    <td>{{ $i->satuan }}</td>
                    <td class="num">{{ number_format($i->stok_minimum, 0, ',', '.') }}</td>
                    <td><x-stok-status :status="$i->status()" /></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <section class="panel overflow-x-auto" aria-labelledby="riwayat">
        <h2 id="riwayat" class="mb-3 font-semibold">Riwayat mutasi</h2>
        <table class="table">
            <thead><tr>
                <th>Waktu</th><th>Bahan</th><th>Tipe</th>
                <th class="num">Jumlah</th><th>Catatan</th><th>Oleh</th>
            </tr></thead>
            <tbody>
            @forelse ($this->movements as $m)
                <tr wire:key="m{{ $m->id }}" class="border-b border-line-soft">
                    <td class="whitespace-nowrap">{{ $m->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                    <td class="font-medium">{{ $m->item->nama }}</td>
                    <td>{{ $m->tipe->label() }}</td>
                    <td class="num">{{ $m->qty > 0 ? '+' : '' }}{{ number_format($m->qty, 0, ',', '.') }} {{ $m->item->satuan }}</td>
                    <td>{{ $m->catatan ?? '-' }}</td>
                    <td>{{ $m->user->name }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-3 text-muted">Belum ada mutasi stok.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="mt-3">{{ $this->movements->links() }}</div>
    </section>
</div>
