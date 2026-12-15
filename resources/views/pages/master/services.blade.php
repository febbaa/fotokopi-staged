<?php

use App\Models\Category;
use App\Models\Item;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Layanan')] class extends Component
{
    public ?int $editingId = null;
    public bool $showForm = false;
    public string $kode = '';
    public string $nama = '';
    public int|string $category_id = '';
    public string $satuan = '';
    public int|string $harga = 0;
    public bool $aktif = true;
    /** @var array<int, array{item_id: int|string, qty_per_unit: int|string}> */
    public array $bahan = [];

    protected function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:20', Rule::unique('services', 'kode')->ignore($this->editingId)],
            'nama' => ['required', 'string', 'max:150'],
            'category_id' => ['required', Rule::exists('categories', 'id')],
            'satuan' => ['required', Rule::in(config('fotokopi.service_units'))],
            'harga' => ['required', 'integer', 'min:0'],
            'aktif' => ['boolean'],
            'bahan' => ['array'],
            'bahan.*.item_id' => ['required', 'distinct', Rule::exists('items', 'id')],
            'bahan.*.qty_per_unit' => ['required', 'integer', 'min:1'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'kode' => 'Kode', 'nama' => 'Nama layanan', 'category_id' => 'Kategori', 'satuan' => 'Satuan',
            'bahan.*.item_id' => 'Bahan', 'bahan.*.qty_per_unit' => 'Jumlah bahan',
        ];
    }

    #[Computed]
    public function services()
    {
        return Service::query()->with(['category', 'items'])->orderBy('kode')->get();
    }

    #[Computed]
    public function categories()
    {
        return Category::query()->where('aktif', true)->orderBy('nama')->get();
    }

    #[Computed]
    public function itemOptions()
    {
        return Item::query()->where('aktif', true)->orderBy('nama')->get();
    }

    public function create(): void
    {
        $this->reset('editingId', 'kode', 'nama', 'category_id', 'satuan', 'bahan');
        $this->harga = 0;
        $this->aktif = true;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $s = Service::with('items')->findOrFail($id);
        $this->editingId = $s->id;
        $this->kode = $s->kode;
        $this->nama = $s->nama;
        $this->category_id = $s->category_id;
        $this->satuan = $s->satuan;
        $this->harga = $s->harga;
        $this->aktif = $s->aktif;
        $this->bahan = $s->items->map(fn ($i) => ['item_id' => $i->id, 'qty_per_unit' => $i->pivot->qty_per_unit])->all();
        $this->resetValidation();
        $this->showForm = true;
    }

    public function addBahan(): void
    {
        $this->bahan[] = ['item_id' => '', 'qty_per_unit' => 1];
    }

    public function removeBahan(int $index): void
    {
        unset($this->bahan[$index]);
        $this->bahan = array_values($this->bahan);
    }

    public function save(): void
    {
        $this->authorize('manage-master');
        $data = $this->validate();
        $mapping = collect($data['bahan'])->mapWithKeys(fn ($b) => [(int) $b['item_id'] => ['qty_per_unit' => (int) $b['qty_per_unit']]]);
        unset($data['bahan']);

        DB::transaction(function () use ($data, $mapping) {
            $service = $this->editingId ? tap(Service::findOrFail($this->editingId))->update($data) : Service::create($data);
            $service->items()->sync($mapping->all());
        });

        $this->showForm = false;
    }

    public function toggle(int $id): void
    {
        $this->authorize('manage-master');
        $s = Service::findOrFail($id);
        $s->update(['aktif' => ! $s->aktif]);
    }
};
?>

<div class="space-y-6">
    <x-master-tabs />

    @if ($showForm)
        <form wire:submit="save" class="panel p-5 grid max-w-3xl gap-4">
            <h2 class="font-semibold">{{ $editingId ? 'Ubah layanan' : 'Layanan baru' }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode" class="label">Kode</label>
                    <input id="kode" wire:model="kode" class="input">
                    @error('kode') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="nama" class="label">Nama layanan</label>
                    <input id="nama" wire:model="nama" class="input">
                    @error('nama') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="cat" class="label">Kategori</label>
                    <select id="cat" wire:model="category_id" class="input">
                        <option value="">Pilih kategori</option>
                        @foreach ($this->categories as $c)<option value="{{ $c->id }}">{{ $c->nama }}</option>@endforeach
                    </select>
                    @error('category_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="satuan" class="label">Satuan</label>
                        <select id="satuan" wire:model="satuan" class="input">
                            <option value="">Pilih satuan</option>
                            @foreach (config('fotokopi.service_units') as $u)<option value="{{ $u }}">{{ $u }}</option>@endforeach
                        </select>
                        @error('satuan') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="harga" class="label">Harga (Rp)</label>
                        <input id="harga" type="number" min="0" wire:model="harga" class="input">
                        @error('harga') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <fieldset class="space-y-2">
                <legend class="text-xs font-semibold text-muted">Bahan terpakai per 1 satuan layanan</legend>
                @foreach ($bahan as $n => $row)
                    <div wire:key="b{{ $n }}" class="flex flex-wrap items-start gap-2">
                        <div class="min-w-48 flex-1">
                            <select wire:model="bahan.{{ $n }}.item_id" aria-label="Bahan" class="input">
                                <option value="">Pilih bahan</option>
                                @foreach ($this->itemOptions as $i)<option value="{{ $i->id }}">{{ $i->nama }} ({{ $i->satuan }})</option>@endforeach
                            </select>
                            @error("bahan.$n.item_id") <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div class="w-28">
                            <input type="number" min="1" wire:model="bahan.{{ $n }}.qty_per_unit" aria-label="Jumlah" class="input">
                            @error("bahan.$n.qty_per_unit") <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <button type="button" wire:click="removeBahan({{ $n }})" class="btn">Hapus</button>
                    </div>
                @endforeach
                <button type="button" wire:click="addBahan" class="btn">Tambah bahan</button>
            </fieldset>

            <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" wire:model="aktif" class="size-5"> Aktif</label>
            <div class="flex gap-2">
                <button class="btn btn-primary">Simpan</button>
                <button type="button" wire:click="$set('showForm', false)" class="btn">Batal</button>
            </div>
        </form>
    @else
        <div><button wire:click="create" class="btn btn-primary">Layanan baru</button></div>
    @endif

    <section class="panel overflow-x-auto">
        <table class="table">
            <thead><tr>
                <th>Kode</th><th>Layanan</th><th>Kategori</th>
                <th class="num">Harga</th><th>Bahan</th><th>Status</th><th></th>
            </tr></thead>
            <tbody>
            @foreach ($this->services as $s)
                <tr wire:key="s{{ $s->id }}" class="border-b border-line-soft">
                    <td class="font-semibold">{{ $s->kode }}</td>
                    <td>{{ $s->nama }}<span class="text-muted"> / {{ $s->satuan }}</span></td>
                    <td>{{ $s->category->nama }}</td>
                    <td class="num">Rp {{ number_format($s->harga, 0, ',', '.') }}</td>
                    <td class="text-muted">{{ $s->items->map(fn ($i) => $i->pivot->qty_per_unit.' '.$i->nama)->join(', ') ?: '-' }}</td>
                    <td><x-aktif-badge :aktif="$s->aktif" /></td>
                    <td class="act">
                        <button wire:click="edit({{ $s->id }})" class="btn">Ubah</button>
                        <button wire:click="toggle({{ $s->id }})" class="btn">{{ $s->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
</div>
