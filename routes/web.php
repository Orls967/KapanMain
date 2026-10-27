<?php

use App\Http\Controllers\DashboardRedirectController;
use Illuminate\Support\Facades\Route;

// Halaman publik / pencarian venue
Route::view('/', 'placeholder', ['feature' => 'Cari Lapangan'])->name('home');
Route::view('venues', 'placeholder', ['feature' => 'Cari Lapangan'])->name('venues.index');

Route::get('dashboard', DashboardRedirectController::class)
    ->middleware(['auth'])
    ->name('dashboard');

// Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('dashboard', 'admin.dashboard')->name('dashboard');
    Route::view('venues', 'placeholder', ['feature' => 'Verifikasi Venue'])->name('venues.index');
    Route::view('users', 'placeholder', ['feature' => 'Pengguna'])->name('users.index');
});

// Pemilik
Route::middleware(['auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::view('dashboard', 'owner.dashboard')->name('dashboard');
    Route::view('courts', 'placeholder', ['feature' => 'Lapangan'])->name('courts.index');
    Route::view('bookings', 'placeholder', ['feature' => 'Booking'])->name('bookings.index');
    Route::view('reports', 'placeholder', ['feature' => 'Laporan'])->name('reports.index');
});

// Pelanggan
Route::middleware(['auth', 'role:customer'])->name('customer.')->group(function () {
    Route::view('my-bookings', 'customer.bookings.index')->name('bookings.index');
    Route::view('explore', 'placeholder', ['feature' => 'Cari Lapangan'])->name('explore');
});

require __DIR__.'/settings.php';
