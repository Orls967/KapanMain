<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SNAP_ENDPOINT = 'https://app.sandbox.midtrans.com/snap/v1/transactions';

    private const STATUS_ENDPOINT = 'https://api.sandbox.midtrans.com/v2/*/status';

    private const PAY_URL = 'https://app.sandbox.midtrans.com/snap/v4/redirection/token-uji';

    private const SIGNATURE_KEY = 'signature-key-uji';

    private User $owner;

    private User $customer;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key' => 'server-key-uji',
            'services.midtrans.signature_key' => self::SIGNATURE_KEY,
            'services.midtrans.is_production' => false,
        ]);

        Http::preventStrayRequests();
        Sleep::fake();
        $this->travelTo(now()->startOfDay()->setHour(9));

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $venue = Venue::factory()->create([
            'owner_id' => $this->owner->id,
            'open_hour' => 8,
            'close_hour' => 23,
            'status' => 'active',
        ]);
        $court = Court::factory()->create([
            'venue_id' => $venue->id,
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        $this->booking = app(BookingService::class)
            ->create($this->customer, $court, now()->addDay()->toDateString(), 10, 12);
    }

    public function test_transaction_is_created_with_dp_amount_and_remaining_time(): void
    {
        $this->fakeSnap();
        $this->travel(90)->seconds();

        $this->pay()->assertRedirect(self::PAY_URL);

        $payment = $this->booking->payments()->sole();
        $this->assertSame('midtrans', $payment->method);
        $this->assertSame('pending', $payment->status);
        $this->assertSame(150000, $payment->amount);
        $this->assertSame(self::PAY_URL, $payment->snap_redirect_url);
        $this->assertStringStartsWith($this->booking->code.'-', $payment->order_id);

        Http::assertSent(function (HttpRequest $request) use ($payment): bool {
            $limit = ['unit' => 'minutes', 'duration' => 28];

            return $request->url() === self::SNAP_ENDPOINT
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('server-key-uji:'))
                && ! $request->hasHeader('X-Override-Notification')
                && $request['transaction_details'] === ['order_id' => $payment->order_id, 'gross_amount' => 150000]
                && $request['page_expiry'] === $limit
                && $request['expiry'] === ['start_time' => now('Asia/Jakarta')->format('Y-m-d H:i:s').' +0700', ...$limit]
                && $request['callbacks'] === ['finish' => route('customer.bookings.show', $this->booking)];
        });
    }

    public function test_notification_url_is_sent_only_for_public_https_host(): void
    {
        $this->fakeSnap();
        $path = route('customer.midtrans.store', $this->booking, false);

        foreach (['http://kapanmain.example', 'https://192.168.56.10', 'https://localhost'] as $host) {
            $this->actingAs($this->customer)->post($host.$path)->assertRedirect(self::PAY_URL);
            $this->booking->payments()->delete();
        }

        Http::assertNotSent(fn (HttpRequest $request): bool => $request->hasHeader('X-Override-Notification'));

        $this->actingAs($this->customer)->post('https://acak.trycloudflare.com'.$path)->assertRedirect(self::PAY_URL);

        Http::assertSent(fn (HttpRequest $request): bool => $request->hasHeader(
            'X-Override-Notification',
            'https://acak.trycloudflare.com/midtrans/notification',
        ));
    }

    public function test_pending_transaction_is_reused(): void
    {
        $this->fakeSnap();

        $this->pay()->assertRedirect(self::PAY_URL);
        $this->travel(10)->minutes();
        $this->pay()->assertRedirect(self::PAY_URL);

        Http::assertSentCount(1);
        $this->assertSame(1, $this->booking->payments()->count());
    }

    public function test_new_transaction_is_created_after_manual_proof_is_rejected(): void
    {
        $this->fakeSnap();
        Storage::fake('local');

        $this->pay();
        $this->travel(1)->minutes();
        $this->uploadManualProof();
        $manual = $this->booking->payments()->where('method', 'transfer')->sole();
        $this->actingAs($this->owner)->patch(route('owner.payments.reject', $manual));
        $this->travel(1)->minutes();

        $this->pay()->assertRedirect(self::PAY_URL);

        $this->assertSame(2, $this->booking->payments()->where('method', 'midtrans')->count());
    }

    public function test_payment_is_refused_when_less_than_one_minute_remains(): void
    {
        Http::fake();
        $this->travelTo($this->booking->expires_at->copy()->subSeconds(59));

        $this->pay()
            ->assertRedirect(route('customer.bookings.show', $this->booking))
            ->assertSessionHasErrors('booking');

        Http::assertNothingSent();
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_other_users_cannot_pay_or_check_the_booking(): void
    {
        Http::fake();
        $otherCustomer = User::factory()->create(['role' => 'customer']);

        foreach ([$otherCustomer, $this->owner] as $user) {
            $this->actingAs($user)->post(route('customer.midtrans.store', $this->booking))->assertForbidden();
            $this->actingAs($user)->post(route('customer.midtrans.sync', $this->booking))->assertForbidden();
        }

        Http::assertNothingSent();
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_owner_cannot_verify_or_reject_midtrans_payment(): void
    {
        $payment = $this->createPayment();
        $this->booking->update(['status' => 'menunggu_verifikasi']);

        $this->actingAs($this->owner)->patch(route('owner.payments.verify', $payment))->assertForbidden();
        $this->actingAs($this->owner)->patch(route('owner.payments.reject', $payment))->assertForbidden();

        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_notification_with_invalid_signature_is_rejected(): void
    {
        Http::fake();
        $payment = $this->createPayment();

        $this->notify($payment, ['signature_key' => str_repeat('a', 128)])->assertForbidden();
        $this->notify($payment, ['signature_key' => ['bukan', 'teks']])->assertForbidden();

        // Tanda tangan yang dihitung dengan server key juga tidak sah.
        $this->notify($payment, ['signature_key' => hash('sha512', $payment->order_id.'200150000.00server-key-uji')])
            ->assertForbidden();

        Http::assertNothingSent();
        $this->assertUnpaid($payment);
    }

    public function test_notification_is_rejected_when_signature_key_is_not_configured(): void
    {
        Http::fake();
        config(['services.midtrans.signature_key' => null]);
        $payment = $this->createPayment();

        $this->notify($payment, ['signature_key' => hash('sha512', $payment->order_id.'200150000.00')])
            ->assertForbidden();

        $this->assertUnpaid($payment);
    }

    public function test_notification_route_is_public_and_excluded_from_csrf(): void
    {
        $this->assertContains('midtrans/notification', app(PreventRequestForgery::class)->getExcludedPaths());
        $this->assertSame(['web'], app('router')->getRoutes()->getByName('midtrans.notification')->gatherMiddleware());
    }

    public function test_settlement_notification_confirms_the_booking(): void
    {
        $payment = $this->createPayment();
        $this->fakeStatus($payment, 'settlement', [
            'payment_type' => 'qris',
            'settlement_time' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ]);

        $this->notify($payment)->assertOk();

        $payment->refresh();
        $this->assertSame('verified', $payment->status);
        $this->assertSame('qris', $payment->payment_type);
        $this->assertSame(now()->timestamp, $payment->paid_at->timestamp);
        $this->assertNull($payment->verified_by);
        $this->assertSame('terkonfirmasi', $this->booking->fresh()->status);

        $this->actingAs($this->customer)
            ->get(route('customer.bookings.show', $this->booking))
            ->assertOk()
            ->assertSee('Midtrans (QRIS)')
            ->assertSee('Dibayar')
            ->assertDontSee('Bayar DP dengan Midtrans');
    }

    public function test_settlement_confirms_booking_that_is_waiting_for_manual_verification(): void
    {
        $payment = $this->createPayment();
        $this->booking->update(['status' => 'menunggu_verifikasi']);
        $this->fakeStatus($payment, 'settlement');

        $this->notify($payment)->assertOk();

        $this->assertSame('terkonfirmasi', $this->booking->fresh()->status);
    }

    public function test_capture_confirms_only_when_fraud_status_is_accept(): void
    {
        $payment = $this->createPayment();
        Http::fake([self::STATUS_ENDPOINT => Http::sequence()
            ->push($this->statusBody($payment, 'capture', ['fraud_status' => 'challenge']))
            ->push($this->statusBody($payment, 'capture', ['fraud_status' => 'accept']))]);

        $this->notify($payment)->assertOk();
        $this->assertUnpaid($payment);

        $this->notify($payment)->assertOk();
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertSame('terkonfirmasi', $this->booking->fresh()->status);
    }

    public function test_repeated_notifications_do_not_change_the_result(): void
    {
        $payment = $this->createPayment();
        $this->fakeStatus($payment, 'settlement');

        $this->notify($payment)->assertOk();
        $first = $payment->fresh()->getAttributes();

        $this->travel(5)->minutes();
        $this->booking->fresh()->update(['status' => 'selesai']);
        $this->notify($payment)->assertOk();
        $this->notify($payment)->assertOk();

        $this->assertSame($first, $payment->fresh()->getAttributes());
        $this->assertSame('selesai', $this->booking->fresh()->status);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_mismatched_amount_is_rejected(): void
    {
        $payment = $this->createPayment();
        $this->fakeStatus($payment, 'settlement', ['gross_amount' => '1000.00']);

        $this->notify($payment, ['gross_amount' => '1000.00'])->assertUnprocessable();
        Http::assertNothingSent();

        // Nominal di notifikasi benar, tetapi transaksi di Midtrans berbeda.
        $this->notify($payment)->assertOk();

        $this->assertUnpaid($payment);
    }

    public function test_notification_status_is_rechecked_before_data_changes(): void
    {
        $payment = $this->createPayment();
        $this->fakeStatus($payment, 'pending');

        $this->notify($payment, ['transaction_status' => 'settlement'])->assertOk();

        $this->assertUnpaid($payment);
    }

    public function test_notification_returns_503_when_status_cannot_be_rechecked(): void
    {
        $payment = $this->createPayment();
        Http::fake([self::STATUS_ENDPOINT => Http::failedConnection()]);

        $this->notify($payment)->assertServiceUnavailable();

        $this->assertUnpaid($payment);
    }

    public function test_failed_statuses_expire_the_payment_without_changing_the_booking(): void
    {
        foreach (['expire', 'cancel', 'deny', 'failure'] as $status) {
            $payment = $this->createPayment();
            Http::swap(new Factory);
            $this->fakeStatus($payment, $status);

            $this->notify($payment)->assertOk();

            $this->assertSame('expired', $payment->fresh()->status);
            $this->assertSame('menunggu_pembayaran', $this->booking->fresh()->status);
        }
    }

    public function test_late_payment_does_not_revive_a_closed_booking(): void
    {
        foreach (['kedaluwarsa', 'dibatalkan'] as $closedStatus) {
            $payment = $this->createPayment();
            app(BookingService::class)->release($this->booking, $closedStatus);
            Http::swap(new Factory);
            $this->fakeStatus($payment, 'settlement');

            $this->notify($payment)->assertOk();

            $this->assertSame('verified', $payment->fresh()->status);
            $this->assertSame($closedStatus, $this->booking->fresh()->status);
            $this->assertSame(0, $this->booking->slots()->whereNotNull('is_active')->count());

            $this->actingAs($this->customer)
                ->get(route('customer.bookings.show', $this->booking))
                ->assertSee('Perlu pengembalian dana');
            $this->actingAs($this->owner)
                ->get(route('owner.bookings.show', $this->booking))
                ->assertSee('Perlu pengembalian dana');
        }
    }

    public function test_double_payment_is_marked_for_refund(): void
    {
        $manual = $this->booking->payments()->make(['amount' => 150000, 'method' => 'transfer']);
        $manual->forceFill(['status' => 'verified'])->save();
        $this->booking->update(['status' => 'terkonfirmasi']);
        $this->assertSame(0, $this->booking->fresh()->refundDue());

        $payment = $this->createPayment();
        $this->fakeStatus($payment, 'settlement');
        $this->notify($payment)->assertOk();

        $this->assertSame(150000, $this->booking->fresh()->refundDue());
    }

    public function test_midtrans_failure_redirects_to_manual_payment_without_server_error(): void
    {
        Http::fake([self::SNAP_ENDPOINT => Http::sequence()
            ->pushFailedConnection()
            ->pushFailedConnection()
            ->push(['error_messages' => ['Access denied']], 401)
            ->push('<html>galat</html>', 500)]);

        for ($i = 0; $i < 3; $i++) {
            $this->pay()
                ->assertRedirect(route('customer.bookings.show', $this->booking))
                ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Pembayaran manual'));
        }

        // Koneksi gagal dicoba dua kali, sedangkan balasan 401 dan 500 tidak diulang.
        Http::assertSentCount(4);

        config(['services.midtrans.server_key' => null]);
        $this->pay()->assertRedirect(route('customer.bookings.show', $this->booking))->assertSessionHas('error');

        $this->assertDatabaseCount('payments', 0);
        $this->actingAs($this->customer)
            ->get(route('customer.bookings.show', $this->booking))
            ->assertOk()
            ->assertSee('Pembayaran manual');
    }

    public function test_payment_page_request_is_retried_once_after_connection_failure(): void
    {
        $lock = 'midtrans-booking-'.$this->booking->id;
        $attempts = 0;
        Http::fake([self::SNAP_ENDPOINT => function (HttpRequest $request, array $options) use ($lock, &$attempts) {
            $attempts++;
            $this->assertSame([8, 15], [$options['connect_timeout'], $options['timeout']]);

            // Kedua percobaan memakan waktu paling lama, dan kunci harus tetap berlaku sampai selesai.
            $this->travel(15)->seconds();
            $this->assertFalse(Cache::lock($lock, 1)->get());

            return $attempts === 1
                ? throw new ConnectionException('Could not resolve host')
                : Http::response(['redirect_url' => self::PAY_URL], 201);
        }]);

        $this->pay()->assertRedirect(self::PAY_URL);

        $this->assertSame(2, $attempts);
        Sleep::assertSequence([Sleep::for(300)->milliseconds()]);
        $this->assertSame('pending', $this->booking->payments()->sole()->status);
        $this->assertTrue(Cache::lock($lock, 1)->get());
    }

    public function test_status_request_is_retried_once_after_connection_failure(): void
    {
        $payment = $this->createPayment();
        $attempts = 0;
        Http::fake([self::STATUS_ENDPOINT => function (HttpRequest $request, array $options) use ($payment, &$attempts) {
            $attempts++;
            $this->assertSame([8, 12], [$options['connect_timeout'], $options['timeout']]);

            return $attempts === 1
                ? throw new ConnectionException('Could not resolve host')
                : Http::response($this->statusBody($payment, 'settlement'));
        }]);

        $this->notify($payment)->assertOk();

        $this->assertSame(2, $attempts);
        $this->assertSame('verified', $payment->fresh()->status);
    }

    public function test_not_found_status_is_not_retried(): void
    {
        $payment = $this->createPayment();
        Http::fake([self::STATUS_ENDPOINT => Http::response(['status_code' => '404'], 404)]);

        $this->notify($payment)->assertOk();

        Http::assertSentCount(1);
        Sleep::assertNeverSlept();
        $this->assertUnpaid($payment);
    }

    public function test_opening_booking_detail_syncs_pending_transaction(): void
    {
        $payment = $this->createPayment();
        $this->fakeStatus($payment, 'settlement');

        $this->actingAs($this->customer)
            ->get(route('customer.bookings.show', $this->booking))
            ->assertOk()
            ->assertSee('Terkonfirmasi');

        $this->assertSame('verified', $payment->fresh()->status);
    }

    public function test_check_status_button_reports_unpaid_paid_and_unreachable(): void
    {
        $payment = $this->createPayment();
        Http::fake([self::STATUS_ENDPOINT => Http::sequence()
            ->push(['status_code' => '404', 'status_message' => "Transaction doesn't exist."], 404)
            ->pushFailedConnection()
            ->pushFailedConnection()
            ->push($this->statusBody($payment, 'settlement'))]);

        $check = fn (): TestResponse => $this->actingAs($this->customer)
            ->post(route('customer.midtrans.sync', $this->booking))
            ->assertRedirect(route('customer.bookings.show', $this->booking));

        $check()
            ->assertSessionHas('warning', 'Pembayaran Midtrans belum diterima.')
            ->assertSessionMissing('status');
        $this->assertUnpaid($payment);

        $check()->assertSessionHas('error');
        $this->assertUnpaid($payment);

        $check()->assertSessionHas('status', 'Pembayaran Midtrans sudah diterima.');
        $this->assertSame('terkonfirmasi', $this->booking->fresh()->status);
    }

    public function test_unpaid_status_is_shown_as_a_warning(): void
    {
        $this->createPayment();
        Http::fake([self::STATUS_ENDPOINT => Http::response(['status_code' => '404'], 404)]);

        $html = $this->actingAs($this->customer)
            ->followingRedirects()
            ->post(route('customer.midtrans.sync', $this->booking))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<div class="[^"]*\bborder-warn bg-warn-light\b[^"]*\btext-warn-text"[^>]*>\s*Pembayaran Midtrans belum diterima\.\s*<\/div>/',
            $html,
        );
        $this->assertSame(1, substr_count($html, 'Pembayaran Midtrans belum diterima.'));
    }

    public function test_status_is_checked_once_when_the_button_is_used(): void
    {
        $this->createPayment();
        $detailUrl = route('customer.bookings.show', $this->booking);
        Http::fake([self::STATUS_ENDPOINT => Http::response(['status_code' => '404'], 404)]);
        $this->actingAs($this->customer);

        $this->followingRedirects()
            ->post(route('customer.midtrans.sync', $this->booking))
            ->assertOk()
            ->assertSee('Pembayaran Midtrans belum diterima.');
        Http::assertSentCount(1);

        // Kunjungan berikutnya, termasuk memuat ulang halaman, memeriksa status seperti biasa.
        $this->get($detailUrl)->assertOk();
        Http::assertSentCount(2);
        $this->get($detailUrl)->assertOk();
        Http::assertSentCount(3);
    }

    public function test_status_is_checked_once_when_midtrans_is_unreachable(): void
    {
        $this->createPayment();
        Http::fake([self::STATUS_ENDPOINT => Http::failedConnection()]);

        $this->actingAs($this->customer)
            ->followingRedirects()
            ->post(route('customer.midtrans.sync', $this->booking))
            ->assertOk()
            ->assertSee('Midtrans tidak merespons');

        // Dua percobaan dari satu pemeriksaan.
        Http::assertSentCount(2);
    }

    public function test_checking_one_booking_does_not_skip_the_check_of_another(): void
    {
        $this->createPayment();
        $other = app(BookingService::class)
            ->create($this->customer, $this->booking->court, now()->addDay()->toDateString(), 14, 15);
        Http::fake([self::STATUS_ENDPOINT => Http::response(['status_code' => '404'], 404)]);
        $this->actingAs($this->customer);

        $this->post(route('customer.midtrans.sync', $other));
        Http::assertNothingSent();

        $this->get(route('customer.bookings.show', $this->booking))->assertOk();
        Http::assertSentCount(1);
    }

    public function test_scheduler_confirms_paid_booking_instead_of_releasing_it(): void
    {
        $payment = $this->createPayment();
        $this->fakeStatus($payment, 'settlement');
        $this->travelTo($this->booking->expires_at->copy()->addMinute());

        $this->runScheduler();

        $this->assertSame('terkonfirmasi', $this->booking->fresh()->status);
        $this->assertSame(2, $this->booking->slots()->where('is_active', true)->count());
    }

    public function test_scheduler_releases_booking_when_customer_never_chose_a_payment_method(): void
    {
        $payment = $this->createPayment();
        // Midtrans dapat membalas HTTP 200 dengan kode 404 di dalam isi balasan.
        Http::fake([self::STATUS_ENDPOINT => Http::response(['status_code' => '404'])]);
        $this->travelTo($this->booking->expires_at->copy()->addMinute());

        $this->runScheduler();

        $this->assertSame('kedaluwarsa', $this->booking->fresh()->status);
        $this->assertSame('expired', $payment->fresh()->status);
        $this->assertSame(0, $this->booking->slots()->whereNotNull('is_active')->count());
    }

    public function test_release_is_postponed_for_at_most_five_minutes_when_midtrans_is_unreachable(): void
    {
        $payment = $this->createPayment();
        Http::fake([self::STATUS_ENDPOINT => Http::failedConnection()]);
        $deadline = $this->booking->expires_at->copy();

        $this->travelTo($deadline->copy()->addMinutes(4));
        $this->runScheduler();
        $this->assertSame('menunggu_pembayaran', $this->booking->fresh()->status);

        $this->actingAs($this->customer)
            ->get(route('customer.bookings.show', $this->booking))
            ->assertOk()
            ->assertSee('masih dipastikan ke Midtrans')
            ->assertSee('Cek status pembayaran')
            ->assertDontSee('Bayar DP dengan Midtrans');

        $this->travelTo($deadline->copy()->addMinutes(5)->addSecond());
        $this->runScheduler();
        $this->assertSame('kedaluwarsa', $this->booking->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_detail_page_shows_midtrans_first_then_manual_payment(): void
    {
        $this->actingAs($this->customer)
            ->get(route('customer.bookings.show', $this->booking))
            ->assertOk()
            ->assertSeeInOrder(['Bayar DP dengan Midtrans', 'Mode uji coba, tidak memakai uang asli', 'Pembayaran manual'])
            ->assertDontSee('nomor rekening')
            ->assertDontSee('Cek status pembayaran')
            ->assertDontSee('server-key-uji')
            ->assertDontSee(self::SIGNATURE_KEY);

        config(['services.midtrans.is_production' => true]);

        $this->get(route('customer.bookings.show', $this->booking))->assertDontSee('Mode uji coba');
    }

    private function pay(): TestResponse
    {
        return $this->actingAs($this->customer)->post(route('customer.midtrans.store', $this->booking));
    }

    private function runScheduler(): void
    {
        Artisan::call('schedule:run');
    }

    private function uploadManualProof(): void
    {
        $this->actingAs($this->customer)->post(route('customer.payments.store', $this->booking), [
            'method' => 'transfer',
            'proof' => UploadedFile::fake()->image('bukti.jpg')->size(300),
        ])->assertSessionHasNoErrors();
    }

    private function createPayment(): Payment
    {
        $payment = $this->booking->payments()->make(['amount' => 150000, 'method' => 'midtrans']);
        $payment->forceFill([
            'status' => 'pending',
            'order_id' => $this->booking->code.'-'.fake()->unique()->numerify('########'),
            'snap_redirect_url' => self::PAY_URL,
        ])->save();

        return $payment;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function notify(Payment $payment, array $overrides = []): TestResponse
    {
        $payload = [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'transaction_status' => 'settlement',
            ...$overrides,
        ];
        $payload['signature_key'] ??= hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].self::SIGNATURE_KEY,
        );

        return $this->postJson(route('midtrans.notification'), $payload);
    }

    private function fakeSnap(): void
    {
        Http::fake([self::SNAP_ENDPOINT => Http::response(['token' => 'token-uji', 'redirect_url' => self::PAY_URL], 201)]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function fakeStatus(Payment $payment, string $status, array $overrides = []): void
    {
        Http::fake([self::STATUS_ENDPOINT => Http::response($this->statusBody($payment, $status, $overrides))]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function statusBody(Payment $payment, string $status, array $overrides = []): array
    {
        return [
            'status_code' => '200',
            'order_id' => $payment->order_id,
            'gross_amount' => '150000.00',
            'transaction_status' => $status,
            'payment_type' => 'bank_transfer',
            ...$overrides,
        ];
    }

    private function assertUnpaid(Payment $payment): void
    {
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('menunggu_pembayaran', $this->booking->fresh()->status);
    }
}
