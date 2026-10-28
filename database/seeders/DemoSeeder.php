<?php

namespace Database\Seeders;

use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = env('DEMO_PASSWORD');

        if (blank($password)) {
            $this->command?->error('DEMO_PASSWORD harus diisi di .env.');

            return;
        }

        $owners = [
            [
                'name' => 'Hendra Wijaya',
                'email' => 'owner1@kapanmain.test',
                'phone' => '081251000001',
                'venue' => [
                    'name' => 'Borneo Sport Center',
                    'slug' => 'borneo-sport-center',
                    'address' => 'Jl. Ahmad Yani Km 5,5, Pemurus Luar',
                    'city' => 'Banjarmasin',
                    'phone' => '081251000001',
                    'open_hour' => 8,
                    'close_hour' => 23,
                    'status' => 'active',
                    'courts' => [
                        [
                            'name' => 'Lapangan Futsal A',
                            'sport_type' => 'futsal',
                            'price_per_hour' => 150000,
                        ],
                        [
                            'name' => 'Lapangan Badminton 1',
                            'sport_type' => 'badminton',
                            'price_per_hour' => 60000,
                        ],
                        [
                            'name' => 'Lapangan Mini Soccer Utama',
                            'sport_type' => 'mini_soccer',
                            'price_per_hour' => 350000,
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Rahmat Hidayat',
                'email' => 'owner2@kapanmain.test',
                'phone' => '081251000002',
                'venue' => [
                    'name' => 'Banua Arena Sport',
                    'slug' => 'banua-arena-sport',
                    'address' => 'Jl. Sultan Adam No. 45, Surgi Mufti',
                    'city' => 'Banjarmasin',
                    'phone' => '081251000002',
                    'open_hour' => 8,
                    'close_hour' => 22,
                    'status' => 'active',
                    'courts' => [
                        [
                            'name' => 'Lapangan Futsal Sintetis',
                            'sport_type' => 'futsal',
                            'price_per_hour' => 135000,
                        ],
                        [
                            'name' => 'Lapangan Badminton A',
                            'sport_type' => 'badminton',
                            'price_per_hour' => 50000,
                        ],
                        [
                            'name' => 'Lapangan Mini Soccer Banua',
                            'sport_type' => 'mini_soccer',
                            'price_per_hour' => 300000,
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Fauzan Noor',
                'email' => 'owner3@kapanmain.test',
                'phone' => '081251000003',
                'venue' => [
                    'name' => 'Kayu Tangi Sport Hall',
                    'slug' => 'kayu-tangi-sport-hall',
                    'address' => 'Jl. Brigjen H. Hasan Basry No. 18, Pangeran',
                    'city' => 'Banjarmasin',
                    'phone' => '081251000003',
                    'open_hour' => 9,
                    'close_hour' => 22,
                    'status' => 'pending',
                    'courts' => [],
                ],
            ],
        ];

        foreach ($owners as $ownerData) {
            $owner = User::updateOrCreate(
                ['email' => $ownerData['email']],
                [
                    'name' => $ownerData['name'],
                    'phone' => $ownerData['phone'],
                    'password' => $password,
                ],
            );

            $owner->forceFill([
                'role' => 'owner',
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();

            $venueData = $ownerData['venue'];

            $venue = $owner->venues()->updateOrCreate(
                ['slug' => $venueData['slug']],
                [
                    'name' => $venueData['name'],
                    'address' => $venueData['address'],
                    'city' => $venueData['city'],
                    'phone' => $venueData['phone'],
                    'open_hour' => $venueData['open_hour'],
                    'close_hour' => $venueData['close_hour'],
                ],
            );

            $venue->forceFill([
                'status' => $venueData['status'],
            ])->save();

            foreach ($venueData['courts'] as $courtData) {
                $venue->courts()->updateOrCreate(
                    ['name' => $courtData['name']],
                    [
                        'sport_type' => $courtData['sport_type'],
                        'price_per_hour' => $courtData['price_per_hour'],
                        'is_active' => true,
                    ],
                );
            }
        }

        $customers = [
            [
                'name' => 'Rizky Pratama',
                'email' => 'customer1@kapanmain.test',
                'phone' => '081351000101',
            ],
            [
                'name' => 'Siti Maulida',
                'email' => 'customer2@kapanmain.test',
                'phone' => '081351000102',
            ],
            [
                'name' => 'Dimas Saputra',
                'email' => 'customer3@kapanmain.test',
                'phone' => '081351000103',
            ],
        ];

        foreach ($customers as $customerData) {
            $customer = User::updateOrCreate(
                ['email' => $customerData['email']],
                [
                    'name' => $customerData['name'],
                    'phone' => $customerData['phone'],
                    'password' => $password,
                ],
            );

            $customer->forceFill([
                'role' => 'customer',
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();
        }

        $bookingService = app(BookingService::class);
        $tomorrow = now()->addDay()->toDateString();

        $demoBookings = [
            [
                'customer_email' => 'customer1@kapanmain.test',
                'venue_slug' => 'borneo-sport-center',
                'court_name' => 'Lapangan Futsal A',
                'start_hour' => 10,
                'end_hour' => 12,
                'status' => 'terkonfirmasi',
            ],
            [
                'customer_email' => 'customer2@kapanmain.test',
                'venue_slug' => 'borneo-sport-center',
                'court_name' => 'Lapangan Badminton 1',
                'start_hour' => 14,
                'end_hour' => 16,
                'status' => 'menunggu_pembayaran',
            ],
            [
                'customer_email' => 'customer3@kapanmain.test',
                'venue_slug' => 'borneo-sport-center',
                'court_name' => 'Lapangan Mini Soccer Utama',
                'start_hour' => 16,
                'end_hour' => 17,
                'status' => 'terkonfirmasi',
            ],
            [
                'customer_email' => 'customer1@kapanmain.test',
                'venue_slug' => 'banua-arena-sport',
                'court_name' => 'Lapangan Futsal Sintetis',
                'start_hour' => 19,
                'end_hour' => 21,
                'status' => 'menunggu_pembayaran',
            ],
        ];

        foreach ($demoBookings as $item) {
            $customer = User::where('email', $item['customer_email'])->first();
            $venue = Venue::where('slug', $item['venue_slug'])->first();

            if (! $customer || ! $venue) {
                continue;
            }

            $court = Court::where('venue_id', $venue->id)
                ->where('name', $item['court_name'])
                ->first();

            if (! $court) {
                continue;
            }

            $slotAlreadyExists = BookingSlot::query()
                ->where('court_id', $court->id)
                ->whereDate('slot_date', $tomorrow)
                ->whereBetween('slot_hour', [$item['start_hour'], $item['end_hour'] - 1])
                ->where('is_active', true)
                ->exists();

            if ($slotAlreadyExists) {
                continue;
            }

            $booking = $bookingService->create(
                $customer,
                $court,
                $tomorrow,
                $item['start_hour'],
                $item['end_hour'],
            );

            if ($item['status'] !== 'menunggu_pembayaran') {
                $booking->forceFill(['status' => $item['status']])->save();
            }
        }
    }
}
