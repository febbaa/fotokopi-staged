<?php

use App\Models\Item;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Bahan')] class extends Component
{
    public ?int $editingId = null;
    public bool $showForm = false;
    public string $nama = '';
    public string $satuan = 'lembar';
    public int|string $stok_minimum = 0;
    public bool $aktif = true;

    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100', Rule::unique('items', 'nama')->ignore($this->editingId)],
            'satuan' => ['required', Rule::in(['lembar', 'pcs'])],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'aktif' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['nama' => 'Nama bahan', 'stok_minimum' => 'Stok minimum'];
    }

    #[Computed]
    public function items()
    {
        return Item::query()->orderBy('nama')->get();
    }

    public function create(): void
    {
        $this->reset('editingId', 'nama');
        $this->satuan = 'lembar';
        $this->stok_minimum = 0;
        $this->aktif = true;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $i = Item::findOrFail($id);
        $this->editingId = $i->id;
        $this->nama = $i->nama;
        $this->satuan = $i->satuan;
        $this->stok_minimum = $i->stok_minimum;
        $this->aktif = $i->aktif;
        $this->resetValidation();
        $this->showForm = true;
    }

    // Stok awal/perubahan stok lewat Stok masuk & opname (ledger), bukan dari form ini.
    public function save(): void
    {
        $this->authorize('manage-master');
        $data = $this->validate();
        $this->editingId ? Item::findOrFail($this->editingId)->update($data) : Item::create($data);
        $this->showForm = false;
    }

    public function toggle(int $id): void
    {
        $this->authorize('manage-master');
        $i = Item::findOrFail($id);
        $i->update(['aktif' => ! $i->aktif]);
    }
};
?>

<div class="space-y-6">
    <x-master-tabs />

    @if ($showForm)
        <form wire:submit="save" class="card grid max-w-xl gap-4">
            <h2 class="font-semibold">{{ $editingId ? 'Ubah bahan' : 'Bahan baru' }}</h2>
            <div>
                <label for="nama" class="mb-1 block text-xs font-semibold text-muted">Nama bahan</label>
                <input id="nama" wire:model="nama" class="input">
                @error('nama') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="satuan" class="mb-1 block text-xs font-semibold text-muted">Satuan terkecil</label>
                    <select id="satuan" wire:model="satuan" class="input">
                        <option value="lembar">lembar</option>
                        <option value="pcs">pcs</option>
                    </select>
                    @error('satuan') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="min" class="mb-1 block text-xs font-semibold text-muted">Stok minimum</label>
                    <input id="min" type="number" min="0" wire:model="stok_minimum" class="input">
                    @error('stok_minimum') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>
            <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" wire:model="aktif" class="size-5"> Aktif</label>
            <div class="flex gap-2">
                <button class="btn btn-primary">Simpan</button>
                <button type="button" wire:click="$set('showForm', false)" class="btn">Batal</button>
            </div>
        </form>
    @else
        <div><button wire:click="create" class="btn btn-primary">Bahan baru</button></div>
    @endif

    <section class="card overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-line text-left text-xs text-muted">
                <th class="p-3">Bahan</th><th class="p-3">Satuan</th><th class="p-3 text-right">Stok</th>
                <th class="p-3 text-right">Minimum</th><th class="p-3">Stok</th><th class="p-3">Status</th><th class="p-3"></th>
            </tr></thead>
            <tbody>
            @foreach ($this->items as $i)
                <tr wire:key="i{{ $i->id }}" class="border-b border-line/60">
                    <td class="p-3 font-medium">{{ $i->nama }}</td>
                    <td class="p-3">{{ $i->satuan }}</td>
                    <td class="p-3 text-right">{{ number_format($i->stok_saat_ini, 0, ',', '.') }}</td>
                    <td class="p-3 text-right">{{ number_format($i->stok_minimum, 0, ',', '.') }}</td>
                    <td class="p-3">{{ $i->status()->label() }}</td>
                    <td class="p-3"><x-aktif-badge :aktif="$i->aktif" /></td>
                    <td class="flex gap-2 p-3">
                        <button wire:click="edit({{ $i->id }})" class="btn">Ubah</button>
                        <button wire:click="toggle({{ $i->id }})" class="btn">{{ $i->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
</div>
