<?php

namespace App\Http\Controllers;

use App\Exceptions\MidtransException;
use App\Models\Payment;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, MidtransService $midtrans): JsonResponse
    {
        $field = function (string $key) use ($request): string {
            $value = $request->input($key);

            return is_scalar($value) ? (string) $value : '';
        };

        $orderId = $field('order_id');
        $grossAmount = $field('gross_amount');

        if (! $midtrans->hasValidSignature($orderId, $field('status_code'), $grossAmount, $field('signature_key'))) {
            return response()->json(['message' => 'Tanda tangan notifikasi tidak sah.'], 403);
        }

        $payment = Payment::query()->where('method', 'midtrans')->where('order_id', $orderId)->first();

        if ($payment === null) {
            return response()->json(['message' => 'Transaksi tidak ditemukan.'], 404);
        }

        if (! $midtrans->amountMatches($payment, $grossAmount)) {
            return response()->json(['message' => 'Nominal tidak cocok.'], 422);
        }

        try {
            $midtrans->sync($payment);
        } catch (MidtransException) {
            // Balasan 503 membuat Midtrans mengirim ulang notifikasi ini.
            return response()->json(['message' => 'Status transaksi belum dapat dipastikan.'], 503);
        }

        return response()->json(['message' => 'Notifikasi diproses.']);
    }
}
