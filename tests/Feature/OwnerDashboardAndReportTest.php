<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OwnerDashboardAndReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::create(2026, 10, 15, 9, 0, 0, 'Asia/Makassar'));
    }

    public function test_owner_dashboard_displays_accurate_metrics_and_excludes_other_owners_data(): void
    {
        $ownerA = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $ownerB = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $customer = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $venueA = Venue::factory()->create([
            'owner_id' => $ownerA->id,
            'name' => 'Borneo Sport Center',
            'status' => 'active',
        ]);
        $courtA1 = Court::factory()->create([
            'venue_id' => $venueA->id,
            'name' => 'Lapangan Futsal A',
            'sport_type' => 'futsal',
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);
        $courtA2 = Court::factory()->create([
            'venue_id' => $venueA->id,
            'name' => 'Lapangan Badminton 1',
            'sport_type' => 'badminton',
            'price_per_hour' => 100000,
            'is_active' => true,
        ]);
        Court::factory()->inactive()->create([
            'venue_id' => $venueA->id,
            'name' => 'Lapangan Nonaktif',
        ]);

        $venueB = Venue::factory()->create([
            'owner_id' => $ownerB->id,
            'name' => 'Arena Pemilik Lain',
            'status' => 'active',
        ]);
        $courtB = Court::factory()->create([
            'venue_id' => $venueB->id,
            'name' => 'Lapangan Futsal B',
            'price_per_hour' => 200000,
            'is_active' => true,
        ]);

        $today = now()->toDateString();
        $yesterdaySameMonth = now()->subDay()->toDateString();
        $lastMonth = now()->subMonth()->toDateString();

        // Booking 1: Hari ini, terkonfirmasi (masuk booking hari ini + nilai booking bulan ini Rp 300.000)
        $bookingConfirmedToday = Booking::create([
            'code' => 'KM-DASHA001',
            'court_id' => $courtA1->id,
            'customer_id' => $customer->id,
            'booking_date' => $today,
            'start_hour' => 10,
            'end_hour' => 12,
            'total_price' => 300000,
            'dp_amount' => 150000,
            'status' => 'terkonfirmasi',
            'expires_at' => now()->addMinutes(30),
        ]);

        // Booking 2: Hari ini, menunggu_verifikasi (masuk booking hari ini + menunggu verifikasi DP, tidak masuk nilai booking)
        $bookingPendingVerify = Booking::create([
            'code' => 'KM-DASHA002',
            'court_id' => $courtA2->id,
            'customer_id' => $customer->id,
            'booking_date' => $today,
            'start_hour' => 14,
            'end_hour' => 15,
            'total_price' => 100000,
            'dp_amount' => 50000,
            'status' => 'menunggu_verifikasi',
            'expires_at' => now()->addMinutes(30),
        ]);

        // Booking 3: Kemarin di bulan yang sama, selesai (masuk nilai booking bulan ini Rp 200.000)
        $bookingDone = Booking::create([
            'code' => 'KM-DASHA003',
            'court_id' => $courtA2->id,
            'customer_id' => $customer->id,
            'booking_date' => $yesterdaySameMonth,
            'start_hour' => 16,
            'end_hour' => 18,
            'total_price' => 200000,
            'dp_amount' => 100000,
            'status' => 'selesai',
            'expires_at' => now()->subDay(),
        ]);

        // Booking 4: Bulan ini tapi dibatalkan (tidak masuk nilai booking, tetapi DP Midtrans-nya sudah diterima)
        $bookingCancelled = Booking::create([
            'code' => 'KM-DASHA004',
            'court_id' => $courtA1->id,
            'customer_id' => $customer->id,
            'booking_date' => $yesterdaySameMonth,
            'start_hour' => 19,
            'end_hour' => 21,
            'total_price' => 300000,
            'dp_amount' => 150000,
            'status' => 'dibatalkan',
            'expires_at' => now()->subDay(),
        ]);

        // Booking 5: Bulan lalu, selesai (tidak masuk angka bulan ini)
        $bookingLastMonth = Booking::create([
            'code' => 'KM-DASHA005',
            'court_id' => $courtA1->id,
            'customer_id' => $customer->id,
            'booking_date' => $lastMonth,
            'start_hour' => 10,
            'end_hour' => 12,
            'total_price' => 300000,
            'dp_amount' => 150000,
            'status' => 'selesai',
            'expires_at' => now()->subMonth(),
        ]);

        // Booking milik Pemilik B (tidak boleh ikut terhitung di dasbor Pemilik A)
        $bookingOtherOwner = Booking::create([
            'code' => 'KM-DASHB999',
            'court_id' => $courtB->id,
            'customer_id' => $customer->id,
            'booking_date' => $today,
            'start_hour' => 10,
            'end_hour' => 12,
            'total_price' => 400000,
            'dp_amount' => 200000,
            'status' => 'terkonfirmasi',
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->pay($bookingConfirmedToday);
        $this->pay($bookingPendingVerify, 'pending');
        $this->pay($bookingDone, 'rejected');
        $this->pay($bookingDone);
        $this->pay($bookingCancelled);
        $this->pay($bookingLastMonth);
        $this->pay($bookingOtherOwner);

        $response = $this->actingAs($ownerA)->get(route('owner.dashboard'));

        $response->assertOk()
            ->assertViewHas('todayBookingsCount', 2)
            ->assertViewHas('pendingVerificationCount', 1)
            ->assertViewHas('monthlyBookingValue', 500000)
            ->assertViewHas('monthlyDpReceived', 400000)
            ->assertViewHas('activeCourtsCount', 2)
            ->assertSeeInOrder(['DP diterima bulan ini', 'Rp 400.000', 'Nilai booking bulan ini', 'Rp 500.000'])
            ->assertSee($bookingConfirmedToday->code)
            ->assertSee($bookingPendingVerify->code)
            ->assertSee('Detail')
            ->assertSee('Verifikasi')
            ->assertDontSee('KM-DASHB999');
    }

    public function test_owner_reports_filters_by_date_range_and_computes_breakdown_only_for_own_venues(): void
    {
        $ownerA = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $ownerB = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $venueA = Venue::factory()->create([
            'owner_id' => $ownerA->id,
            'name' => 'Borneo Sport Center',
            'status' => 'active',
        ]);
        $courtA1 = Court::factory()->create([
            'venue_id' => $venueA->id,
            'name' => 'Lapangan Futsal A',
            'sport_type' => 'futsal',
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);
        $courtA2 = Court::factory()->create([
            'venue_id' => $venueA->id,
            'name' => 'Lapangan Badminton 1',
            'sport_type' => 'badminton',
            'price_per_hour' => 60000,
            'is_active' => true,
        ]);

        $venueB = Venue::factory()->create([
            'owner_id' => $ownerB->id,
            'name' => 'Banua Arena Sport',
            'status' => 'active',
        ]);
        $courtB = Court::factory()->create([
            'venue_id' => $venueB->id,
            'name' => 'Lapangan Milik B',
            'price_per_hour' => 250000,
            'is_active' => true,
        ]);

        // Tanggal 5 Okt 2026: Terkonfirmasi, 2 jam, Rp 300.000 di courtA1
        $this->pay(Booking::create([
            'code' => 'KM-REPA0001',
            'court_id' => $courtA1->id,
            'customer_id' => $customer->id,
            'booking_date' => '2026-10-05',
            'start_hour' => 10,
            'end_hour' => 12,
            'total_price' => 300000,
            'dp_amount' => 150000,
            'status' => 'terkonfirmasi',
            'expires_at' => now()->addMinutes(30),
        ]));

        // Tanggal 12 Okt 2026: Selesai, 1 jam, Rp 150.000 di courtA1
        $this->pay(Booking::create([
            'code' => 'KM-REPA0002',
            'court_id' => $courtA1->id,
            'customer_id' => $customer->id,
            'booking_date' => '2026-10-12',
            'start_hour' => 14,
            'end_hour' => 15,
            'total_price' => 150000,
            'dp_amount' => 75000,
            'status' => 'selesai',
            'expires_at' => now()->addMinutes(30),
        ]));

        // Tanggal 14 Okt 2026: Menunggu verifikasi, 2 jam, Rp 120.000 di courtA2
        $this->pay(Booking::create([
            'code' => 'KM-REPA0003',
            'court_id' => $courtA2->id,
            'customer_id' => $customer->id,
            'booking_date' => '2026-10-14',
            'start_hour' => 16,
            'end_hour' => 18,
            'total_price' => 120000,
            'dp_amount' => 60000,
            'status' => 'menunggu_verifikasi',
            'expires_at' => now()->addMinutes(30),
        ]), 'pending');

        // Tanggal 25 Okt 2026: Selesai, 2 jam, Rp 120.000 di courtA2
        Booking::create([
            'code' => 'KM-REPA0004',
            'court_id' => $courtA2->id,
            'customer_id' => $customer->id,
            'booking_date' => '2026-10-25',
            'start_hour' => 18,
            'end_hour' => 20,
            'total_price' => 120000,
            'dp_amount' => 60000,
            'status' => 'selesai',
            'expires_at' => now()->addMinutes(30),
        ]);

        // Booking milik Pemilik B pada tanggal 10 Okt 2026
        $this->pay(Booking::create([
            'code' => 'KM-REPB9999',
            'court_id' => $courtB->id,
            'customer_id' => $customer->id,
            'booking_date' => '2026-10-10',
            'start_hour' => 10,
            'end_hour' => 12,
            'total_price' => 500000,
            'dp_amount' => 250000,
            'status' => 'terkonfirmasi',
            'expires_at' => now()->addMinutes(30),
        ]));

        $this->actingAs($ownerA);

        // 1. Default bulan berjalan (2026-10-01 s.d. 2026-10-31)
        $defaultResponse = $this->get(route('owner.reports.index'));
        $defaultResponse->assertOk()
            ->assertViewHas('startDate', '2026-10-01')
            ->assertViewHas('endDate', '2026-10-31')
            ->assertViewHas('totalBookingValue', 570000)
            ->assertViewHas('totalDpReceived', 225000)
            ->assertViewHas('statusCounts', [
                'menunggu_pembayaran' => 0,
                'menunggu_verifikasi' => 1,
                'terkonfirmasi' => 1,
                'selesai' => 2,
                'dibatalkan' => 0,
                'kedaluwarsa' => 0,
            ])
            ->assertSeeInOrder(['DP diterima', 'Rp 225.000', 'Nilai booking', 'Rp 570.000'])
            ->assertSee('Lapangan Futsal A')
            ->assertSee('Rp 450.000')
            ->assertSee('Lapangan Badminton 1')
            ->assertSee('Rp 120.000')
            ->assertSee('Unduh CSV')
            ->assertDontSee('Lapangan Milik B');

        // 2. Filter rentang tanggal 2026-10-10 s.d. 2026-10-20 (hanya KM-REPA0002 & KM-REPA0003)
        $filteredResponse = $this->get(route('owner.reports.index', [
            'start_date' => '2026-10-10',
            'end_date' => '2026-10-20',
        ]));

        $filteredResponse->assertOk()
            ->assertViewHas('startDate', '2026-10-10')
            ->assertViewHas('endDate', '2026-10-20')
            ->assertViewHas('totalBookingValue', 150000)
            ->assertViewHas('totalDpReceived', 75000)
            ->assertViewHas('statusCounts', [
                'menunggu_pembayaran' => 0,
                'menunggu_verifikasi' => 1,
                'terkonfirmasi' => 0,
                'selesai' => 1,
                'dibatalkan' => 0,
                'kedaluwarsa' => 0,
            ])
            ->assertSee('Rp 150.000');

        $breakdown = collect($filteredResponse->viewData('courtBreakdown'))->keyBy('court_name');
        $this->assertSame(1, $breakdown['Lapangan Futsal A']['bookings_count']);
        $this->assertSame(1, $breakdown['Lapangan Futsal A']['hours_used']);
        $this->assertSame(150000, $breakdown['Lapangan Futsal A']['booking_value']);
        $this->assertSame(75000, $breakdown['Lapangan Futsal A']['dp_received']);

        $this->assertSame(1, $breakdown['Lapangan Badminton 1']['bookings_count']);
        $this->assertSame(0, $breakdown['Lapangan Badminton 1']['hours_used']);
        $this->assertSame(0, $breakdown['Lapangan Badminton 1']['booking_value']);
        $this->assertSame(0, $breakdown['Lapangan Badminton 1']['dp_received']);
    }

    public function test_owner_reports_rejects_end_date_before_start_date(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);

        $this->actingAs($owner)
            ->from(route('owner.reports.index'))
            ->get(route('owner.reports.index', [
                'start_date' => '2026-10-20',
                'end_date' => '2026-10-10',
            ]))
            ->assertRedirect(route('owner.reports.index'))
            ->assertSessionHasErrors('end_date');

        $this->actingAs($owner)
            ->from(route('owner.reports.index'))
            ->get(route('owner.reports.export', [
                'start_date' => '2026-10-20',
                'end_date' => '2026-10-10',
            ]))
            ->assertRedirect(route('owner.reports.index'))
            ->assertSessionHasErrors('end_date');
    }

    public function test_owner_reports_csv_export_contains_utf8_bom_headers_and_only_filtered_owner_rows(): void
    {
        $ownerA = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $ownerB = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $customer = User::factory()->create([
            'name' => 'Rizky Pratama',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $venueA = Venue::factory()->create([
            'owner_id' => $ownerA->id,
            'name' => 'Borneo Sport Center',
            'status' => 'active',
        ]);
        $courtA = Court::factory()->create([
            'venue_id' => $venueA->id,
            'name' => 'Lapangan Futsal A',
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        $venueB = Venue::factory()->create([
            'owner_id' => $ownerB->id,
            'name' => 'Banua Arena Sport',
            'status' => 'active',
        ]);
        $courtB = Court::factory()->create([
            'venue_id' => $venueB->id,
            'name' => 'Lapangan Sintetis B',
            'price_per_hour' => 200000,
            'is_active' => true,
        ]);

        // Di dalam rentang filter (10-20 Okt 2026)
        $this->pay(Booking::create([
            'code' => 'KM-CSVA0001',
            'court_id' => $courtA->id,
            'customer_id' => $customer->id,
            'booking_date' => '2026-10-12',
            'start_hour' => 9,
            'end_hour' => 11,
            'total_price' => 300000,
            'dp_amount' => 150000,
            'status' => 'terkonfirmasi',
            'expires_at' => now()->addMinutes(30),
        ]));

        Booking::create([
            'code' => 'KM-CSVA0003',
            'court_id' => $courtA->id,
            'customer_id' => $customer->id,
            'booking_date' => '2026-10-13',
            'start_hour' => 13,
            'end_hour' => 14,
            'total_price' => 150000,
            'dp_amount' => 75000,
            'status' => 'menunggu_pembayaran',
            'expires_at' => now()->addMinutes(30),
        ]);

        // Di luar rentang filter (25 Okt 2026)
        Booking::create([
            'code' => 'KM-CSVA0002',
            'court_id' => $courtA->id,
            'customer_id' => $customer->id,
            'booking_date' => '2026-10-25',
            'start_hour' => 15,
            'end_hour' => 16,
            'total_price' => 150000,
            'dp_amount' => 75000,
            'status' => 'selesai',
            'expires_at' => now()->addMinutes(30),
        ]);

        // Milik Pemilik B di dalam rentang filter (12 Okt 2026)
        Booking::create([
            'code' => 'KM-CSVB9999',
            'court_id' => $courtB->id,
            'customer_id' => $customer->id,
            'booking_date' => '2026-10-12',
            'start_hour' => 9,
            'end_hour' => 11,
            'total_price' => 400000,
            'dp_amount' => 200000,
            'status' => 'terkonfirmasi',
            'expires_at' => now()->addMinutes(30),
        ]);

        $response = $this->actingAs($ownerA)->get(route('owner.reports.export', [
            'start_date' => '2026-10-10',
            'end_date' => '2026-10-20',
        ]));

        $response->assertOk()
            ->assertDownload('laporan-kapanmain-2026-10-10_2026-10-20.csv');

        $content = $response->streamedContent();

        // Pastikan diawali UTF-8 BOM
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $csvWithoutBom = substr($content, 3);
        $lines = array_values(array_filter(explode("\n", trim($csvWithoutBom))));
        $rows = array_map(fn (string $line) => str_getcsv($line, ',', '"', ''), $lines);

        $this->assertCount(3, $rows);
        $this->assertSame(
            ['Kode', 'Tanggal', 'Jam', 'Venue', 'Lapangan', 'Pelanggan', 'Status', 'Total', 'DP', 'Nilai booking', 'DP diterima'],
            $rows[0]
        );
        $this->assertSame(
            [
                'KM-CSVA0001',
                '2026-10-12',
                '09.00-11.00',
                'Borneo Sport Center',
                'Lapangan Futsal A',
                'Rizky Pratama',
                'Terkonfirmasi',
                '300000',
                '150000',
                '300000',
                '150000',
            ],
            $rows[1]
        );
        $this->assertSame(
            [
                'KM-CSVA0003',
                '2026-10-13',
                '13.00-14.00',
                'Borneo Sport Center',
                'Lapangan Futsal A',
                'Rizky Pratama',
                'Menunggu pembayaran',
                '150000',
                '75000',
                '0',
                '0',
            ],
            $rows[2]
        );

        $this->assertStringNotContainsString('KM-CSVA0002', $content);
        $this->assertStringNotContainsString('KM-CSVB9999', $content);
    }

    public function test_customer_gets_403_when_opening_owner_reports_and_export(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $this->actingAs($customer);

        $this->get(route('owner.reports.index'))->assertForbidden();
        $this->get(route('owner.reports.export'))->assertForbidden();
    }

    public function test_admin_dashboard_displays_accurate_counts_from_real_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $owner1 = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $owner2 = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $customer1 = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $customer2 = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $customer3 = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $activeVenue = Venue::factory()->create([
            'owner_id' => $owner1->id,
            'status' => 'active',
        ]);
        Venue::factory()->pending()->create([
            'owner_id' => $owner2->id,
        ]);

        $court = Court::factory()->create([
            'venue_id' => $activeVenue->id,
            'is_active' => true,
        ]);

        // 2 booking bulan ini, 1 booking bulan lalu
        Booking::create([
            'code' => 'KM-ADMN0001',
            'court_id' => $court->id,
            'customer_id' => $customer1->id,
            'booking_date' => now()->toDateString(),
            'start_hour' => 10,
            'end_hour' => 11,
            'total_price' => 150000,
            'dp_amount' => 75000,
            'status' => 'terkonfirmasi',
            'expires_at' => now()->addMinutes(30),
        ]);
        Booking::create([
            'code' => 'KM-ADMN0002',
            'court_id' => $court->id,
            'customer_id' => $customer2->id,
            'booking_date' => now()->addDay()->toDateString(),
            'start_hour' => 12,
            'end_hour' => 14,
            'total_price' => 300000,
            'dp_amount' => 150000,
            'status' => 'menunggu_pembayaran',
            'expires_at' => now()->addMinutes(30),
        ]);
        Booking::create([
            'code' => 'KM-ADMN0003',
            'court_id' => $court->id,
            'customer_id' => $customer3->id,
            'booking_date' => now()->subMonth()->toDateString(),
            'start_hour' => 15,
            'end_hour' => 16,
            'total_price' => 150000,
            'dp_amount' => 75000,
            'status' => 'selesai',
            'expires_at' => now()->subMonth(),
        ]);

        $this->actingAs($admin)
            ->get(route('owner.reports.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('pendingVenuesCount', 1)
            ->assertViewHas('activeVenuesCount', 1)
            ->assertViewHas('ownersCount', 2)
            ->assertViewHas('customersCount', 3)
            ->assertViewHas('monthlyBookingsCount', 2);
    }

    private function pay(Booking $booking, string $status = 'verified'): void
    {
        $booking->payments()
            ->make(['amount' => $booking->dp_amount, 'method' => 'transfer'])
            ->forceFill(['status' => $status])
            ->save();
    }
}
