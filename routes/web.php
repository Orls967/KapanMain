<?php

use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Owner\CourtController;
use App\Http\Controllers\Owner\VenueController;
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
    Route::resource('venues', VenueController::class)->except(['destroy']);
    Route::resource('venues.courts', CourtController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
        ->shallow();
    Route::view('bookings', 'placeholder', ['feature' => 'Booking'])->name('bookings.index');
    Route::view('reports', 'placeholder', ['feature' => 'Laporan'])->name('reports.index');
});

// Pelanggan
Route::middleware(['auth', 'role:customer'])->name('customer.')->group(function () {
    Route::view('my-bookings', 'customer.bookings.index')->name('bookings.index');
    Route::view('explore', 'placeholder', ['feature' => 'Cari Lapangan'])->name('explore');
});

require __DIR__.'/settings.php';
