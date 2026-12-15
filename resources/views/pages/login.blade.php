<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::guest')] #[Title('Masuk')] class extends Component
{
    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    public function login()
    {
        $this->validate();

        $key = Str::lower($this->email).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        // Akun nonaktif tidak bisa masuk.
        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password, 'aktif' => true], $this->remember)) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
        session()->regenerate();

        return $this->redirectIntended(route('home'), navigate: true);
    }
};
?>

<form wire:submit="login" class="card w-full max-w-sm space-y-4 p-6">
    <div class="flex items-center gap-2.5 pb-2">
        <div class="flex size-8 items-center justify-center rounded-lg bg-brand text-sm font-bold text-white">OM</div>
        <h1 class="text-lg font-bold">{{ config('app.name') }}</h1>
    </div>

    <div>
        <label for="email" class="mb-1 block text-xs font-semibold text-muted">Email</label>
        <input id="email" type="email" wire:model="email" autocomplete="username" autofocus class="input">
        @error('email') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password" class="mb-1 block text-xs font-semibold text-muted">Kata sandi</label>
        <input id="password" type="password" wire:model="password" autocomplete="current-password" class="input">
        @error('password') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
    </div>

    <label class="flex min-h-11 items-center gap-2 text-sm">
        <input type="checkbox" wire:model="remember" class="size-5"> Ingat saya
    </label>

    <button type="submit" class="btn btn-primary w-full">Masuk</button>
</form>
