<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VenueController as AdminVenueController;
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
    Route::get('dashboard', AdminDashboardController::class)->name('dashboard');
    Route::get('venues', [AdminVenueController::class, 'index'])->name('venues.index');
    Route::patch('venues/{venue}/status', [AdminVenueController::class, 'updateStatus'])->name('venues.status');
    Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('users/{user}/status', [AdminUserController::class, 'updateStatus'])->name('users.status');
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
