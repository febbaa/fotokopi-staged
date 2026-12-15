<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Beranda')] class extends Component
{
    /** Hak akses peran ini, dari Gate (matriks PRD bagian 5). */
    public function with(): array
    {
        $labels = [
            'view-reports' => 'Melihat dashboard dan laporan',
            'manage-orders' => 'Membuat order dan mengubah status',
            'cancel-order' => 'Membatalkan order',
            'manage-master' => 'Mengelola master data',
            'manage-stock' => 'Mengelola stok masuk dan opname',
            'view-stock' => 'Melihat stok',
            'manage-users' => 'Mengelola pengguna',
        ];

        return ['akses' => collect($labels)->map(fn ($label, $ability) => [$label, auth()->user()->can($ability)])];
    }
};
?>

<div class="space-y-6">
    <h1 class="text-2xl font-bold">Selamat datang, {{ auth()->user()->name }}</h1>

    <section class="card max-w-xl space-y-3" aria-labelledby="akses">
        <h2 id="akses" class="text-base font-bold">Hak akses peran {{ auth()->user()->role->label() }}</h2>
        <ul class="space-y-1.5 text-sm">
            @foreach ($akses as [$label, $boleh])
                <li class="flex items-center gap-2">
                    <span class="{{ $boleh ? 'text-ok' : 'text-muted' }} font-semibold">{{ $boleh ? 'Boleh' : 'Tidak' }}</span>
                    <span>{{ $label }}</span>
                </li>
            @endforeach
        </ul>
    </section>
</div>
