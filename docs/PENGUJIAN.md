# Panduan Pengujian KapanMain

Dokumen ini menjelaskan prosedur pelaksanaan pengujian otomatis menggunakan PHPUnit (`php artisan test`), daftar lengkap berkas pengujian di dalam direktori `tests/`, matriks skenario pengujian manual **`T01`–`T18`**, prosedur simulasi kedaluwarsa otomatis 1 menit (`T14`), serta prosedur uji pemulihan (*restore*) cadangan basis data.

---

## 1. Cara Menjalankan Pengujian Otomatis (`php artisan test`)

### 1.1 Ketentuan Lingkungan Pengujian
1. **Basis Data Terpisah (`kapanmain_test`)**:
   Berkas `phpunit.xml` secara eksplisit mengatur `APP_ENV=testing`, `DB_CONNECTION=mysql`, dan `DB_DATABASE=kapanmain_test`. Seluruh pengujian fitur menggunakan *trait* `RefreshDatabase` pada basis data `kapanmain_test`, sehingga data aplikasi utama di basis data `kapanmain` tetap aman dan tidak berubah.
2. **Jalankan pada Mode Pengembangan**:
   Pada mode produksi, perintah `composer install --no-dev` menghapus pustaka pengembangan termasuk `phpunit/phpunit`. Oleh karena itu, pengujian otomatis harus dijalankan saat dependensi pengembangan terpasang (`composer install`).
3. **Wajib Menjalankan `php artisan view:clear` Setelah Pengujian**:
   Saat `php artisan test` dijalankan oleh pengguna `kapan`, proses PHP CLI akan merender berbagai halaman Blade dan menulis berkas kompilasi di `storage/framework/views/` dengan kepemilikan `kapan:www-data`. Agar proses `php8.5-fpm` (yang berjalan sebagai `www-data`) tidak mengalami galat `500 touch(): Utime failed: Operation not permitted` saat aplikasi diakses lewat peramban, selalu jalankan `php artisan view:clear` (dan `sudo -u www-data php artisan view:cache` bila kembali ke mode produksi) setelah pengujian selesai.

### 1.2 Perintah Menjalankan Pengujian Otomatis

1. Masuk ke direktori proyek dan pastikan dependensi pengembangan terpasang:

```bash
cd /var/www/kapanmain
composer install
```

2. Jalankan seluruh rangkaian pengujian otomatis (Unit dan Feature):

```bash
php artisan test
```

3. Untuk menjalankan satu berkas pengujian tertentu atau menyaring metode pengujian tertentu:

```bash
php artisan test tests/Feature/DoubleBookingTest.php
php artisan test --filter=test_uploading_exe_or_image_larger_than_2mb_is_rejected
```

4. Setelah pengujian selesai, bersihkan tembolok tampilan (dan kembalikan ke mode produksi apabila diuji di server produksi):

```bash
php artisan view:clear
```

Jika ingin mengembalikan lingkungan ke mode produksi penuh setelah pengujian:

```bash
composer install --no-dev --optimize-autoloader
php artisan config:cache
php artisan route:cache
sudo -u www-data php artisan view:cache
```

---

## 2. Daftar Berkas Pengujian di Folder `tests/`

Folder `tests/` memuat **25 berkas** (1 kelas dasar `TestCase.php`, 1 berkas pengujian di `tests/Unit/`, dan 23 berkas pengujian di `tests/Feature/` dengan total **132 metode uji** atau **136 kasus**, karena satu metode menguji lima halaman error):

| No | Berkas Pengujian | Jumlah Metode | Cakupan yang Diuji |
|---|---|---:|---|
| 1 | `tests/TestCase.php` | - | Kelas dasar pengujian fitur Laravel yang menyediakan metode bantu `skipUnlessFortifyHas()`. |
| 2 | `tests/Unit/ExampleTest.php` | 1 | Pengujian unit dasar (`test_that_true_is_true`). |
| 3 | `tests/Feature/ExampleTest.php` | 1 | Memastikan halaman beranda publik (`GET /`) berhasil dimuat dengan kode status HTTP `200`. |
| 4 | `tests/Feature/DashboardTest.php` | 2 | Memastikan tamu yang mengakses `/dashboard` diarahkan ke `/login`, dan pengguna terautentikasi diarahkan sesuai perannya. |
| 5 | `tests/Feature/Auth/AuthenticationTest.php` | 7 | Menguji halaman login, autentikasi berhasil, penolakan password salah, penolakan login bagi akun nonaktif (`is_active = false` dengan pesan *"Akun Anda dinonaktifkan. Hubungi admin."*), *rate limiting* setelah 5 kali gagal login berturut-turut (*"Terlalu banyak percobaan login"* — `T10`), pengalihan tantangan 2FA, dan proses *logout*. |
| 6 | `tests/Feature/Auth/RegistrationTest.php` | 4 | Menguji halaman registrasi, pendaftaran sebagai pelanggan (`customer`), pendaftaran sebagai pemilik (`owner`) beserta penyimpanan nomor telepon dan akses ke `/owner/dashboard`, serta penolakan manipulasi input `role = admin` atau `role` kosong. |
| 7 | `tests/Feature/Auth/EmailVerificationTest.php` | 5 | Menguji tampilan halaman verifikasi email, akses halaman bagi pengguna yang belum verifikasi email, verifikasi email dengan URL bertanda tangan sah, dan penolakan *hash* tidak valid. |
| 8 | `tests/Feature/Auth/PasswordConfirmationTest.php` | 1 | Menguji pemuatan halaman konfirmasi password (`/user/confirm-password`). |
| 9 | `tests/Feature/Auth/PasswordResetTest.php` | 4 | Menguji halaman lupa password (`/forgot-password`), pengiriman notifikasi reset password, halaman formulir reset password, dan penyimpanan password baru dengan token sah. |
| 10 | `tests/Feature/Auth/TwoFactorChallengeTest.php` | 2 | Menguji pengalihan tamu ke halaman login dan pemuatan halaman tantangan autentikasi dua faktor (`/two-factor-challenge`). |
| 11 | `tests/Feature/Settings/ProfileUpdateTest.php` | 9 | Menguji halaman pengaturan profil (`/settings/profile`), pembaruan nama dan email, penghapusan akun dengan password konfirmasi yang benar, serta penolakan hapus akun jika password salah atau akun masih memiliki venue atau riwayat booking. Akun admin tidak dapat dihapus dan tidak melihat bagian **Hapus akun**. |
| 12 | `tests/Feature/Settings/SecurityTest.php` | 7 | Menguji halaman keamanan (`/settings/security`) berbahasa Indonesia (bagian *Perbarui password* dan *Autentikasi dua faktor*), kunci sandi (*passkey*) yang disembunyikan, kewajiban konfirmasi password, serta pembaruan password akun. |
| 13 | `tests/Feature/RoleAccessTest.php` | 7 | Menguji middleware `role` (`EnsureRole`): pelanggan mendapat `403` di dasbor pemilik/admin, pemilik mendapat `403` di dasbor admin, pemilik dan admin mendapat `403` di `/my-bookings`, tamu diarahkan ke `/login`, pengalihan `/dashboard` per peran, serta penolakan `403` bagi pengguna `is_active = false`. |
| 14 | `tests/Feature/TenantIsolationTest.php` | 6 | Menguji isolasi *multi-tenant* dan CRUD lapangan (`T01`–`T05`, `T09`): pemilik A mendapat `403` saat mengakses/mengubah/menghapus lapangan atau venue milik pemilik B (`T09`); pembuatan venue baru otomatis berstatus `pending` dengan *slug* unik; siklus penuh tambah (`T01`), lihat (`T02`), ubah (`T03`), dan *soft delete* lapangan; penolakan hapus lapangan yang masih memiliki booking aktif (`T04`); serta penolakan harga `-5`, `"abc"`, dan kosong (`T05`). |
| 15 | `tests/Feature/AdminManagementTest.php` | 5 | Menguji manajemen admin: verifikasi venue (`pending` → `active` → `inactive`) dan filter status venue; penolakan `403` saat pemilik membuka `/admin/venues` (`T08`); penonaktifan akun pengguna sehingga tidak dapat login; pencegahan admin menonaktifkan akunnya sendiri; serta akurasi data pada dasbor admin. |
| 16 | `tests/Feature/PublicVenueScheduleTest.php` | 5 | Menguji katalog dan jadwal publik: hanya menampilkan venue `active` dan menyembunyikan venue `pending`/`inactive`; filter kota dan jenis olahraga; pengembalian `404` untuk detail venue nonaktif/`pending`; penandaan status sel `terisi` (`is_active = 1`) dan `kosong` (`is_active = NULL`) pada grid jadwal; serta kalkulasi total harga dan DP 50% pada komponen Livewire `VenueBooking`. |
| 17 | `tests/Feature/BookingManagementTest.php` | 6 | Menguji pembuatan booking melalui komponen Livewire maupun `POST /bookings`; penolakan durasi 5 jam dan tanggal lampau (`T05`); proteksi `403` antar-pelanggan saat melihat/membatalkan booking orang lain; pembatalan booking yang mengubah status ke `dibatalkan` dan melepas slot (`is_active = NULL`); serta hak pemilik melihat dan membatalkan booking di venue miliknya (dan `403` untuk pemilik venue lain); serta daftar booking berupa kartu di ponsel dan tabel di desktop. |
| 18 | `tests/Feature/DoubleBookingTest.php` | 5 | Menguji `BookingService` secara mendalam (`T07`): penolakan *double booking* pada lapangan, tanggal, dan jam yang beririsan; pemesanan ulang pada slot yang telah dilepas (`is_active = NULL`); penolakan durasi > 4 jam, tanggal lampau, jam di luar operasional, lapangan nonaktif, dan venue `pending`; pembulatan DP 50% ke atas (`ceil`) dan penetapan `expires_at`; serta keberhasilan pemesanan jam sama pada lapangan berbeda. |
| 19 | `tests/Feature/PaymentVerificationTest.php` | 6 | Menguji alur pembayaran DP (`T06`, `T14`): pengunggahan bukti DP valid (JPG/PNG/PDF) yang mengubah status menjadi `menunggu_verifikasi`; penolakan berkas `.exe` dan gambar > 2 MB (`T06`); penolakan unggah setelah melewati `expires_at`; proteksi `403` akses berkas bukti privat dari pelanggan/pemilik lain; alur penolakan bukti DP (perpanjangan `expires_at` 30 menit), unggah ulang, verifikasi DP (`terkonfirmasi`), dan penandaan `selesai` setelah jadwal lewat; serta kedaluwarsa otomatis saat detail booking dibuka melewati `expires_at`. |
| 20 | `tests/Feature/OwnerDashboardAndReportTest.php` | 6 | Menguji akurasi metrik dasbor pemilik dan isolasi dari data pemilik lain; pemisahan **DP diterima** dan **Nilai booking**; filter rentang tanggal laporan dan rincian per lapangan; penolakan tanggal akhir sebelum tanggal awal; ekspor CSV berformat UTF-8 BOM yang hanya memuat transaksi milik pemilik pada periode terpilih; serta penolakan `403` saat pelanggan membuka `/owner/reports` (`T08`). |
| 21 | `tests/Feature/MidtransPaymentTest.php` | 34 | Menguji pembayaran Midtrans dengan `Http::fake` (`T15`–`T18`): nominal, sisa waktu, dan alamat notifikasi yang dikirim; pemakaian ulang transaksi pending; `403` untuk pengguna lain; signature palsu, kunci kosong, dan nominal tidak cocok; `settlement`/`capture`; notifikasi berulang; booking tertutup yang tidak hidup lagi dan keterangan pengembalian dana; kegagalan Midtrans tanpa galat 500; pengulangan satu kali saat koneksi gagal dan balasan `404` yang tidak diulang; peringatan kuning saat pembayaran belum diterima; tombol **Cek status pembayaran** yang hanya memeriksa satu kali; serta sinkronisasi saat halaman dibuka dan oleh *scheduler*. |
| 22 | `tests/Feature/PaymentsMigrationTest.php` | 1 | Memastikan migrasi kolom Midtrans dapat di-*rollback* dan dijalankan lagi tanpa mengubah baris pembayaran lama. |
| 23 | `tests/Feature/ScheduleGridTest.php` | 3 | Menguji penentuan jam kosong pertama pada grid pelanggan (termasuk saat tanggal diganti) dan grid pemilik. |
| 24 | `tests/Feature/ErrorPageTest.php` | 2 | Memastikan halaman error `403`, `404`, `419`, `500`, dan `503` berbahasa Indonesia, tidak memakai database, dan tidak membocorkan pesan galat. |
| 25 | `tests/Feature/BookingAutoCloseTest.php` | 3 | Menguji penutupan otomatis booking `menunggu_verifikasi` setelah jam bermain selesai, termasuk booking yang berakhir pukul 24.00. |

---

## 3. Tabel Skenario Pengujian Manual (`T01`–`T18`)

Tabel berikut merinci langkah pelaksanaan dan hasil yang diharapkan untuk kedelapan belas kasus uji manual sesuai spesifikasi teknis di `docs/SPESIFIKASI.md`:

| Kode | Aspek yang Diuji | Langkah Pengujian | Hasil yang Diharapkan |
|---|---|---|---|
| **T01** | CRUD Lapangan — Tambah (*Create*) | 1. Masuk sebagai pemilik (`owner1@kapanmain.test`).<br>2. Buka menu **Lapangan** (`/owner/venues`), klik **Kelola lapangan** pada venue.<br>3. Pada formulir **Tambah lapangan**, isi Nama: `Lapangan Futsal Uji`, Jenis olahraga: `Futsal`, Harga sewa per jam: `150000`, Status: `Aktif (bisa dipesan)`.<br>4. Klik **Simpan lapangan**. | Halaman memuat ulang dengan notifikasi hijau *"Lapangan berhasil ditambahkan."* dan `Lapangan Futsal Uji` tampil di tabel **Daftar lapangan** dengan harga `Rp 150.000` dan status `Aktif`. |
| **T02** | CRUD Lapangan — Lihat (*Read*) | 1. Sebagai pemilik, amati tabel **Daftar lapangan** pada halaman `/owner/venues/{venue}/courts`.<br>2. Buka halaman publik detail venue (`/venues/borneo-sport-center`) dan amati daftar baris lapangan pada grid jadwal. | Tabel pemilik dan grid jadwal publik menampilkan nama lapangan, jenis olahraga (`Futsal`), dan harga `Rp 150.000/jam` secara konsisten. |
| **T03** | CRUD Lapangan — Ubah (*Update*) | 1. Pada halaman kelola lapangan pemilik, klik tombol **Ubah** pada `Lapangan Futsal Uji`.<br>2. Pada formulir **Ubah lapangan**, ganti Nama menjadi `Lapangan Futsal VIP`, Harga menjadi `175000`, lalu klik **Simpan perubahan**. | Muncul notifikasi *"Data lapangan berhasil diperbarui."* dan baris tabel menampilkan nama baru `Lapangan Futsal VIP` serta harga `Rp 175.000`. |
| **T04** | CRUD Lapangan — Hapus (*Delete*) & Proteksi Booking Aktif | 1. Coba hapus lapangan yang masih memiliki booking berstatus `menunggu_pembayaran`, `menunggu_verifikasi`, atau `terkonfirmasi` dengan mengeklik **Hapus** → **Ya, hapus**.<br>2. Coba hapus `Lapangan Futsal VIP` yang belum memiliki booking aktif dengan mengeklik **Hapus** → **Ya, hapus**. | 1. Penghapusan lapangan yang memiliki booking aktif **ditolak** dengan pesan galat merah *"Lapangan tidak dapat dihapus karena masih memiliki booking berstatus menunggu pembayaran, menunggu verifikasi, atau terkonfirmasi."*<br>2. Lapangan tanpa booking aktif berhasil dihapus (*soft delete*) dengan pesan *"Lapangan berhasil dihapus."* |
| **T05** | Validasi Input Formulir | 1. Pada form tambah lapangan pemilik, coba kirim Harga: `-5`, lalu `"abc"`, lalu dikosongkan (`""`).<br>2. Pada halaman registrasi (`/register`), masukkan Email tanpa karakter `@` (mis. `userkapanmain.test`).<br>3. Pada pemesanan pelanggan, coba kirim durasi `5` jam dan tanggal kemarin (lampau). | Seluruh input tidak valid **ditolak** oleh validasi server maupun peramban dengan pesan galat berbahasa Indonesia yang jelas, dan tidak ada data tidak valid yang tersimpan ke basis data. |
| **T06** | Validasi Unggah Bukti Pembayaran DP | 1. Masuk sebagai pelanggan (`customer1@kapanmain.test`) dan buka detail booking yang berstatus `Menunggu pembayaran`.<br>2. Coba unggah berkas berekstensi `.exe` (atau `.sh`/`.php`).<br>3. Coba unggah berkas gambar `.png`/`.jpg` berukuran lebih dari `2 MB` (mis. `3 MB`). | Kedua unggahan **ditolak** oleh validasi Form Request Laravel (tanpa galat 413 dari Nginx), menampilkan pesan galat berbahasa Indonesia bahwa berkas harus berformat `jpg, jpeg, png, pdf` dengan ukuran maksimal `2 MB` (`2048 KB`), dan status booking tetap `Menunggu pembayaran`. |
| **T07** | Pencegahan *Double Booking* | 1. Buka dua sesi peramban berbeda (Sesi A sebagai `customer1@kapanmain.test`, Sesi B sebagai `customer2@kapanmain.test`).<br>2. Buka venue dan tanggal yang sama pada kedua sesi, lalu pilih lapangan dan slot jam yang sama (mis. `Lapangan Futsal A` jam `19.00–21.00`).<br>3. Klik tombol **Booking Sekarang** pada kedua sesi secara hampir bersamaan. | **Hanya satu pelanggan** yang berhasil membuat booking dan diarahkan ke halaman detail booking. Pelanggan kedua **ditolak** oleh batasan `UNIQUE (court_id, slot_date, slot_hour, is_active)` dengan pesan *"Maaf, sebagian jam yang dipilih baru saja dipesan orang lain."* |
| **T08** | Otorisasi Berbasis Peran (RBAC) | 1. Masuk sebagai pelanggan (`customer1@kapanmain.test`), lalu ketik URL `/owner/reports` di bilah alamat peramban.<br>2. Masuk sebagai pemilik (`owner1@kapanmain.test`), lalu ketik URL `/admin/venues` di bilah alamat peramban. | Kedua permintaan langsung ditolak oleh middleware `role` dengan respons **HTTP `403 Forbidden`**. |
| **T09** | Isolasi *Multi-Tenant* (Pencegahan IDOR) | 1. Masuk sebagai Pemilik A (`owner1@kapanmain.test` — pemilik venue ID 1).<br>2. Ketahui ID lapangan milik Pemilik B (`owner2@kapanmain.test`, mis. lapangan ID 4 di Banua Arena Sport).<br>3. Akses URL `/owner/courts/4/edit` atau kirim permintaan ubah/hapus ke `/owner/courts/4`. | Sistem menolak akses dengan **HTTP `403 Forbidden`** (atau `404` pada *scoped query* relasi), dan data lapangan milik Pemilik B sama sekali tidak berubah. |
| **T10** | Pembatasan Percobaan Login (*Rate Limiting*) | 1. Buka halaman `/login`.<br>2. Masukkan email yang terdaftar dan password yang salah sebanyak **6 kali** berturut-turut dalam waktu kurang dari 1 menit. | Percobaan ke-1 s.d. ke-5 menampilkan pesan kredensial tidak cocok; pada percobaan ke-6 akun dikunci sementara oleh *throttle* dengan pesan *"Terlalu banyak percobaan login. Silakan coba lagi dalam ... detik."* |
| **T11** | Status Migrasi Basis Data | Jalankan perintah `php artisan migrate:status` di terminal server `/var/www/kapanmain`. | Seluruh berkas migrasi (`users`, `cache`, `jobs`, `two_factor`, `passkeys`, `add_role_to_users`, `venues`, `courts`, `bookings`, `booking_slots`, `payments`) tampil berstatus **`Ran`**. |
| **T12** | Persistensi Layanan dan Data Setelah *Reboot* | 1. Catat jumlah booking dan pengguna saat ini.<br>2. Jalankan `sudo reboot` pada VM `kapanmain-srv`.<br>3. Setelah VM menyala kembali, periksa status layanan `nginx`, `php8.5-fpm`, `mysql`, `cloudflared-quick`, dan buka aplikasi di peramban. | Seluruh layanan otomatis berjalan (`active (running)`), IP `192.168.56.10` tetap terpasang, aplikasi langsung dapat diakses, dan seluruh data di basis data tetap utuh. |
| **T13** | Aksesibilitas URL Publik HTTPS | 1. Jalankan perintah `kapanmain-url` di terminal VM untuk mendapatkan URL `https://*.trycloudflare.com`.<br>2. Buka URL tersebut menggunakan peramban dari perangkat luar (mis. ponsel dengan jaringan data seluler). | Aplikasi KapanMain berhasil terbuka melalui protokol **HTTPS** dengan sertifikat TLS valid dari Cloudflare, aset CSS/JS termuat rapi, dan fitur berjalan normal. |
| **T14** | Kedaluwarsa Otomatis Booking | Buat booking baru sebagai pelanggan tanpa mengunggah bukti DP hingga melewati batas waktu `expires_at`, lalu tunggu eksekusi *scheduler* cron (1 menit). | Status booking otomatis berubah dari `menunggu_pembayaran` menjadi `kedaluwarsa`, dan nilai `is_active` pada `booking_slots` berubah menjadi `NULL` sehingga slot jadwal kembali berstatus `Kosong` di grid publik. |
| **T15** | Pembayaran DP Lewat Midtrans (Sandbox) | 1. Buka aplikasi lewat URL HTTPS dari `kapanmain-url` dan masuk sebagai pelanggan.<br>2. Buat booking, lalu klik **Bayar DP dengan Midtrans** di halaman detail.<br>3. Pastikan nominal di halaman Midtrans sama dengan DP, pilih metode bayar, lalu selesaikan pembayaran dengan [simulator Midtrans](https://simulator.sandbox.midtrans.com). | Booking berubah menjadi **Terkonfirmasi** tanpa verifikasi pemilik. Riwayat pembayaran menampilkan metode, waktu bayar, dan status **Terverifikasi**. |
| **T16** | Signature Notifikasi Palsu | Kirim notifikasi dengan signature sembarang (lihat bagian 6). | Dibalas **HTTP `403`**, status pembayaran dan booking tidak berubah. |
| **T17** | Notifikasi Ganda | Setelah `T15` berhasil, salin isi notifikasinya dari dashboard Midtrans dan kirim sekali lagi (lihat bagian 6). | Dibalas **HTTP `200`**. Tetap ada satu pembayaran **Terverifikasi** dengan waktu bayar yang sama, dan status booking tidak berubah. |
| **T18** | Transaksi Midtrans Tidak Dibayar | 1. Atur `PAYMENT_WINDOW_MINUTES` sementara seperti pada bagian 4 (gunakan `2` atau lebih agar tombol bayar dapat dipakai).<br>2. Buat booking, klik **Bayar DP dengan Midtrans**, lalu tinggalkan halaman bayar sampai batas waktu lewat. | Booking menjadi **Kedaluwarsa**, pembayaran Midtrans berstatus **Kedaluwarsa**, dan slot kembali **Kosong**. |

---

## 4. Prosedur Uji `T14` dengan `PAYMENT_WINDOW_MINUTES=1`

Agar pengujian skenario **`T14`** (kedaluwarsa otomatis oleh *scheduler*) tidak perlu menunggu selama 30 menit, Anda dapat mengubah batas waktu pembayaran sementara menjadi **1 menit**, menguji pelepasan slot otomatis, lalu mengembalikannya ke **30 menit**:

1. Ubah nilai `PAYMENT_WINDOW_MINUTES` di `/var/www/kapanmain/.env` menjadi `1`, lalu perbarui tembolok konfigurasi:

```bash
cd /var/www/kapanmain
sed -i 's/^PAYMENT_WINDOW_MINUTES=.*/PAYMENT_WINDOW_MINUTES=1/' .env
php artisan config:cache
```

2. Pastikan nilai konfigurasi aktif sudah berubah menjadi `1`:

```bash
php artisan tinker --execute="dump(config('kapanmain.payment_window_minutes'));"
```

3. Masuk ke aplikasi sebagai pelanggan (`customer1@kapanmain.test`), pilih salah satu slot kosong pada venue aktif, lalu klik **Booking Sekarang**:
   - Pada halaman **Detail booking**, perhatikan hitung mundur **Sisa waktu** dimulai dari `01:00` (1 menit).
   - Biarkan halaman tersebut tanpa mengunggah bukti pembayaran DP selama lebih dari 1 menit.
4. Setelah 1 menit berlalu:
   - Hitung mundur di layar mencapai `00:00`, menampilkan pesan *"Waktu pembayaran habis, booking kedaluwarsa"*, dan memuat ulang halaman secara otomatis.
   - Crontab `www-data` (`* * * * * php artisan schedule:run`) atau pemeriksaan saat halaman dibuka memanggil `BookingService::release($booking, 'kedaluwarsa')`.
   - Badge status booking berubah menjadi **Kedaluwarsa** dan slot jam terkait di halaman detail venue kembali berwarna hijau (**Kosong**).
5. Verifikasi langsung di basis data bahwa status telah menjadi `kedaluwarsa` dan `booking_slots.is_active` bernilai `NULL`:

```bash
php artisan tinker --execute="\$b = \App\Models\Booking::latest('id')->first(); dump(\$b->code, \$b->status, \$b->slots->pluck('is_active'));"
```

6. **Kembalikan `PAYMENT_WINDOW_MINUTES` ke `30`** dan segarkan kembali tembolok konfigurasi:

```bash
cd /var/www/kapanmain
sed -i 's/^PAYMENT_WINDOW_MINUTES=.*/PAYMENT_WINDOW_MINUTES=30/' .env
php artisan config:cache
php artisan tinker --execute="dump(config('kapanmain.payment_window_minutes'));"
```

---

## 5. Prosedur Uji Restore Backup ke Database `kapanmain_restore_test`

Untuk memastikan arsip cadangan harian di `/var/backups/kapanmain/` valid dan dapat dipulihkan kapan saja tanpa mengganggu basis data produksi `kapanmain`, ikuti langkah-langkah berikut:

1. Jalankan skrip pencadangan untuk memastikan berkas cadangan terbaru hari ini tersedia:

```bash
sudo /usr/local/bin/kapanmain-backup.sh
sudo ls -lh /var/backups/kapanmain/
```

2. Buat basis data uji pemulihan bernama `kapanmain_restore_test`:

```bash
sudo mysql -e "DROP DATABASE IF EXISTS kapanmain_restore_test; CREATE DATABASE kapanmain_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

3. Ekstrak berkas `.sql.gz` terbaru dan impor langsung ke basis data `kapanmain_restore_test`:

```bash
sudo bash -c "gunzip -c /var/backups/kapanmain/kapanmain-$(date +%F).sql.gz | mysql kapanmain_restore_test"
```

4. Bandingkan jumlah baris tabel utama antara basis data asli (`kapanmain`) dan basis data hasil pemulihan (`kapanmain_restore_test`):

```bash
sudo mysql -e "
SELECT 'kapanmain' AS db,
  (SELECT COUNT(*) FROM kapanmain.users) AS users,
  (SELECT COUNT(*) FROM kapanmain.venues) AS venues,
  (SELECT COUNT(*) FROM kapanmain.courts) AS courts,
  (SELECT COUNT(*) FROM kapanmain.bookings) AS bookings,
  (SELECT COUNT(*) FROM kapanmain.booking_slots) AS slots,
  (SELECT COUNT(*) FROM kapanmain.payments) AS payments
UNION ALL
SELECT 'kapanmain_restore_test' AS db,
  (SELECT COUNT(*) FROM kapanmain_restore_test.users),
  (SELECT COUNT(*) FROM kapanmain_restore_test.venues),
  (SELECT COUNT(*) FROM kapanmain_restore_test.courts),
  (SELECT COUNT(*) FROM kapanmain_restore_test.bookings),
  (SELECT COUNT(*) FROM kapanmain_restore_test.booking_slots),
  (SELECT COUNT(*) FROM kapanmain_restore_test.payments);
"
```

Pastikan angka pada seluruh kolom (`users`, `venues`, `courts`, `bookings`, `slots`, `payments`) di kedua baris identik.

5. Setelah verifikasi selesai, hapus kembali basis data sementara `kapanmain_restore_test`:

```bash
sudo mysql -e "DROP DATABASE kapanmain_restore_test;"
```

---

## 6. Prosedur Uji `T16` dan `T17` (Notifikasi Midtrans)

### `T16`: signature palsu
Kirim notifikasi palsu ke aplikasi:

```bash
curl -s -o /dev/null -w '%{http_code}\n' -X POST http://192.168.56.10/midtrans/notification -H 'Content-Type: application/json' -d '{"order_id":"KM-PALSU","status_code":"200","gross_amount":"1000.00","transaction_status":"settlement","signature_key":"palsu"}'
```

Keluaran harus `403`.

### `T17`: notifikasi ganda
1. Di dashboard Midtrans (Sandbox), buka **Settings > Configuration > See History**, pilih notifikasi HTTP milik transaksi `T15`, lalu salin isi JSON-nya ke berkas `/tmp/notifikasi.json` di VM.
2. Kirim isi itu sekali lagi ke aplikasi:

```bash
curl -s -o /dev/null -w '%{http_code}\n' -X POST http://192.168.56.10/midtrans/notification -H 'Content-Type: application/json' -d @/tmp/notifikasi.json
```

Keluaran harus `200`, dan halaman detail booking tidak berubah.
