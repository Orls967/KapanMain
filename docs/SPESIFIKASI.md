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
- Batas bayar DP: 30 menit sejak booking dibuat (`PAYMENT_WINDOW_MINUTES`), berlaku untuk Midtrans maupun unggah bukti manual.
- Durasi booking 1–4 jam, slot per jam penuh. `end_hour` eksklusif (11–13 = jam 11 dan 12).
- Tanggal booking: hari ini sampai 30 hari ke depan. Jam yang sudah lewat hari ini tidak bisa dipesan.
- Jam harus di dalam `open_hour`–`close_hour` venue. Lapangan harus `is_active` dan venue harus `active`.
- Kode booking `KM-` + 8 karakter acak huruf besar/angka.
- Nilai booking = jumlah `total_price` booking berstatus `terkonfirmasi` dan `selesai`.
- DP diterima = jumlah `amount` payment berstatus `verified`, apa pun status booking-nya. Keduanya dihitung menurut tanggal bermain (`booking_date`).
- Akun yang memiliki venue atau riwayat booking tidak dapat dihapus. Akun admin tidak dapat dihapus dari halaman profil: bagian "Hapus akun" tidak tampil dan server menolaknya.

## Status booking
`menunggu_pembayaran` → `menunggu_verifikasi` (pelanggan unggah DP) → `terkonfirmasi` (pemilik verifikasi) → `selesai` (pemilik, setelah jadwal lewat).
- Bayar lewat Midtrans: `menunggu_pembayaran` / `menunggu_verifikasi` → `terkonfirmasi` otomatis setelah pembayaran berhasil.
- Tolak DP: `menunggu_verifikasi` → `menunggu_pembayaran`, `expires_at` diperpanjang 30 menit.
- `menunggu_pembayaran` → `kedaluwarsa` otomatis oleh scheduler bila `expires_at` lewat. Transaksi Midtrans yang tertunda dicocokkan dulu lewat `BookingExpiryService`; bila Midtrans tidak merespons, pelepasan ditunda paling lama 5 menit.
- `menunggu_verifikasi` → `kedaluwarsa` otomatis bila jam selesai bermain sudah lewat dan bukti DP belum diverifikasi.
- Pelanggan boleh membatalkan saat `menunggu_pembayaran` / `menunggu_verifikasi`.
- Pemilik boleh membatalkan saat `menunggu_pembayaran` / `menunggu_verifikasi` / `terkonfirmasi`.
- `dibatalkan` dan `kedaluwarsa` WAJIB lewat `BookingService::release()` yang mengubah `booking_slots.is_active` menjadi NULL.

## Pembayaran Midtrans (Snap, bawaan mode Sandbox)
- Midtrans adalah cara bayar DP utama. Unggah bukti manual tetap ada sebagai cadangan ("Pembayaran manual").
- Semua panggilan lewat `App\Services\MidtransService` dengan HTTP client Laravel. Konfigurasi di `config/services.php` (`midtrans.server_key`, `midtrans.signature_key`, `midtrans.is_production`). Kunci tidak boleh tampil di view, log, atau pesan error.
- Batas waktu panggilan: koneksi 8 detik, POST Snap 15 detik, GET status 12 detik. Koneksi gagal (`ConnectionException`) diulang satu kali setelah 300 ms; balasan apa pun dari Midtrans, termasuk 404, tidak diulang. Kunci `Cache::lock` per booking berlaku 40 detik supaya mencakup kedua percobaan.
- `gross_amount` = `dp_amount`. `order_id` = kode booking + 8 karakter acak. Transaksi pending yang masih berlaku dipakai lagi, kecuali dibuat sebelum penolakan bukti manual terakhir.
- `expiry` dan `page_expiry` = sisa menit sampai `expires_at`, dibulatkan ke bawah; `expiry.start_time` selalu dikirim. Sisa kurang dari 1 menit ditolak.
- Header `X-Override-Notification` dikirim hanya bila host yang dipakai HTTPS dan bukan alamat IP atau localhost.
- Notifikasi: `signature_key` = SHA512(`order_id` + `status_code` + `gross_amount` + Signature Secret Key), dibandingkan dengan `hash_equals`. Balasan: 403 tanda tangan salah atau kunci kosong, 404 transaksi tidak dikenal, 422 nominal tidak cocok, 503 status belum dapat dipastikan, 200 setelah diproses.
- Data hanya berubah berdasarkan hasil GET status. Berhasil = `settlement`, atau `capture` dengan `fraud_status` `accept`: payment `verified` (`paid_at`, `payment_type` terisi, `verified_by` null) dan booking `terkonfirmasi`, dalam satu transaksi dengan `lockForUpdate`.
- `expire` / `cancel` / `deny` / `failure`: payment `expired`, booking tidak diubah. GET status 404 = pelanggan belum memilih metode bayar, dianggap belum dibayar.
- Booking `kedaluwarsa` atau `dibatalkan` tidak pernah dihidupkan lagi. Pembayaran yang masuk tetap `verified` dan kedua pihak melihat keterangan "Perlu pengembalian dana". Keterangan ini juga tampil bila pemilik membatalkan booking yang sudah dibayar lewat Midtrans, atau bila DP terbayar lebih dari sekali.
- Status juga dicocokkan saat detail booking pelanggan dibuka, lewat tombol "Cek status pembayaran", dan sebelum booking dilepas. Halaman detail yang terbuka tepat setelah tombol itu ditekan tidak memeriksa lagi; kunjungan biasa tetap memeriksa. Bila belum dibayar, tombol itu menampilkan "Pembayaran Midtrans belum diterima." sebagai peringatan kuning (token `warn`).

## Tampilan (acuan: wireframe laporan subbab 3.8, file di docs/wireframe/)

### Umum
- Semua halaman memakai komponen Flux bawaan starter kit Livewire. Jangan menambah framework CSS atau library UI lain.
- Gaya sporty, flat, TANPA gradasi, tanpa emoji. Putih hanya untuk kartu/form, tidak pernah untuk latar halaman.
- Semua teks antarmuka berbahasa Indonesia dengan huruf kalimat (mis. "Nama lengkap", "Simpan perubahan", "Hapus akun"). Tidak boleh ada teks bahasa Inggris bawaan starter kit yang tersisa.

### Tiga tema (tombol di bar atas SEMUA halaman, termasuk login/registrasi/lupa password)
Tombol berputar Terang → Gelap → Sistem, pilihan disimpan di browser, bawaan Terang. Halaman Pengaturan > Tampilan juga menyediakan tiga pilihan ini. Tema diterapkan lewat atribut `data-theme` pada `<html>` dengan token warna CSS per tema; "Sistem" adalah tema ketiga KapanMain (bukan mengikuti terang/gelap OS).

| Token | Terang | Gelap | Sistem (versi merah dari Terang) |
|---|---|---|---|
| Bar atas (navbar) | navy `#0B2545`, teks putih | `#111827`, garis bawah `#2B3444`, teks putih | merah `#B91C1C`, teks putih |
| Kepala tabel | navy `#0B2545` | `#1E2532`; baris disorot `#1C222D` | merah `#B91C1C` |
| Latar halaman aplikasi | `#E8EEF6` | hitam kebiruan `#0A0D14` | `#E8EEF6` (sama dengan Terang) |
| Latar halaman auth (motif lapangan) | belang rumput `#166534` / `#15803D` | `#0A0D14` tanpa belang, garis lapangan putih opasitas 15% | belang merah `#B91C1C` / `#991B1B`, garis lapangan putih opasitas 20% |
| Kartu/form, dialog, dropdown | putih `#FFFFFF`, garis `#CBD5E1` | `#171B24`, garis `#2B3444` | putih `#FFFFFF`, garis `#CBD5E1` (auth: `#DCE6F2`) |
| Isian (input) | `#F8FAFC`, garis `#CBD5E1` | `#0F131B`, garis `#3A4558`, garis saat fokus `#3B82F6` | `#F8FAFC`, garis `#CBD5E1` |
| Teks utama / sekunder | `#0F172A` / `#475569` | `#F8FAFC` / `#A3AFC2` | `#0F172A` / `#475569` |
| Tombol primer | biru `#1D4ED8` | biru `#2563EB`, saat disorot `#1D4ED8` | merah `#DC2626` |
| Tautan | biru `#1D4ED8` | biru `#60A5FA` | merah `#DC2626` |
| Garis kiri kartu dan angka umum | biru `#1D4ED8` | biru `#3B82F6` | merah `#DC2626` |
| Tombol positif | hijau `#16A34A` | hijau `#16A34A` | hijau `#16A34A` |
| Harga dan angka positif | hijau `#16A34A` | hijau `#4ADE80` | hijau `#16A34A` |
| Bahaya/error | merah `#DC2626` | tombol merah `#DC2626`, teks merah `#F87171` | merah tua `#991B1B` |
| Penanda menu aktif | garis bawah merah `#DC2626` 3px | garis bawah biru `#3B82F6` 3px | garis bawah putih 3px |

Bar atas harus selalu terpisah jelas dari latar halaman: lewat warna di tema Terang dan Sistem, lewat garis bawah di tema Gelap.

Badge dan slot jadwal di tema Gelap (latar / teks / garis):
- Hijau `#0F2E1D` / `#86EFAC` / `#1F6B3F`. Biru `#13233F` / `#93C5FD` / `#28497F`. Merah `#3A1618` / `#FCA5A5` / `#7F2A2E`. Netral `#232A37` / `#CBD5E1` / `#3A4558`.
- Slot kosong memakai warna badge hijau. Slot dipilih `#2563EB` dengan teks putih. Slot terisi `#232A37` dengan teks `#94A3B8`. Jam lewat tanpa latar dengan teks `#64748B`.
- Tema Gelap tanpa gradasi, efek cahaya, dan bayangan berwarna, serta memakai `color-scheme: dark`.

Tema dipasang sebelum halaman tampil dan dipasang lagi saat Livewire menukar halaman, sehingga tidak ada kedipan putih.

Tema Sistem di halaman aplikasi = tema Terang dengan SEMUA warna navy dan biru diganti merah: navy `#0B2545` → `#B91C1C` (bar atas, kepala tabel), biru `#1D4ED8` → `#DC2626` (tombol primer, tautan, angka/garis aksen biru, ikon/fokus, sel grid yang dipilih). Latar, kartu, isian, teks, hijau, dan badge status sama dengan tema Terang.

### Aksen warna (tetap tampil walaupun data kosong)
- Kartu angka diberi garis kiri 4px dan angka berwarna sesuai maknanya. Hijau untuk aktif/DP diterima. Merah untuk yang butuh tindakan (menunggu verifikasi, menunggu verifikasi DP). Biru untuk jumlah umum (pengguna, booking hari ini, lapangan aktif, nilai booking); di tema Sistem yang biru ini menjadi merah.
- Kepala tabel berteks putih dengan latar warna bar atas (di tema Gelap `#1E2532`).
- Keadaan kosong: kotak bergaris putus-putus berwarna hijau, berisi satu kalimat dan, bila relevan, satu tombol aksi hijau (mis. "Tambah lapangan", "Cari Lapangan").

### Navigasi
- Bar atas seperti wireframe 07, bukan sidebar. Kiri: logo teks "KapanMain". Tengah: menu sesuai peran. Kanan: tombol tema lalu nama pengguna dengan dropdown (Profil, Keluar). Di ponsel menu menjadi tombol menu.
- Menu admin: Dasbor, Verifikasi Venue, Pengguna. Pemilik: Dasbor, Lapangan, Booking, Laporan. Pelanggan: Cari Lapangan, Booking Saya.
- Menu untuk halaman yang belum dibuat tetap tampil, tapi diarahkan ke halaman sederhana "Halaman ini sedang disiapkan" dengan tombol kembali ke dasbor (bukan tautan mati).

### Grid jadwal
- Saat dibuka dan saat tanggal diganti, grid (pelanggan dan pemilik) bergeser ke jam kosong pertama. Kolom nama lapangan tetap terlihat saat digeser.

### Daftar booking
- Di ponsel (lebar < 768px) daftar booking pelanggan dan pemilik tampil sebagai kartu; di layar lebih lebar tetap tabel.

### Halaman error
- 403, 404, 419, 500, dan 503 berbahasa Indonesia dengan tampilan KapanMain, tiga tema, dan tombol "Kembali ke beranda". Halaman ini tidak memakai database, data pengguna, atau Alpine.

### Halaman auth
- Kunci sandi (passkey) dinonaktifkan di `config/fortify.php` karena terikat pada satu alamat web, sedangkan alamat aplikasi berganti-ganti.
- Login (06-wf-login.png): satu kartu di tengah. Judul "KapanMain", subjudul "Masuk ke akun Anda", Email, Password, "Ingat saya", tombol "Masuk" selebar kartu, tautan "Lupa password?" di kiri dan "Daftar akun baru" di kanan.
- Registrasi: kartu sama dengan login. Isian Nama, Email, Nomor telepon (opsional), Daftar sebagai (Pelanggan / Pemilik Lapangan), Password, Konfirmasi password, tombol "Daftar", tautan "Sudah punya akun? Masuk". Lupa password memakai kartu yang sama.
- Latar halaman auth bermotif lapangan, tetap flat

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
- `payments`: `booking_id`, `order_id` unique nullable, `amount`, `method` enum(transfer, ewallet, cash, midtrans), `proof_path`, `snap_redirect_url` nullable, `payment_type` nullable, `status` enum(pending, verified, rejected, expired), `verified_by`, `verified_at`, `paid_at` nullable.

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
- `POST /midtrans/notification` notifikasi pembayaran (tanpa login, dikecualikan dari CSRF, diverifikasi lewat signature)

Pelanggan (`auth`, `role:customer`):
- `POST /bookings`
- `GET /my-bookings`, `GET /my-bookings/{booking}`
- `PATCH /bookings/{booking}/cancel`
- `POST /bookings/{booking}/payments`
- `POST /bookings/{booking}/midtrans`, `POST /bookings/{booking}/midtrans/sync`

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
- Pembayaran Midtrans tidak dapat diverifikasi atau ditolak manual oleh pemilik (`PaymentPolicy`).
- Bukti DP disimpan privat (`storage/app/private/payments`), diunduh lewat rute yang dicek policy.

## Validasi (Form Request, pesan bahasa Indonesia)
- Venue: `name` required max:100; `address` required max:255; `city` required max:100; `phone` nullable max:20; `open_hour` required integer 0–23; `close_hour` required integer 1–24 dan > `open_hour`.
- Court: `name` required max:100; `sport_type` in:futsal,badminton,mini_soccer; `price_per_hour` required integer min:1000 max:10000000; `is_active` boolean.
- Booking: `court_id` exists; `date` date; `start_hour` integer 0–23; `duration` integer 1–4.
- Bukti DP: `proof` required file mimes:jpg,jpeg,png,pdf max:2048; `method` in:transfer,ewallet.
- Registrasi: email valid dan unik, password sesuai aturan starter kit, `role` in:customer,owner.

## Keamanan
- CSRF di semua form (kecuali `POST /midtrans/notification` yang memakai signature), output Blade di-escape, Eloquent/Query Builder (tanpa raw SQL dari input).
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
- T15 bayar DP lewat Midtrans Sandbox → payment `verified`, booking `terkonfirmasi`.
- T16 notifikasi dengan signature palsu → 403, data tidak berubah.
- T17 notifikasi yang sama dikirim dua kali → hasil tetap sama.
- T18 transaksi Midtrans tidak dibayar sampai batas waktu → booking `kedaluwarsa`, slot dilepas.
