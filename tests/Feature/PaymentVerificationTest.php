<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->startOfDay()->setHour(9));
    }

    private function createBookingFixture(): array
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $customer = User::factory()->create(['role' => 'customer']);

        $venue = Venue::factory()->create([
            'owner_id' => $owner->id,
            'name' => 'Borneo Sport Center',
            'slug' => 'borneo-sport-center',
            'open_hour' => 8,
            'close_hour' => 23,
            'status' => 'active',
            'phone' => '081234567890',
        ]);

        $court = Court::factory()->create([
            'venue_id' => $venue->id,
            'name' => 'Lapangan Futsal A',
            'sport_type' => 'futsal',
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        $date = now()->addDay()->toDateString();
        $booking = app(BookingService::class)->create($customer, $court, $date, 10, 12);

        return [$owner, $customer, $venue, $court, $booking];
    }

    public function test_customer_can_upload_valid_dp_proof_and_booking_becomes_menunggu_verifikasi(): void
    {
        Storage::fake('local');

        [, $customer, , , $booking] = $this->createBookingFixture();

        $file = UploadedFile::fake()->image('bukti-dp.jpg', 600, 600)->size(500);

        $response = $this->actingAs($customer)
            ->post(route('customer.payments.store', $booking), [
                'method' => 'transfer',
                'proof' => $file,
            ]);

        $response->assertRedirect(route('customer.bookings.show', $booking));

        $booking->refresh();
        $this->assertSame('menunggu_verifikasi', $booking->status);

        $payment = Payment::where('booking_id', $booking->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame($booking->dp_amount, $payment->amount);
        $this->assertSame('transfer', $payment->method);
        $this->assertSame('pending', $payment->status);
        $this->assertStringStartsWith('payments/', $payment->proof_path);

        Storage::disk('local')->assertExists($payment->proof_path);
    }

    public function test_uploading_exe_or_image_larger_than_2mb_is_rejected(): void
    {
        Storage::fake('local');

        [, $customer, , , $booking] = $this->createBookingFixture();

        $exeFile = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');

        $this->actingAs($customer)
            ->from(route('customer.bookings.show', $booking))
            ->post(route('customer.payments.store', $booking), [
                'method' => 'transfer',
                'proof' => $exeFile,
            ])
            ->assertRedirect(route('customer.bookings.show', $booking))
            ->assertSessionHasErrors('proof');

        $largeImage = UploadedFile::fake()->image('besar.png')->size(2500);

        $this->actingAs($customer)
            ->from(route('customer.bookings.show', $booking))
            ->post(route('customer.payments.store', $booking), [
                'method' => 'ewallet',
                'proof' => $largeImage,
            ])
            ->assertRedirect(route('customer.bookings.show', $booking))
            ->assertSessionHasErrors('proof');

        $this->assertDatabaseCount('payments', 0);
        $this->assertSame('menunggu_pembayaran', $booking->fresh()->status);
    }

    public function test_uploading_proof_after_expires_at_is_rejected(): void
    {
        Storage::fake('local');

        [, $customer, , , $booking] = $this->createBookingFixture();

        $this->travelTo($booking->expires_at->addMinute());

        $file = UploadedFile::fake()->image('bukti-terlambat.jpg')->size(400);

        $this->actingAs($customer)
            ->from(route('customer.bookings.show', $booking))
            ->post(route('customer.payments.store', $booking), [
                'method' => 'transfer',
                'proof' => $file,
            ])
            ->assertRedirect(route('customer.bookings.show', $booking))
            ->assertSessionHasErrors('proof');

        $this->assertDatabaseCount('payments', 0);
        $this->assertSame('menunggu_pembayaran', $booking->fresh()->status);
    }

    public function test_other_venue_owner_and_other_customer_cannot_view_proof_or_verify(): void
    {
        Storage::fake('local');

        [$owner, $customer, , , $booking] = $this->createBookingFixture();
        $otherOwner = User::factory()->create(['role' => 'owner']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);

        $file = UploadedFile::fake()->create('bukti.pdf', 300, 'application/pdf');

        $this->actingAs($customer)
            ->post(route('customer.payments.store', $booking), [
                'method' => 'transfer',
                'proof' => $file,
            ]);

        $payment = Payment::where('booking_id', $booking->id)->firstOrFail();

        // Pelanggan pemilik booking dan pemilik venue terkait bisa mengakses bukti
        $this->actingAs($customer)
            ->get(route('customer.payments.proof', $payment))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('owner.payments.proof', $payment))
            ->assertOk();

        // Pelanggan lain dan pemilik venue lain ditolak (403)
        $this->actingAs($otherCustomer)
            ->get(route('customer.payments.proof', $payment))
            ->assertForbidden();

        $this->actingAs($otherOwner)
            ->get(route('owner.payments.proof', $payment))
            ->assertForbidden();

        $this->actingAs($otherOwner)
            ->patch(route('owner.payments.verify', $payment))
            ->assertForbidden();

        $this->actingAs($otherOwner)
            ->patch(route('owner.payments.reject', $payment))
            ->assertForbidden();
    }

    public function test_verification_rejection_and_completion_flows_update_statuses_correctly(): void
    {
        Storage::fake('local');

        [$owner, $customer, , , $booking] = $this->createBookingFixture();

        // 1. Pelanggan mengunggah bukti pertama
        $firstProof = UploadedFile::fake()->image('bukti-1.jpg')->size(300);
        $this->actingAs($customer)
            ->post(route('customer.payments.store', $booking), [
                'method' => 'transfer',
                'proof' => $firstProof,
            ]);

        $firstPayment = Payment::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('menunggu_verifikasi', $booking->fresh()->status);

        // 2. Pemilik menolak bukti pertama -> payment rejected, booking kembali menunggu_pembayaran, expires_at diperpanjang
        $rejectTime = now()->addMinutes(10);
        $this->travelTo($rejectTime);

        $windowMinutes = (int) config('kapanmain.payment_window_minutes', 30);

        $this->actingAs($owner)
            ->patch(route('owner.payments.reject', $firstPayment))
            ->assertRedirect(route('owner.bookings.show', $booking));

        $firstPayment->refresh();
        $booking->refresh();

        $this->assertSame('rejected', $firstPayment->status);
        $this->assertSame('menunggu_pembayaran', $booking->status);
        $this->assertSame(
            $rejectTime->copy()->addMinutes($windowMinutes)->timestamp,
            $booking->expires_at->timestamp
        );

        // Riwayat bukti yang ditolak tetap tampil di halaman detail pelanggan dan pemilik
        $this->actingAs($customer)
            ->get(route('customer.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Ditolak');

        $this->actingAs($owner)
            ->get(route('owner.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Ditolak');

        // 3. Pelanggan mengunggah bukti kedua
        $secondProof = UploadedFile::fake()->image('bukti-2.png')->size(350);
        $this->actingAs($customer)
            ->post(route('customer.payments.store', $booking), [
                'method' => 'ewallet',
                'proof' => $secondProof,
            ]);

        $secondPayment = Payment::where('booking_id', $booking->id)->latest('id')->firstOrFail();
        $this->assertSame('menunggu_verifikasi', $booking->fresh()->status);

        // Dasbor pemilik menampilkan jumlah menunggu verifikasi DP dan tombol Verifikasi
        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee($booking->code)
            ->assertSee('Verifikasi');

        // 4. Pemilik memverifikasi bukti kedua -> payment verified, booking terkonfirmasi
        $verifyTime = $rejectTime->copy()->addMinutes(5);
        $this->travelTo($verifyTime);

        $this->actingAs($owner)
            ->patch(route('owner.payments.verify', $secondPayment))
            ->assertRedirect(route('owner.bookings.show', $booking));

        $secondPayment->refresh();
        $booking->refresh();

        $this->assertSame('verified', $secondPayment->status);
        $this->assertSame($owner->id, $secondPayment->verified_by);
        $this->assertSame($verifyTime->timestamp, $secondPayment->verified_at->timestamp);
        $this->assertSame('terkonfirmasi', $booking->status);

        // 5. Sebelum jadwal bermain selesai, pemilik belum bisa menandai selesai
        $beforeEnd = $booking->booking_date->copy()->startOfDay()->setHour($booking->end_hour - 1);
        $this->travelTo($beforeEnd);

        $this->actingAs($owner)
            ->from(route('owner.bookings.show', $booking))
            ->patch(route('owner.bookings.complete', $booking))
            ->assertRedirect(route('owner.bookings.show', $booking))
            ->assertSessionHasErrors('booking');

        $this->assertSame('terkonfirmasi', $booking->fresh()->status);

        // 6. Setelah jadwal bermain selesai, pemilik bisa menandai booking selesai
        $afterEnd = $booking->booking_date->copy()->startOfDay()->setHour($booking->end_hour)->addMinute();
        $this->travelTo($afterEnd);

        $this->actingAs($owner)
            ->patch(route('owner.bookings.complete', $booking))
            ->assertRedirect(route('owner.bookings.show', $booking));

        $this->assertSame('selesai', $booking->fresh()->status);
    }

    public function test_opening_expired_booking_detail_immediately_updates_status_to_kedaluwarsa_and_releases_slots(): void
    {
        [$owner, $customer, , $court, $booking] = $this->createBookingFixture();

        $date = $booking->booking_date->toDateString();
        $secondBooking = app(BookingService::class)->create($customer, $court, $date, 14, 16);

        // Lewati batas waktu pembayaran (expires_at)
        $this->travelTo($booking->expires_at->addMinute());

        // 1. Pelanggan membuka halaman detail booking yang sudah lewat expires_at
        $this->actingAs($customer)
            ->get(route('customer.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Kedaluwarsa');

        $booking->refresh();
        $this->assertSame('kedaluwarsa', $booking->status);
        foreach ($booking->slots as $slot) {
            $this->assertNull($slot->is_active);
        }

        // 2. Pemilik membuka halaman detail booking yang sudah lewat expires_at
        $this->actingAs($owner)
            ->get(route('owner.bookings.show', $secondBooking))
            ->assertOk()
            ->assertSee('Kedaluwarsa');

        $secondBooking->refresh();
        $this->assertSame('kedaluwarsa', $secondBooking->status);
        foreach ($secondBooking->slots as $slot) {
            $this->assertNull($slot->is_active);
        }
    }
}

