<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::livewire('/masuk', 'pages::login')->middleware('guest')->name('login');

Route::post('/keluar', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    // Tidak ada halaman beranda: pemilik dan admin ke dashboard, staff ke daftar order.
    Route::get('/', fn () => redirect()->route(auth()->user()->can('view-reports') ? 'dashboard' : 'orders.index'))->name('home');

    Route::middleware('can:view-reports')->group(function () {
        Route::livewire('/dashboard', 'pages::dashboard')->name('dashboard');
        Route::prefix('laporan')->name('laporan.')->group(function () {
            Route::redirect('/', '/laporan/penjualan')->name('index');
            Route::livewire('/penjualan', 'pages::laporan.penjualan')->name('penjualan');
            Route::livewire('/layanan', 'pages::laporan.layanan')->name('layanan');
            Route::livewire('/stok', 'pages::laporan.stok')->name('stok');
        });
    });

    Route::middleware('can:manage-orders')->prefix('order')->name('orders.')->group(function () {
        Route::livewire('/', 'pages::orders.index')->name('index');
        Route::livewire('/baru', 'pages::orders.create')->name('create');
        Route::livewire('/{order}', 'pages::orders.show')->name('show');
    });

    Route::livewire('/stok', 'pages::stok.index')->middleware('can:view-stock')->name('stok.index');
    Route::livewire('/stok/opname', 'pages::stok.opname')->middleware('can:manage-stock')->name('stok.opname');

    Route::middleware('can:manage-master')->prefix('master')->name('master.')->group(function () {
        Route::redirect('/', '/master/layanan')->name('index');
        Route::livewire('/layanan', 'pages::master.services')->name('services');
        Route::livewire('/kategori', 'pages::master.categories')->name('categories');
        Route::livewire('/bahan', 'pages::master.items')->name('items');
        Route::livewire('/pengguna', 'pages::master.users')->middleware('can:manage-users')->name('users');
    });
});
