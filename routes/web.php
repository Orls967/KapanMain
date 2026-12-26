<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VenueController as AdminVenueController;
use App\Http\Controllers\Customer\BookingController as CustomerBookingController;
use App\Http\Controllers\Customer\MidtransPaymentController;
use App\Http\Controllers\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\Owner\BookingController as OwnerBookingController;
use App\Http\Controllers\Owner\CourtController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\PaymentController as OwnerPaymentController;
use App\Http\Controllers\Owner\ReportController as OwnerReportController;
use App\Http\Controllers\Owner\VenueController;
use App\Http\Controllers\PublicVenueController;
use Illuminate\Support\Facades\Route;

// Halaman publik / pencarian dan detail venue
Route::get('/', [PublicVenueController::class, 'index'])->name('home');
Route::get('venues/{venue:slug}', [PublicVenueController::class, 'show'])->name('venues.show');

// Notifikasi pembayaran dari Midtrans (diverifikasi lewat signature, tanpa login dan CSRF)
Route::post('midtrans/notification', MidtransNotificationController::class)->name('midtrans.notification');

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
    Route::get('dashboard', OwnerDashboardController::class)->name('dashboard');
    Route::resource('venues', VenueController::class)->except(['destroy']);
    Route::resource('venues.courts', CourtController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
        ->shallow();
    Route::get('bookings', [OwnerBookingController::class, 'index'])->name('bookings.index');
    Route::get('bookings/{booking}', [OwnerBookingController::class, 'show'])->name('bookings.show');
    Route::patch('bookings/{booking}/cancel', [OwnerBookingController::class, 'cancel'])->name('bookings.cancel');
    Route::patch('bookings/{booking}/complete', [OwnerBookingController::class, 'complete'])->name('bookings.complete');
    Route::patch('payments/{payment}/verify', [OwnerPaymentController::class, 'verify'])->name('payments.verify');
    Route::patch('payments/{payment}/reject', [OwnerPaymentController::class, 'reject'])->name('payments.reject');
    Route::get('payments/{payment}/proof', [OwnerPaymentController::class, 'proof'])->name('payments.proof');
    Route::get('reports', [OwnerReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [OwnerReportController::class, 'export'])->name('reports.export');
});

// Pelanggan
Route::middleware(['auth', 'role:customer'])->name('customer.')->group(function () {
    Route::post('bookings', [CustomerBookingController::class, 'store'])->name('bookings.store');
    Route::get('my-bookings', [CustomerBookingController::class, 'index'])->name('bookings.index');
    Route::get('my-bookings/{booking}', [CustomerBookingController::class, 'show'])->name('bookings.show');
    Route::patch('bookings/{booking}/cancel', [CustomerBookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('bookings/{booking}/payments', [CustomerPaymentController::class, 'store'])->name('payments.store');
    Route::post('bookings/{booking}/midtrans', [MidtransPaymentController::class, 'store'])->name('midtrans.store');
    Route::post('bookings/{booking}/midtrans/sync', [MidtransPaymentController::class, 'sync'])->name('midtrans.sync');
    Route::get('payments/{payment}/proof', [CustomerPaymentController::class, 'proof'])->name('payments.proof');
});

require __DIR__.'/settings.php';
