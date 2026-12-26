<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function store(StorePaymentRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('uploadPayment', $booking);
        Gate::authorize('create', [Payment::class, $booking]);

        $ownedBooking = $request->user()
            ->bookings()
            ->findOrFail($booking->id);

        if ($ownedBooking->status !== 'menunggu_pembayaran') {
            throw ValidationException::withMessages([
                'proof' => 'Bukti pembayaran hanya dapat diunggah saat booking berstatus menunggu pembayaran.',
            ]);
        }

        if ($ownedBooking->expires_at !== null && now()->gt($ownedBooking->expires_at)) {
            throw ValidationException::withMessages([
                'proof' => 'Batas waktu unggah bukti pembayaran DP telah berakhir.',
            ]);
        }

        $validated = $request->validated();
        $proofPath = $request->file('proof')->store('payments', 'local');

        DB::transaction(function () use ($ownedBooking, $validated, $proofPath): void {
            // Pembayaran Midtrans bisa masuk saat berkas diunggah, jadi status dibaca ulang dengan kunci.
            $locked = Booking::query()->lockForUpdate()->findOrFail($ownedBooking->id);

            if ($locked->status !== 'menunggu_pembayaran') {
                Storage::disk('local')->delete($proofPath);

                throw ValidationException::withMessages([
                    'proof' => 'Status booking sudah berubah, sehingga bukti pembayaran tidak disimpan.',
                ]);
            }

            $payment = $locked->payments()->make([
                'amount' => $locked->dp_amount,
                'method' => (string) $validated['method'],
                'proof_path' => $proofPath,
            ]);

            $payment->forceFill([
                'status' => 'pending',
            ])->save();

            $locked->forceFill([
                'status' => 'menunggu_verifikasi',
            ])->save();
        });

        return redirect()
            ->route('customer.bookings.show', $ownedBooking)
            ->with('status', 'Bukti pembayaran DP berhasil diunggah dan sedang menunggu verifikasi pemilik venue.');
    }

    public function proof(Request $request, Payment $payment): StreamedResponse
    {
        Gate::authorize('view', $payment);

        $ownedPayment = Payment::query()
            ->with('booking')
            ->whereHas('booking', fn ($query) => $query->where('customer_id', $request->user()->id))
            ->findOrFail($payment->id);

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
}
