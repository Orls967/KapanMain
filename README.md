# KapanMain

**KapanMain** adalah aplikasi web *Software as a Service* (SaaS) *multi-tenant* untuk pemesanan lapangan olahraga **futsal**, **badminton**, dan **mini soccer**. Satu instans aplikasi dan satu basis data melayani banyak tempat olahraga (*venue* / *tenant*) sekaligus. Isolasi data antar-*tenant* ditegakkan di tingkat aplikasi melalui relasi kepemilikan (`owner_id` pada tabel `venues` dan `venue_id` pada tabel `courts`), middleware peran (`role`), serta *Policy* otorisasi per model.

Seluruh antarmuka menggunakan Bahasa Indonesia, responsif untuk perangkat seluler maupun desktop, menggunakan zona waktu **Asia/Makassar (WITA)**, format mata uang `Rp 150.000`, serta format tanggal `Sabtu, 24 Okt 2026`.

---

## Fitur Berdasarkan Peran

| Peran | Nilai `role` | Fitur Utama |
|---|---|---|
| **Admin Platform** | `admin` | - Memantau ringkasan platform di dasbor admin (jumlah venue menunggu verifikasi, venue aktif, pemilik, pelanggan, dan booking bulan berjalan).<br>- Memverifikasi pendaftaran venue baru (`pending` → `active`) atau menonaktifkan venue (`inactive`).<br>- Mencari pengguna berdasarkan nama/email serta mengaktifkan atau menonaktifkan akun (`is_active`). |
| **Pemilik Lapangan** | `owner` | - Memantau dasbor operasional venue miliknya (booking hari ini, antrean verifikasi DP, lapangan aktif, DP diterima dan nilai booking bulan berjalan, dan 10 booking terbaru).<br>- Mendaftarkan venue baru (otomatis berstatus `pending` hingga diverifikasi admin) dan memperbarui profil serta jam operasional venue.<br>- Mengelola data lapangan olahraga (*Create, Read, Update, Soft Delete*) untuk jenis olahraga futsal, badminton, dan mini soccer.<br>- Memantau daftar pemesanan dan grid jadwal harian venue (hanya baca), melihat berkas bukti pembayaran DP privat, serta memverifikasi atau menolak bukti DP manual (pembayaran Midtrans terkonfirmasi otomatis).<br>- Menandai booking `terkonfirmasi` menjadi `selesai` setelah jadwal bermain berakhir, atau membatalkan booking.<br>- Melihat laporan nilai booking, DP diterima, dan penggunaan jam per lapangan berdasarkan rentang tanggal serta mengunduh laporan dalam format CSV (UTF-8 BOM). |
| **Pelanggan** | `customer` | - Mencari dan memfilter venue olahraga aktif berdasarkan kota dan jenis olahraga.<br>- Melihat grid ketersediaan jadwal lapangan secara langsung (*real-time* melalui komponen Livewire) untuk hari ini hingga 30 hari ke depan.<br>- Memilih slot jam mulai dan durasi bermain (1–4 jam), melihat kalkulasi otomatis total harga dan uang muka (DP 50%), lalu membuat pemesanan.<br>- Membayar DP lewat Midtrans Snap (mode Sandbox) sehingga booking terkonfirmasi otomatis.<br>- Sebagai cadangan, mengunggah bukti pembayaran DP (transfer bank atau *e-wallet* dalam format JPG, JPEG, PNG, atau PDF maksimal 2 MB) sebelum batas waktu habis.<br>- Memantau status pemesanan, melihat hitung mundur batas waktu pembayaran, mengunduh/melihat bukti DP yang telah diunggah, atau membatalkan pemesanan. |

> **Catatan Akun:** Akun `admin` dibuat melalui *seeder*. Halaman registrasi publik hanya mengizinkan pendaftaran sebagai **Pelanggan** (`customer`) atau **Pemilik Lapangan** (`owner`). Akun dengan status `is_active = false` ditolak saat login maupun saat mengakses rute terproteksi.

---

## Aturan Bisnis Utama

Aturan bisnis dikonfigurasi pada `config/kapanmain.php` dan ditegakkan secara terpusat oleh `App\Services\BookingService`:

1. **Uang Muka (DP 50%)**: Nominal DP adalah **50%** dari total harga sewa lapangan (`durasi × harga_per_jam`), dibulatkan ke atas menggunakan `ceil()`.
2. **Batas Waktu Pembayaran (30 Menit)**: Pelanggan wajib membayar DP lewat Midtrans atau mengunggah bukti pembayaran dalam waktu **30 menit** sejak pemesanan dibuat (`PAYMENT_WINDOW_MINUTES=30`).
   - Jika pemilik menolak bukti DP, status booking dikembalikan dari `menunggu_verifikasi` ke `menunggu_pembayaran` dan batas waktu (`expires_at`) diperpanjang 30 menit sejak waktu penolakan.
   - Jika batas waktu terlewati saat status masih `menunggu_pembayaran`, *scheduler* (atau pemeriksaan langsung saat halaman detail booking dibuka) otomatis mengubah status menjadi `kedaluwarsa` dan melepas slot jadwal. Transaksi Midtrans yang tertunda diperiksa dulu; bila Midtrans tidak merespons, pelepasan ditunda paling lama 5 menit.
   - Booking yang masih `menunggu_verifikasi` saat jam bermain selesai juga ditutup otomatis menjadi `kedaluwarsa`.
   - Pembayaran Midtrans yang masuk setelah booking ditutup tidak menghidupkan booking lagi, tetapi ditandai **Perlu pengembalian dana**.
3. **Durasi Pemesanan (1–4 Jam)**: Pemesanan dilakukan dalam satuan jam bulat dengan durasi minimal **1 jam** dan maksimal **4 jam** (`end_hour` bersifat eksklusif; contoh: `10.00–12.00` mencakup slot jam `10` dan `11`).
4. **Rentang Tanggal & Jam Operasional**: Pemesanan hanya diperbolehkan mulai **hari ini hingga 30 hari ke depan**. Jam yang sudah lewat pada hari ini atau berada di luar jam buka–tutup venue (`open_hour`–`close_hour`) tidak dapat dipesan.
5. **Pencegahan *Double Booking***:
   - Setiap 1 jam pada suatu pemesanan disimpan sebagai 1 baris di tabel `booking_slots` yang memiliki indeks unik komposit:
     `UNIQUE (court_id, slot_date, slot_hour, is_active)`
   - Saat booking aktif dibuat di dalam transaksi database (`DB::transaction`), kolom `is_active` bernilai `1` (`true`). Jika dua pelanggan memesan lapangan dan jam yang beririsan secara bersamaan, basis data menolak transaksi kedua dengan `UniqueConstraintViolationException` yang ditangkap oleh `BookingService` dan diubah menjadi pesan validasi Bahasa Indonesia.
   - Saat booking berubah menjadi `dibatalkan` atau `kedaluwarsa`, pelepasan slot wajib melalui `BookingService::release()` yang mengubah `booking_slots.is_active` menjadi `NULL`. Karena indeks `UNIQUE` di MySQL mengizinkan banyak nilai `NULL`, slot jam yang sama dapat dipesan kembali tanpa menghapus riwayat pemesanan sebelumnya.
6. **Kode Pemesanan & Perhitungan Laporan**:
   - Kode booking dibuat otomatis dengan format `KM-` diikuti 8 karakter acak huruf besar/angka (contoh: `KM-A1B2C3D4`).
   - **Nilai booking** di dasbor pemilik dan laporan hanya menjumlahkan `total_price` dari booking yang berstatus `terkonfirmasi` dan `selesai`.
   - **DP diterima** menjumlahkan pembayaran berstatus `verified`, termasuk dari booking yang kemudian dibatalkan atau kedaluwarsa. Keduanya dihitung menurut tanggal bermain.

---

## Tiga Tema Tampilan

KapanMain menyediakan tiga tema tampilan bergaya *sporty* dan *flat* (tanpa gradasi) yang dapat diganti kapan saja melalui tombol pemutar tema di bilah navigasi atas (termasuk pada halaman login, registrasi, dan lupa password) maupun melalui menu **Profil > Tampilan**:

| Elemen | 1. Terang (Bawaan) | 2. Gelap | 3. Sistem (Merah) |
|---|---|---|---|
| **Atribut HTML** | `data-theme="terang"` | `data-theme="gelap"` | `data-theme="sistem"` |
| **Bilah Atas (Navbar & Kepala Tabel)** | Navy `#0B2545`, teks putih | Bilah atas `#111827`, kepala tabel `#1E2532`, teks putih | Merah `#B91C1C`, teks putih |
| **Latar Halaman Aplikasi** | Abu-abu kebiruan `#E8EEF6` | Hitam kebiruan `#0A0D14` | Abu-abu kebiruan `#E8EEF6` |
| **Latar Halaman Auth (Motif Lapangan)** | Belang hijau rumput `#166534` / `#15803D` | Hitam kebiruan `#0A0D14`, tanpa belang | Belang merah `#B91C1C` / `#991B1B` |
| **Kartu / Formulir** | Putih `#FFFFFF`, garis `#CBD5E1` | `#171B24`, garis `#2B3444` | Putih `#FFFFFF` (Auth: `#DCE6F2`) |
| **Tombol Primer & Aksen Utama** | Biru `#1D4ED8` | Tombol `#2563EB`, aksen `#3B82F6` | Merah `#DC2626` |
| **Tombol Positif / Aksi Sekunder** | Hijau `#16A34A` | Hijau `#16A34A` | Hijau `#16A34A` |
| **Penanda Menu Aktif** | Garis bawah merah `#DC2626` `3px` | Garis bawah biru `#3B82F6` `3px` | Garis bawah putih `3px` |

> **Catatan Tema Sistem:** Pada KapanMain, tema **Sistem** adalah tema ketiga bernuansa merah (seluruh elemen navy `#0B2545` dan biru `#1D4ED8` pada tema Terang diganti menjadi merah `#B91C1C` dan `#DC2626`), bukan mengikuti mode terang/gelap sistem operasi perangkat. Pilihan tema disimpan di `localStorage` peramban (`kapanmain_theme`).

---

## Teknologi dan Versi

### Lingkungan Server & Infrastruktur
- **Perangkat Host**: MacBook Apple Silicon (ARM64), RAM 16 GB, Oracle VirtualBox 7.2
- **Mesin Virtual (VM)**: `kapanmain-srv` — Ubuntu Server 26.04.1 LTS ARM64 (`aarch64`), 2 vCPU, 4 GB RAM, 40 GB VDI dinamis (LVM), zona waktu `Asia/Makassar`
- **Server Web**: Nginx 1.28
- **Bahasa Pemrograman**: PHP 8.5 (`php8.5-fpm` melalui *Unix socket* `/run/php/php8.5-fpm.sock`)
- **Basis Data**: MySQL 8.4 (mengikat ke `127.0.0.1`, basis data aplikasi `kapanmain` dan basis data pengujian `kapanmain_test`)
- **Manajer Paket & Runtime Frontend**: Composer 2.9, Node.js 22, npm 10 (dipasang pada `~/.local`), Cloudflare Quick Tunnel (`cloudflared-linux-arm64.deb`)

### Kerangka Kerja & Pustaka Aplikasi
- **Backend**: Laravel Framework `^13.17`, Laravel Fortify `^1.37.2`, Laravel Tinker `^3.0`
- **Komponen Reaktif & UI**: Livewire `^4.1`, Livewire Flux `^2.13.1`, Livewire Blaze `^1.0`
- **Frontend & Aset**: Tailwind CSS `^4.0.7` (`@tailwindcss/vite` `^4.1.11`), Vite Plus `1.4.0`
- **Pembayaran**: Midtrans Snap (Sandbox) melalui HTTP client bawaan Laravel, tanpa paket tambahan
- **Pengujian & Kualitas Kode (Mode Pengembangan)**: PHPUnit `^12.5.23`, Larastan `^3.9`, Laravel Pint `^1.27`

---

## Arsitektur Sistem

```text
+-----------------------+
|   Pengguna (Browser)  |
|  Desktop / Smartphone |
+-----------+-----------+
            | HTTPS (*.trycloudflare.com)
            v
+-----------------------+
|    Cloudflare Edge    |
+-----------+-----------+
            | Terowongan Terenkripsi (Outbound dari VM)
            v
+---------------------------------------------------------------+
| VM Ubuntu Server 26.04.1 LTS ARM64 (kapanmain-srv)            |
| IP Host-only: 192.168.56.10/24 | UFW: 22/tcp & 80/tcp LAN     |
|                                                               |
|  +--------------------+      HTTP localhost:80                |
|  |     cloudflared    | -------------------------+            |
|  | (systemd service)  |                          |            |
|  +--------------------+                          v            |
|                                        +-------------------+  |
|  Pengguna LAN (192.168.56.0/24) -----> |    Nginx 1.28     |  |
|        HTTP 192.168.56.10:80           +---------+---------+  |
|                                                  |            |
|                         fastcgi_pass             |            |
|                         unix:/run/php/php8.5-fpm.sock         |
|                                                  v            |
|                                        +-------------------+  |
|  Crontab (www-data) -----------------> | PHP 8.5-FPM & CLI |  |
|  schedule:run (setiap menit)           |    Laravel 13     |  |
|                                        +---------+---------+  |
|                                                  |            |
|                         TCP 127.0.0.1:3306       |            |
|                                                  v            |
|  Cron Backup (/etc/cron.d) ----------> +-------------------+  |
|  mysqldump (02.00 WITA, retensi 7 hr)  |     MySQL 8.4     |  |
|                                        |  db: kapanmain    |  |
|                                        +-------------------+  |
+---------------------------------------------------------------+
```

---

## Struktur Folder Penting

```text
/var/www/kapanmain
├── app/
│   ├── Actions/Fortify/        # Logika pembuatan akun & reset password Fortify
│   ├── Concerns/               # Aturan validasi profil & password
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/          # DashboardController, VenueController, UserController
│   │   │   ├── Customer/       # BookingController, PaymentController, MidtransPaymentController
│   │   │   ├── Owner/          # Dashboard, Venue, Court, Booking, Payment, Report
│   │   │   ├── DashboardRedirectController.php
│   │   │   ├── MidtransNotificationController.php  # Penerima notifikasi Midtrans
│   │   │   └── PublicVenueController.php
│   │   ├── Middleware/
│   │   │   └── EnsureRole.php  # Middleware pemeriksaan peran & status aktif pengguna
│   │   └── Requests/           # Form Request validasi berbahasa Indonesia
│   ├── Livewire/
│   │   └── VenueBooking.php    # Komponen interaktif grid jadwal & kalkulasi booking
│   ├── Models/                 # User, Venue, Court, Booking, BookingSlot, Payment
│   ├── Policies/               # VenuePolicy, CourtPolicy, BookingPolicy, PaymentPolicy
│   └── Services/
│       ├── BookingService.php        # Transaksi pembuatan booking & pelepasan slot
│       ├── BookingExpiryService.php  # Cek Midtrans sebelum booking kedaluwarsa dilepas
│       └── MidtransService.php       # Transaksi Snap, cek status, dan signature Midtrans
├── bootstrap/
│   └── app.php                 # Registrasi alias middleware 'role' & trustProxies
├── config/
│   ├── app.php                 # Konfigurasi zona waktu Asia/Makassar & locale 'id'
│   ├── filesystems.php         # Disk 'local' privat (storage/app/private)
│   └── kapanmain.php           # Parameter bisnis (DP 50%, batas 30 menit, maks 4 jam/30 hari)
├── database/
│   ├── factories/              # Factory model untuk pengujian otomatis
│   ├── migrations/             # Skema tabel users, venues, courts, bookings, booking_slots, payments
│   └── seeders/                # AdminSeeder, DemoSeeder, DatabaseSeeder
├── docs/
│   ├── INSTALASI.md            # Panduan instalasi server dari nol hingga produksi
│   ├── PENGGUNAAN.md           # Panduan penggunaan aplikasi per peran
│   ├── PENGUJIAN.md            # Panduan pengujian otomatis, manual T01–T18, & uji restore
│   ├── SPESIFIKASI.md          # Dokumen spesifikasi teknis KapanMain
│   └── wireframe/              # Berkas acuan wireframe antarmuka
├── public/                     # Document root Nginx (index.php & aset hasil build)
├── resources/
│   ├── css/app.css             # Definisi token CSS 3 tema (Terang, Gelap, Sistem)
│   └── views/                  # Template Blade & komponen Livewire per peran
├── routes/
│   ├── console.php             # Penjadwalan otomatis kedaluwarsa booking (everyMinute)
│   ├── settings.php            # Rute pengaturan profil, tampilan, dan keamanan
│   └── web.php                 # Rute publik, pelanggan, pemilik, dan admin
├── storage/
│   └── app/private/payments/   # Penyimpanan privat berkas bukti pembayaran DP
└── tests/
    ├── Feature/                # Pengujian fitur (Auth, Settings, Role, Tenant, Booking, Payment, Report)
    └── Unit/                   # Pengujian unit
```

---

## Dokumentasi Lengkap

- **[Panduan Instalasi (`docs/INSTALASI.md`)](docs/INSTALASI.md)** — Langkah demi langkah instalasi dari pembuatan VM di VirtualBox, konfigurasi jaringan, pengerasan keamanan (SSH & UFW), pemasangan LEMP stack, konfigurasi aplikasi, mode produksi, Cloudflare Tunnel, pencadangan otomatis, hingga pemecahan masalah.
- **[Panduan Penggunaan (`docs/PENGGUNAAN.md`)](docs/PENGGUNAAN.md)** — Petunjuk penggunaan fitur aplikasi langkah demi langkah untuk pengunjung umum, pelanggan, pemilik lapangan, dan admin platform beserta keterangan warna slot dan *badge* status.
- **[Panduan Pengujian (`docs/PENGUJIAN.md`)](docs/PENGUJIAN.md)** — Cara menjalankan pengujian otomatis (`php artisan test`), rincian cakupan setiap berkas uji, matriks skenario uji manual `T01`–`T18`, simulasi kedaluwarsa otomatis 1 menit, dan prosedur uji pemulihan (*restore*) cadangan basis data.
- **[Spesifikasi Teknis (`docs/SPESIFIKASI.md`)](docs/SPESIFIKASI.md)** — Dokumen acuan spesifikasi bisnis, skema tabel, rute, keamanan, dan aturan tampilan KapanMain.

