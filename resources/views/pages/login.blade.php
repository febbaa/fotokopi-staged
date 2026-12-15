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

<div>
    <div class="mb-5 flex items-center gap-3">
        <span class="flex size-11 items-center justify-center rounded-lg bg-rail text-white">
            <svg width="26" height="26" viewBox="0 0 26 26" fill="none" aria-hidden="true"><circle cx="13" cy="13" r="7.5" stroke="currentColor" stroke-width="1.75"/><path d="M13 1v24M1 13h24" stroke="currentColor" stroke-width="1.75"/></svg>
        </span>
        <div>
            <h1 class="text-xl font-bold leading-tight">{{ config('app.name') }}</h1>
            <p class="text-sm text-muted">Masuk untuk mengelola toko</p>
        </div>
    </div>

    <form wire:submit="login" class="panel space-y-4 p-6">
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" type="email" wire:model="email" autocomplete="username" autofocus class="input" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <p id="email-error" class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="label">Kata sandi</label>
            <input id="password" type="password" wire:model="password" autocomplete="current-password" class="input" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password') <p id="password-error" class="field-error" role="alert">{{ $message }}</p> @enderror
        </div>

        <label class="flex min-h-11 items-center gap-2.5">
            <input type="checkbox" wire:model="remember" class="size-5"> Ingat saya
        </label>

        <button type="submit" class="btn btn-primary w-full" wire:loading.attr="disabled" wire:target="login">
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading wire:target="login">Memeriksa…</span>
        </button>
    </form>
</div>
