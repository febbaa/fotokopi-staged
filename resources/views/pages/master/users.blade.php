<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Pengguna')] class extends Component
{
    public ?int $editingId = null;
    public bool $showForm = false;
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $role = 'staff';
    public bool $aktif = true;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->editingId)],
            'password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', Rule::enum(Role::class)],
            'aktif' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['name' => 'Nama', 'role' => 'Peran'];
    }

    #[Computed]
    public function users()
    {
        return User::query()->orderBy('name')->get();
    }

    public function create(): void
    {
        $this->reset('editingId', 'name', 'email', 'password');
        $this->role = 'staff';
        $this->aktif = true;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $u = User::findOrFail($id);
        $this->editingId = $u->id;
        $this->name = $u->name;
        $this->email = $u->email;
        $this->password = '';
        $this->role = $u->role->value;
        $this->aktif = $u->aktif;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorize('manage-users');
        $data = $this->validate();
        if (blank($data['password'])) {
            unset($data['password']);
        }

        if ($this->editingId) {
            $user = User::findOrFail($this->editingId);
            // Admin tidak boleh mengunci dirinya sendiri.
            if ($user->is(auth()->user())) {
                $data['role'] = $user->role->value;
                $data['aktif'] = true;
            }
            $user->update($data);
        } else {
            User::create($data);
        }

        $this->showForm = false;
    }

    public function toggle(int $id): void
    {
        $this->authorize('manage-users');
        $u = User::findOrFail($id);
        if ($u->is(auth()->user())) {
            return;
        }
        $u->update(['aktif' => ! $u->aktif]);
    }
};
?>

<div class="space-y-6">
    <x-master-tabs />

    @if ($showForm)
        <form wire:submit="save" class="card grid max-w-xl gap-4">
            <h2 class="font-semibold">{{ $editingId ? 'Ubah pengguna' : 'Pengguna baru' }}</h2>
            <div>
                <label for="name" class="mb-1 block text-xs font-semibold text-muted">Nama</label>
                <input id="name" wire:model="name" class="input">
                @error('name') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="mb-1 block text-xs font-semibold text-muted">Email</label>
                <input id="email" type="email" wire:model="email" class="input">
                @error('email') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="mb-1 block text-xs font-semibold text-muted">Kata sandi {{ $editingId ? '(kosongkan jika tidak diubah)' : '' }}</label>
                <input id="password" type="password" wire:model="password" autocomplete="new-password" class="input">
                @error('password') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="role" class="mb-1 block text-xs font-semibold text-muted">Peran</label>
                <select id="role" wire:model="role" class="input">
                    @foreach (App\Enums\Role::cases() as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach
                </select>
                @error('role') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
            </div>
            <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" wire:model="aktif" class="size-5"> Aktif</label>
            <div class="flex gap-2">
                <button class="btn btn-primary">Simpan</button>
                <button type="button" wire:click="$set('showForm', false)" class="btn">Batal</button>
            </div>
        </form>
    @else
        <div><button wire:click="create" class="btn btn-primary">Pengguna baru</button></div>
    @endif

    <section class="card overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-line text-left text-xs text-muted">
                <th class="p-3">Nama</th><th class="p-3">Email</th><th class="p-3">Peran</th><th class="p-3">Status</th><th class="p-3"></th>
            </tr></thead>
            <tbody>
            @foreach ($this->users as $u)
                <tr wire:key="u{{ $u->id }}" class="border-b border-line/60">
                    <td class="p-3 font-medium">{{ $u->name }}</td>
                    <td class="p-3">{{ $u->email }}</td>
                    <td class="p-3">{{ $u->role->label() }}</td>
                    <td class="p-3"><x-aktif-badge :aktif="$u->aktif" /></td>
                    <td class="flex gap-2 p-3">
                        <button wire:click="edit({{ $u->id }})" class="btn">Ubah</button>
                        @unless ($u->is(auth()->user()))
                            <button wire:click="toggle({{ $u->id }})" class="btn">{{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        @endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
</div>
