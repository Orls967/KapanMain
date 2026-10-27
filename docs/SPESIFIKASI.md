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

## Tampilan (acuan: wireframe laporan subbab 3.8, file di docs/wireframe/)

### Umum
- Semua halaman memakai komponen Flux bawaan starter kit Livewire. Jangan menambah framework CSS atau library UI lain.
- Gaya sporty, flat, TANPA gradasi, tanpa emoji. Putih hanya untuk kartu/form, tidak pernah untuk latar halaman.
- Semua teks antarmuka berbahasa Indonesia dengan huruf kalimat (mis. "Nama lengkap", "Simpan perubahan", "Hapus akun"). Tidak boleh ada teks bahasa Inggris bawaan starter kit yang tersisa.

### Tiga tema (tombol di bar atas SEMUA halaman, termasuk login/registrasi/lupa password)
Tombol berputar Terang → Gelap → Sistem, pilihan disimpan di browser, bawaan Terang. Halaman Pengaturan > Tampilan juga menyediakan tiga pilihan ini. Tema diterapkan lewat atribut `data-theme` pada `<html>` dengan token warna CSS per tema; "Sistem" adalah tema ketiga KapanMain (bukan mengikuti terang/gelap OS).

| Token | Terang | Gelap | Sistem (merah-biru, kecerahan sedang) |
|---|---|---|---|
| Bar atas (navbar) | navy `#0B2545`, teks putih | biru `#1E40AF`, teks putih | merah `#B91C1C`, teks putih |
| Latar halaman aplikasi | `#E8EEF6` | hitam kebiruan `#0B0F17` | biru sedang `#3B5B8C` |
| Latar halaman auth (motif lapangan) | belang rumput `#166534` / `#15803D` | belang biru tua `#172554` / `#1E3A8A` | belang merah `#B91C1C` / `#991B1B`, garis lapangan putih opasitas 20% |
| Kartu/form | putih `#FFFFFF`, garis `#CBD5E1` | hitam `#111318`, garis `#2A2F3A` | `#DCE6F2`, garis `#9FB3CC` |
| Isian (input) | `#F8FAFC` | `#1A1D24` | `#EEF3F9` |
| Teks utama / sekunder | `#0F172A` / `#475569` | `#F8FAFC` / `#94A3B8` | `#0F172A` / `#334155` |
| Tombol primer | biru `#1D4ED8` | biru `#3B82F6` | merah `#DC2626` |
| Tombol sekunder/positif | hijau `#16A34A` | hijau `#22C55E` | biru `#1D4ED8` |
| Bahaya/error | merah `#DC2626` | merah `#EF4444` | merah tua `#991B1B` |
| Penanda menu aktif | garis bawah merah `#DC2626` 3px | garis bawah putih 3px | garis bawah biru muda `#93C5FD` 3px |

Bar atas harus selalu kontras dengan latar halaman di ketiga tema.

### Aksen warna (tetap tampil walaupun data kosong)
- Kartu angka diberi garis kiri 4px dan angka berwarna sesuai maknanya. Hijau untuk aktif/pendapatan. Merah untuk yang butuh tindakan (menunggu verifikasi, menunggu verifikasi DP). Biru untuk jumlah umum (pengguna, booking hari ini, lapangan aktif).
- Kepala tabel berlatar warna bar atas tema aktif dengan teks putih.
- Keadaan kosong: kotak bergaris putus-putus berwarna hijau, berisi satu kalimat dan, bila relevan, satu tombol aksi hijau (mis. "Tambah lapangan", "Cari Lapangan").

### Navigasi
- Bar atas seperti wireframe 07, bukan sidebar. Kiri: logo teks "KapanMain". Tengah: menu sesuai peran. Kanan: tombol tema lalu nama pengguna dengan dropdown (Profil, Keluar). Di ponsel menu menjadi tombol menu.
- Menu admin: Dasbor, Verifikasi Venue, Pengguna. Pemilik: Dasbor, Lapangan, Booking, Laporan. Pelanggan: Cari Lapangan, Booking Saya.
- Menu untuk halaman yang belum dibuat tetap tampil, tapi diarahkan ke halaman sederhana "Halaman ini sedang disiapkan" dengan tombol kembali ke dasbor (bukan tautan mati).

### Halaman
- Login (06-wf-login.png): satu kartu di tengah. Judul "KapanMain", subjudul "Masuk ke akun Anda", Email, Password, tombol "Masuk" selebar kartu, tautan "Lupa password?" di kiri dan "Daftar akun baru" di kanan. Bar atas tipis berisi logo teks dan tombol tema.
- Latar halaman auth bermotif lapangan, tetap flat (tanpa gradasi): belang rumput selebar ±96px yang berselang dua warna sesuai tabel, ditambah garis lapangan putih tipis 2px berwarna transparan (opasitas 15%): garis tengah, lingkaran tengah, dan kotak penalti, dibuat dengan SVG/CSS tanpa gambar eksternal. Pada layar < 640px garis lapangan disembunyikan, belang tetap.Tidak ada bar navy terpisah di halaman auth: logo teks "KapanMain" putih di kiri atas dan tombol tema di kanan atas, langsung di atas latar.
- Kartu auth lebar maksimal 420px, radius 8px, bayangan halus, dengan garis aksen merah `#DC2626` 4px di sisi atas kartu (tema Sistem juga merah). Mode terang kartu putih; mode gelap kartu hitam `#0B0D12` bergaris `#2A2F3A` dengan teks putih.
- Tema Sistem di halaman auth: kartu `#DCE6F2` dengan garis aksen atas biru `#1D4ED8`; judul dan label `#0F172A` tebal, subjudul `#334155`, placeholder `#475569`, tautan biru `#1D4ED8`; logo "KapanMain" dan ikon tema putih tebal di atas latar merah.
- Registrasi: kartu sama dengan login. Isian Nama, Email, Nomor telepon (opsional), Daftar sebagai (Pelanggan / Pemilik Lapangan), Password, Konfirmasi password, tombol "Daftar", tautan "Sudah punya akun? Masuk". Lupa password memakai kartu yang sama.
- Setelah login: admin ke panel admin, pemilik ke dasbor pemilik, pelanggan ke halaman Cari Lapangan.
- Dasbor pemilik (07-wf-dashboard.png): 4 kartu angka (Booking hari ini, Menunggu verifikasi DP, Pendapatan bulan ini, Lapangan aktif) + tabel "Booking terbaru" (Kode, Lapangan, Tanggal dan jam, Status, Aksi).
- Kelola lapangan (08-wf-lapangan.png): daftar lapangan (nama, jenis, harga, status) di kiri dan form tambah/ubah di kanan pada layar lebar; bertumpuk di ponsel. Hapus memakai konfirmasi.
- Pemesanan (09-wf-booking.png): pilih tanggal, grid slot per jam per lapangan. Sel hijau muda = kosong, abu-abu = terisi, biru = sedang dipilih, pudar = jam sudah lewat. Panel ringkasan menghitung total dan DP 50% secara langsung sebelum tombol "Booking Sekarang".
- Halaman pendukung (Tabel 3.15 laporan): Registrasi, Profil venue, Daftar & detail booking pemilik, Laporan, Cari Lapangan, Booking Saya & detail, Verifikasi venue (admin), Kelola pengguna (admin).
- Pola halaman: judul h1 + satu baris keterangan bila perlu, lalu isi. Kartu angka hanya label (huruf kalimat) dan angka. Daftar data memakai tabel. Radius 6–8px, garis tepi 1px, jarak konsisten.
- Badge status booking: menunggu_pembayaran = kuning, menunggu_verifikasi = biru, terkonfirmasi = hijau, selesai = abu-abu, dibatalkan = merah, kedaluwarsa = merah muda/pudar; label bahasa Indonesia biasa (mis. "Menunggu pembayaran"). Harus terbaca di ketiga tema.
- Format: uang `Rp 150.000`, tanggal `Sabtu, 24 Okt 2026`, jam `19.00–21.00`.

### Dilarang
- Data, nama, atau angka contoh yang ditulis langsung di tampilan. Semua isi berasal dari database; bila kosong tampilkan 0 atau keadaan kosong.
- Banner hero di halaman dalam, label HURUF KAPITAL berspasi lebar, badge hiasan ("Sistem Aktif", "ADMINISTRATOR"), ikon dekoratif di setiap kartu, kalimat sambutan/promosi, bayangan tebal, sudut sangat membulat, gradasi, emoji.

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
