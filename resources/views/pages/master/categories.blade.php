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
        <form wire:submit="save" class="panel p-5 grid max-w-xl gap-4">
            <h2 class="font-semibold">{{ $editingId ? 'Ubah kategori' : 'Kategori baru' }}</h2>
            <div>
                <label for="nama" class="label">Nama kategori</label>
                <input id="nama" wire:model="nama" class="input">
                @error('nama') <p class="field-error" role="alert">{{ $message }}</p> @enderror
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

    <section class="panel overflow-x-auto">
        <table class="table">
            <thead><tr>
                <th>Nama</th><th>Layanan</th><th>Status</th><th></th>
            </tr></thead>
            <tbody>
            @foreach ($this->categories as $c)
                <tr wire:key="c{{ $c->id }}" class="border-b border-line-soft">
                    <td class="font-medium">{{ $c->nama }}</td>
                    <td>{{ $c->services_count }}</td>
                    <td><x-aktif-badge :aktif="$c->aktif" /></td>
                    <td class="act">
                        <button wire:click="edit({{ $c->id }})" class="btn">Ubah</button>
                        <button wire:click="toggle({{ $c->id }})" class="btn">{{ $c->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
</div>
