<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function proof(Request $request, Payment $payment): StreamedResponse
    {
        Gate::authorize('view', $payment);

        $ownedPayment = $this->findOwnedPayment($request, $payment);

        if (! $ownedPayment->proof_path || ! Storage::disk('local')->exists($ownedPayment->proof_path)) {
            abort(404);
        }

        $extension = strtolower(pathinfo($ownedPayment->proof_path, PATHINFO_EXTENSION));
        if ($extension === 'pdf') {
            $downloadName = 'bukti-dp-'.($ownedPayment->booking?->code ?? $ownedPayment->id).'.pdf';

            return Storage::disk('local')->download($ownedPayment->proof_path, $downloadName);
        }

        return Storage::disk('local')->response($ownedPayment->proof_path);
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('verify', $payment);

        $ownedPayment = $this->findOwnedPayment($request, $payment);
        $booking = $ownedPayment->booking;

        if ($booking === null || $ownedPayment->status !== 'pending' || $booking->status !== 'menunggu_verifikasi') {
            $message = 'Bukti pembayaran ini tidak dapat diverifikasi.';

            return redirect()
                ->route('owner.bookings.show', $booking ?? $ownedPayment->booking_id)
                ->with('error', $message)
                ->withErrors(['payment' => $message]);
        }

        DB::transaction(function () use ($ownedPayment, $booking, $request): void {
            $ownedPayment->forceFill([
                'status' => 'verified',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ])->save();

            $booking->forceFill([
                'status' => 'terkonfirmasi',
            ])->save();
        });

        return redirect()
            ->route('owner.bookings.show', $booking)
            ->with('status', 'Pembayaran DP berhasil diverifikasi dan status booking kini terkonfirmasi.');
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('reject', $payment);

        $ownedPayment = $this->findOwnedPayment($request, $payment);
        $booking = $ownedPayment->booking;

        if ($booking === null || $ownedPayment->status !== 'pending' || $booking->status !== 'menunggu_verifikasi') {
            $message = 'Bukti pembayaran ini tidak dapat ditolak.';

            return redirect()
                ->route('owner.bookings.show', $booking ?? $ownedPayment->booking_id)
                ->with('error', $message)
                ->withErrors(['payment' => $message]);
        }

        $windowMinutes = (int) config('kapanmain.payment_window_minutes', 30);

        DB::transaction(function () use ($ownedPayment, $booking, $request, $windowMinutes): void {
            $ownedPayment->forceFill([
                'status' => 'rejected',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ])->save();

            // Booking yang sudah dibayar lewat Midtrans pada saat bersamaan tidak boleh dibuka lagi.
            Booking::query()
                ->whereKey($booking->id)
                ->where('status', 'menunggu_verifikasi')
                ->update([
                    'status' => 'menunggu_pembayaran',
                    'expires_at' => now()->addMinutes($windowMinutes),
                ]);
        });

        return redirect()
            ->route('owner.bookings.show', $booking)
            ->with('status', 'Bukti pembayaran DP ditolak. Batas waktu unggah ulang diperpanjang 30 menit.');
    }

    private function findOwnedPayment(Request $request, Payment $payment): Payment
    {
        $venueIds = $request->user()->venues()->pluck('id');
        $courtIds = Court::withTrashed()->whereIn('venue_id', $venueIds)->pluck('id');

        return Payment::query()
            ->with('booking')
            ->whereHas('booking', fn ($query) => $query->whereIn('court_id', $courtIds))
            ->findOrFail($payment->id);
    }
}
