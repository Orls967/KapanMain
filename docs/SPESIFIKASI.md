# Spesifikasi Teknis KapanMain

KapanMain adalah aplikasi SaaS multi-tenant untuk pemesanan lapangan futsal, badminton, dan mini soccer.
Satu instans aplikasi dan satu database melayani banyak venue (tenant). Isolasi data ditegakkan di tingkat aplikasi melalui `venue_id` dan `owner_id`.

## Teknologi
- Laravel 13, PHP 8.5, MySQL 8.4, starter kit Livewire (Blade, Tailwind). Gunakan layout dan komponen bawaan starter kit.
- Antarmuka berbahasa Indonesia, responsif untuk ponsel. Format uang `Rp 150.000`, tanggal `Sabtu, 24 Okt 2026`, zona waktu Asia/Makassar.

## Peran
| Peran | Nilai `role` | Akses |
|---|---|---|
| Admin platform | `admin` | Semua venue dan akun; verifikasi dan nonaktifkan venue; aktif/nonaktifkan akun; ringkasan platform |
| Pemilik lapangan | `owner` | Hanya venue miliknya: profil venue, CRUD lapangan, booking, verifikasi DP, laporan |
| Pelanggan | `customer` | Cari venue, buat booking, unggah DP, batalkan, riwayat miliknya |

Admin dibuat lewat seeder. Registrasi publik hanya boleh memilih `customer` atau `owner`.
Akun `is_active = false` tidak bisa login dan ditolak middleware.

## Aturan bisnis (config/kapanmain.php)
- DP = 50% dari total, dibulatkan ke atas (`ceil`).
- Batas unggah DP: 30 menit sejak booking dibuat (`PAYMENT_WINDOW_MINUTES`).
- Durasi booking 1–4 jam, slot per jam penuh. `end_hour` eksklusif (11–13 = jam 11 dan 12).
- Tanggal booking: hari ini sampai 30 hari ke depan. Jam yang sudah lewat hari ini tidak bisa dipesan.
- Jam harus di dalam `open_hour`–`close_hour` venue. Lapangan harus `is_active` dan venue harus `active`.
- Kode booking `KM-` + 8 karakter acak huruf besar/angka.
- Pendapatan = jumlah `total_price` booking berstatus `terkonfirmasi` dan `selesai`.

## Status booking
`menunggu_pembayaran` → `menunggu_verifikasi` (pelanggan unggah DP) → `terkonfirmasi` (pemilik verifikasi) → `selesai` (pemilik, setelah jadwal lewat).
- Tolak DP: `menunggu_verifikasi` → `menunggu_pembayaran`, `expires_at` diperpanjang 30 menit.
- `menunggu_pembayaran` → `kedaluwarsa` otomatis oleh scheduler bila `expires_at` lewat.
- Pelanggan boleh membatalkan saat `menunggu_pembayaran` / `menunggu_verifikasi`.
- Pemilik boleh membatalkan saat `menunggu_pembayaran` / `menunggu_verifikasi` / `terkonfirmasi`.
- `dibatalkan` dan `kedaluwarsa` WAJIB lewat `BookingService::release()` yang mengubah `booking_slots.is_active` menjadi NULL.

## Pencegahan double booking (jangan diubah)
Setiap jam booking = 1 baris `booking_slots`, dengan UNIQUE (`court_id`, `slot_date`, `slot_hour`, `is_active`). `is_active` = 1 (terkunci) atau NULL (dilepas).
Booking hanya dibuat lewat `App\Services\BookingService::create()` di dalam transaksi. Pelanggaran UNIQUE ditangkap dan diubah menjadi pesan validasi.
Controller tidak boleh menghitung harga atau membuat slot sendiri.

## Tabel
- `users`: + `phone`, `role` enum(admin, owner, customer) default customer, `is_active` bool default 1.
- `venues`: `owner_id` FK users, `name`, `slug` unique, `address`, `city`, `phone`, `open_hour`, `close_hour`, `status` enum(pending, active, inactive) default pending.
- `courts`: `venue_id` FK, `name`, `sport_type` enum(futsal, badminton, mini_soccer), `price_per_hour` int, `is_active`, soft delete.
- `bookings`: `code` unique, `court_id`, `customer_id`, `booking_date`, `start_hour`, `end_hour`, `total_price`, `dp_amount`, `status` (6 status), `expires_at`.
- `booking_slots`: `booking_id`, `court_id`, `slot_date`, `slot_hour`, `is_active` nullable.
- `payments`: `booking_id`, `amount`, `method` enum(transfer, ewallet, cash), `proof_path`, `status` enum(pending, verified, rejected), `verified_by`, `verified_at`.

## Model dan relasi
- User hasMany Venue (`owner_id`), hasMany Booking (`customer_id`).
- Venue belongsTo User (`owner`), hasMany Court.
- Court belongsTo Venue, hasMany Booking (SoftDeletes).
- Booking belongsTo Court dan User (`customer`), hasMany BookingSlot dan Payment.
- Payment belongsTo Booking.
- JANGAN memasukkan `role`, `is_active` (User), `owner_id`, `status`, `verified_by` ke `$fillable`. Isi lewat `forceFill` atau relasi.
- Pengecualian: `Booking` dan `BookingSlot` memakai `$guarded = ['id']` karena hanya diisi oleh `BookingService`, tidak pernah langsung dari input form.

## Rute
Publik:
- `GET /` cari venue (kota, jenis olahraga)
- `GET /venues/{venue:slug}?date=` detail venue dan grid slot

Pelanggan (`auth`, `role:customer`):
- `POST /bookings`
- `GET /my-bookings`, `GET /my-bookings/{booking}`
- `PATCH /bookings/{booking}/cancel`
- `POST /bookings/{booking}/payments`

Pemilik (`auth`, `role:owner`, prefix `/owner`, nama `owner.`):
- `GET dashboard`
- `resource venues` (kecuali destroy)
- `venues/{venue}/courts` (index, create, store), `courts/{court}` (edit, update, destroy)
- `GET bookings`, `GET bookings/{booking}`, `PATCH bookings/{booking}/cancel`, `PATCH bookings/{booking}/complete`
- `PATCH payments/{payment}/verify`, `PATCH payments/{payment}/reject`, `GET payments/{payment}/proof`
- `GET reports`, `GET reports/export`

Admin (`auth`, `role:admin`, prefix `/admin`, nama `admin.`):
- `GET dashboard`
- `GET venues`, `PATCH venues/{venue}/status`
- `GET users`, `PATCH users/{user}/status`

## Otorisasi
- Dua lapis: middleware `role` per grup rute, dan Policy per model (Venue, Court, Booking, Payment).
- Data pemilik selalu dikueri lewat relasi, misalnya `auth()->user()->venues()->findOrFail($id)`, tidak pernah langsung `Court::find($id)`.
- Akses data milik tenant lain → 403.
- Bukti DP disimpan privat (`storage/app/private/payments`), diunduh lewat rute yang dicek policy.

## Validasi (Form Request, pesan bahasa Indonesia)
- Venue: `name` required max:100; `address` required max:255; `city` required max:100; `phone` nullable max:20; `open_hour` required integer 0–23; `close_hour` required integer 1–24 dan > `open_hour`.
- Court: `name` required max:100; `sport_type` in:futsal,badminton,mini_soccer; `price_per_hour` required integer min:1000 max:10000000; `is_active` boolean.
- Booking: `court_id` exists; `date` date; `start_hour` integer 0–23; `duration` integer 1–4.
- Bukti DP: `proof` required file mimes:jpg,jpeg,png,pdf max:2048; `method` in:transfer,ewallet.
- Registrasi: email valid dan unik, password sesuai aturan starter kit, `role` in:customer,owner.

## Keamanan
- CSRF di semua form, output Blade di-escape, Eloquent/Query Builder (tanpa raw SQL dari input).
- Login dibatasi 5 percobaan per menit.
- `trustProxies(at: '*')` aktif untuk Cloudflare Tunnel.
- Tidak ada rahasia di kode; semuanya di `.env`.

## Kasus uji
- T01–T04 CRUD lapangan; T04 hapus lapangan dengan booking aktif → ditolak.
- T05 validasi: harga −5 / "abc" / kosong; email tanpa "@"; durasi 5 jam; tanggal lampau.
- T06 unggah: `.exe` dan gambar > 2 MB ditolak.
- T07 double booking: dua pelanggan, slot sama, hampir bersamaan → hanya satu berhasil.
- T08 pelanggan buka `/owner/reports`, pemilik buka `/admin/venues` → 403.
- T09 pemilik A ubah ID lapangan milik B di URL → 403.
- T10 salah password 6 kali → dikunci sementara.
- T11 `migrate:status` semua Ran. T12 persistensi setelah reboot. T13 URL publik HTTPS. T14 kedaluwarsa otomatis.
