<?php

namespace App\Services;

use App\Exceptions\MidtransException;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class MidtransService
{
    /** Midtrans memakai WIB untuk semua waktu tanpa zona. */
    private const TIMEZONE = 'Asia/Jakarta';

    private const FAILED_STATUSES = ['expire', 'cancel', 'deny', 'failure'];

    /** Pencarian DNS di server kadang memakan sekitar 5 detik. */
    private const CONNECT_TIMEOUT = 8;

    private const SNAP_TIMEOUT = 15;

    private const STATUS_TIMEOUT = 12;

    /** Harus lebih lama dari dua percobaan Snap beserta jedanya (2 x 15 detik + 0,3 detik). */
    private const LOCK_SECONDS = 40;

    /**
     * Mengembalikan alamat halaman bayar Snap. Transaksi pending yang masih berlaku dipakai lagi.
     *
     * @throws MidtransException
     * @throws ValidationException
     */
    public function startPayment(Booking $booking, string $finishUrl, ?string $notificationUrl): string
    {
        try {
            return Cache::lock('midtrans-booking-'.$booking->id, self::LOCK_SECONDS)->block(
                15,
                fn (): string => $this->reuseOrCreate($booking->fresh() ?? $booking, $finishUrl, $notificationUrl),
            );
        } catch (LockTimeoutException) {
            throw new MidtransException('Permintaan pembayaran sebelumnya masih diproses.');
        }
    }

    /**
     * Mencocokkan satu pembayaran dengan status transaksi di Midtrans.
     *
     * @throws MidtransException
     */
    public function sync(Payment $payment): void
    {
        $status = $this->fetchStatus((string) $payment->order_id);

        if ($status === null) {
            $this->expireUnusedPage($payment);

            return;
        }

        if ($status['order_id'] !== $payment->order_id || ! $this->amountMatches($payment, $status['gross_amount'] ?? null)) {
            Log::warning('Data transaksi Midtrans tidak cocok dengan pembayaran.', ['order_id' => $payment->order_id]);

            return;
        }

        if ($this->isPaid($status)) {
            $this->markPaid($payment, $status);
        } elseif (in_array($status['transaction_status'], self::FAILED_STATUSES, true)) {
            $this->markExpired($payment);
        }
    }

    public function hasValidSignature(string $orderId, string $statusCode, string $grossAmount, string $signature): bool
    {
        $key = (string) config('services.midtrans.signature_key');

        return $key !== '' && hash_equals(hash('sha512', $orderId.$statusCode.$grossAmount.$key), $signature);
    }

    public function amountMatches(Payment $payment, mixed $grossAmount): bool
    {
        return is_numeric($grossAmount) && (float) $grossAmount === (float) $payment->amount;
    }

    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production');
    }

    /** Alamat notifikasi hanya dikirim bila host yang dipakai dapat dijangkau Midtrans dari internet. */
    public function notificationUrl(Request $request): ?string
    {
        $host = trim($request->getHost(), '[]');
        $isLocal = $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || filter_var($host, FILTER_VALIDATE_IP) !== false;

        return $request->isSecure() && ! $isLocal ? route('midtrans.notification') : null;
    }

    private function reuseOrCreate(Booking $booking, string $finishUrl, ?string $notificationUrl): string
    {
        if ($booking->status !== 'menunggu_pembayaran' || $booking->expires_at === null) {
            $this->fail('Booking ini tidak sedang menunggu pembayaran.');
        }

        $minutesLeft = (int) floor(now()->diffInSeconds($booking->expires_at, false) / 60);

        if ($minutesLeft < 1) {
            $this->fail('Sisa waktu pembayaran kurang dari 1 menit, sehingga pembayaran lewat Midtrans tidak dapat dimulai.');
        }

        return $this->reusablePayment($booking)->snap_redirect_url
            ?? $this->createTransaction($booking, $minutesLeft, $finishUrl, $notificationUrl);
    }

    /** Penolakan bukti manual memperpanjang batas bayar, jadi transaksi sebelum penolakan memakai batas lama. */
    private function reusablePayment(Booking $booking): ?Payment
    {
        $lastRejectedAt = $booking->payments()->where('status', 'rejected')->max('verified_at');

        return $booking->payments()
            ->pendingMidtrans()
            ->whereNotNull('snap_redirect_url')
            ->when($lastRejectedAt !== null, fn ($query) => $query->where('created_at', '>', $lastRejectedAt))
            ->latest('id')
            ->first();
    }

    private function createTransaction(Booking $booking, int $minutesLeft, string $finishUrl, ?string $notificationUrl): string
    {
        $payment = $booking->payments()->make([
            'amount' => $booking->dp_amount,
            'method' => 'midtrans',
        ]);
        $payment->forceFill([
            'order_id' => $booking->code.'-'.Str::upper(Str::random(8)),
            'status' => 'pending',
        ])->save();

        $limit = ['unit' => 'minutes', 'duration' => $minutesLeft];

        try {
            $response = $this->send(
                (string) $payment->order_id,
                fn (PendingRequest $http) => $http
                    ->timeout(self::SNAP_TIMEOUT)
                    ->withHeaders(array_filter(['X-Override-Notification' => $notificationUrl]))
                    ->post($this->snapUrl().'/snap/v1/transactions', [
                        'transaction_details' => [
                            'order_id' => $payment->order_id,
                            'gross_amount' => $payment->amount,
                        ],
                        // Tanpa start_time, batas bayar baru dihitung saat pelanggan memilih metode bayar.
                        'expiry' => ['start_time' => now(self::TIMEZONE)->format('Y-m-d H:i:s O'), ...$limit],
                        'page_expiry' => $limit,
                        'callbacks' => ['finish' => $finishUrl],
                    ]),
            );

            $redirectUrl = $response->json('redirect_url');

            if (! $response->successful() || ! is_string($redirectUrl) || ! str_starts_with($redirectUrl, 'https://')) {
                throw $this->unexpectedResponse((string) $payment->order_id, $response);
            }
        } catch (MidtransException $e) {
            $payment->delete();

            throw $e;
        }

        $payment->forceFill(['snap_redirect_url' => $redirectUrl])->save();

        return $redirectUrl;
    }

    /**
     * Mengembalikan null bila pelanggan belum memilih metode bayar (Midtrans membalas 404).
     *
     * @return array<string, mixed>|null
     *
     * @throws MidtransException
     */
    private function fetchStatus(string $orderId): ?array
    {
        $response = $this->send(
            $orderId,
            fn (PendingRequest $http) => $http->timeout(self::STATUS_TIMEOUT)->get($this->apiUrl().'/v2/'.rawurlencode($orderId).'/status'),
        );
        $body = $response->json();

        if (is_array($body) && isset($body['order_id'], $body['transaction_status'])) {
            return $body;
        }

        // Kode 404 bisa muncul sebagai status HTTP atau hanya di isi balasan.
        if ($response->notFound() || (is_array($body) && (string) ($body['status_code'] ?? '') === '404')) {
            return null;
        }

        throw $this->unexpectedResponse($orderId, $response);
    }

    /**
     * @param  callable(PendingRequest): Response  $request
     *
     * @throws MidtransException
     */
    private function send(string $orderId, callable $request): Response
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            Log::warning('Server key Midtrans belum diisi.', ['order_id' => $orderId]);

            throw new MidtransException('Midtrans belum dikonfigurasi.');
        }

        try {
            return $request(
                Http::withBasicAuth($serverKey, '')
                    ->acceptJson()
                    ->asJson()
                    ->connectTimeout(self::CONNECT_TIMEOUT)
                    // Hanya koneksi gagal yang diulang. Balasan Midtrans, termasuk 404, langsung diproses.
                    ->retry(2, 300, fn (?Throwable $e): bool => $e instanceof ConnectionException, throw: false),
            );
        } catch (HttpClientException) {
            Log::warning('Midtrans tidak dapat dihubungi.', ['order_id' => $orderId]);

            throw new MidtransException('Midtrans tidak dapat dihubungi.');
        }
    }

    private function unexpectedResponse(string $orderId, Response $response): MidtransException
    {
        Log::warning('Balasan Midtrans tidak sesuai.', [
            'order_id' => $orderId,
            'http_status' => $response->status(),
        ]);

        return new MidtransException('Balasan Midtrans tidak sesuai.');
    }

    /**
     * @param  array<string, mixed>  $status
     */
    private function isPaid(array $status): bool
    {
        return $status['transaction_status'] === 'settlement'
            || ($status['transaction_status'] === 'capture' && ($status['fraud_status'] ?? null) === 'accept');
    }

    /**
     * @param  array<string, mixed>  $status
     */
    private function markPaid(Payment $payment, array $status): void
    {
        DB::transaction(function () use ($payment, $status): void {
            $booking = Booking::query()->lockForUpdate()->findOrFail($payment->booking_id);
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->status === 'verified') {
                return;
            }

            $locked->forceFill([
                'status' => 'verified',
                'payment_type' => Str::limit((string) ($status['payment_type'] ?? ''), 50, '') ?: null,
                'paid_at' => $this->paidAt($status),
            ])->save();

            if (in_array($booking->status, ['menunggu_pembayaran', 'menunggu_verifikasi'], true)) {
                $booking->forceFill(['status' => 'terkonfirmasi'])->save();
            }
        });
    }

    private function markExpired(Payment $payment): void
    {
        Payment::query()->whereKey($payment->id)->where('status', 'pending')->update(['status' => 'expired']);
    }

    /** Halaman Snap selalu berakhir sebelum batas bayar booking, jadi setelah itu tidak mungkin dibayar lagi. */
    private function expireUnusedPage(Payment $payment): void
    {
        if ($payment->booking?->expires_at?->isPast()) {
            $this->markExpired($payment);
        }
    }

    /**
     * @param  array<string, mixed>  $status
     */
    private function paidAt(array $status): Carbon
    {
        $time = $status['settlement_time'] ?? $status['transaction_time'] ?? null;

        try {
            return is_string($time)
                ? Carbon::parse($time, self::TIMEZONE)->setTimezone(config('app.timezone'))
                : Carbon::now();
        } catch (Throwable) {
            return Carbon::now();
        }
    }

    private function snapUrl(): string
    {
        return $this->isProduction() ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
    }

    private function apiUrl(): string
    {
        return $this->isProduction() ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['booking' => $message]);
    }
}
