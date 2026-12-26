<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\MidtransException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingExpiryService;
use App\Services\MidtransService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MidtransPaymentController extends Controller
{
    public function store(Request $request, Booking $booking, MidtransService $midtrans): RedirectResponse
    {
        Gate::authorize('uploadPayment', $booking);
        Gate::authorize('create', [Payment::class, $booking]);

        $ownedBooking = $request->user()->bookings()->findOrFail($booking->id);
        $detailUrl = route('customer.bookings.show', $ownedBooking);

        try {
            $paymentUrl = $midtrans->startPayment($ownedBooking, $detailUrl, $midtrans->notificationUrl($request));
        } catch (ValidationException $e) {
            throw $e->redirectTo($detailUrl);
        } catch (MidtransException) {
            return redirect($detailUrl)
                ->with('error', 'Pembayaran lewat Midtrans sedang tidak dapat digunakan. Coba lagi beberapa saat, atau unggah bukti transfer di bagian Pembayaran manual.')
                ->with('manual_payment', true);
        }

        return redirect()->away($paymentUrl);
    }

    public function sync(Request $request, Booking $booking, BookingExpiryService $expiry): RedirectResponse
    {
        Gate::authorize('view', $booking);

        $ownedBooking = $request->user()->bookings()->findOrFail($booking->id);

        // Halaman detail yang terbuka setelah ini tidak perlu memeriksa status yang sama sekali lagi.
        $response = redirect()
            ->route('customer.bookings.show', $ownedBooking)
            ->with('payment_checked', $ownedBooking->id);

        if (! $expiry->syncAndRelease($ownedBooking)) {
            return $response->with('error', 'Status pembayaran belum dapat dipastikan karena Midtrans tidak merespons. Coba lagi beberapa saat.');
        }

        $isPaid = $ownedBooking->payments()
            ->where('method', 'midtrans')
            ->where('status', 'verified')
            ->exists();

        return $isPaid
            ? $response->with('status', 'Pembayaran Midtrans sudah diterima.')
            : $response->with('warning', 'Pembayaran Midtrans belum diterima.');
    }
}
