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
});
