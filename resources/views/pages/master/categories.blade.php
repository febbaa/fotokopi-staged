<?php

use App\Models\Category;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Kategori')] class extends Component
{
    public ?int $editingId = null;
    public bool $showForm = false;
    public string $nama = '';
    public bool $aktif = true;

    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100', Rule::unique('categories', 'nama')->ignore($this->editingId)],
            'aktif' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['nama' => 'Nama kategori'];
    }

    #[Computed]
    public function categories()
    {
        return Category::query()->withCount('services')->orderBy('nama')->get();
    }

    public function create(): void
    {
        $this->reset('editingId', 'nama');
        $this->aktif = true;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $c = Category::findOrFail($id);
        $this->editingId = $c->id;
        $this->nama = $c->nama;
        $this->aktif = $c->aktif;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorize('manage-master');
        $data = $this->validate();
        $this->editingId ? Category::findOrFail($this->editingId)->update($data) : Category::create($data);
        $this->showForm = false;
    }

    public function toggle(int $id): void
    {
        $this->authorize('manage-master');
        $c = Category::findOrFail($id);
        $c->update(['aktif' => ! $c->aktif]);
    }
};
?>

<div class="space-y-6">
    <x-master-tabs />

    @if ($showForm)
        <form wire:submit="save" class="card grid max-w-xl gap-4">
            <h2 class="font-semibold">{{ $editingId ? 'Ubah kategori' : 'Kategori baru' }}</h2>
            <div>
                <label for="nama" class="mb-1 block text-xs font-semibold text-muted">Nama kategori</label>
                <input id="nama" wire:model="nama" class="input">
                @error('nama') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
            </div>
            <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" wire:model="aktif" class="size-5"> Aktif</label>
            <div class="flex gap-2">
                <button class="btn btn-primary">Simpan</button>
                <button type="button" wire:click="$set('showForm', false)" class="btn">Batal</button>
            </div>
        </form>
    @else
        <div><button wire:click="create" class="btn btn-primary">Kategori baru</button></div>
    @endif

    <section class="card overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-line text-left text-xs text-muted">
                <th class="p-3">Nama</th><th class="p-3">Layanan</th><th class="p-3">Status</th><th class="p-3"></th>
            </tr></thead>
            <tbody>
            @foreach ($this->categories as $c)
                <tr wire:key="c{{ $c->id }}" class="border-b border-line/60">
                    <td class="p-3 font-medium">{{ $c->nama }}</td>
                    <td class="p-3">{{ $c->services_count }}</td>
                    <td class="p-3"><x-aktif-badge :aktif="$c->aktif" /></td>
                    <td class="flex gap-2 p-3">
                        <button wire:click="edit({{ $c->id }})" class="btn">Ubah</button>
                        <button wire:click="toggle({{ $c->id }})" class="btn">{{ $c->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
</div>
