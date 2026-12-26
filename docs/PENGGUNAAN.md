# Panduan Penggunaan KapanMain

Dokumen ini berisi panduan langkah demi langkah penggunaan aplikasi **KapanMain** sesuai dengan fitur, rute, dan halaman yang tersedia untuk setiap peran pengguna.

---

## Navigasi Utama Berdasarkan Peran

Bilah navigasi atas (*navbar*) selalu tampil di seluruh halaman dengan susunan:
- **Sisi Kiri**: Logo teks **KapanMain** (pada layar ponsel dilengkapi tombol ikon menu di sebelah kiri logo).
- **Bagian Tengah**:
  - **Tamu (Belum Masuk)**: Mengakses langsung halaman beranda **Cari Lapangan** (`/`).
  - **Pelanggan (`customer`)**: **Cari Lapangan** (`/`), **Booking Saya** (`/my-bookings`).
  - **Pemilik Lapangan (`owner`)**: **Dasbor** (`/owner/dashboard`), **Lapangan** (`/owner/venues`), **Booking** (`/owner/bookings`), **Laporan** (`/owner/reports`).
  - **Admin Platform (`admin`)**: **Dasbor** (`/admin/dashboard`), **Verifikasi Venue** (`/admin/venues`), **Pengguna** (`/admin/users`).
- **Sisi Kanan**: Tombol pemutar tema (**Terang** / **Gelap** / **Sistem**), diikuti tombol **Masuk** dan **Daftar** (untuk tamu) atau menu tarik-turun (*dropdown*) nama pengguna yang memuat **Profil** dan **Keluar**.

---

## 1. Panduan Umum (Semua Pengguna)

### 1.1 Mendaftar Akun Baru (`/register`)
1. Klik tombol **Daftar** di pojok kanan atas bilah navigasi, atau klik tautan **Daftar akun baru** di bagian bawah kartu login.
2. Isi formulir pendaftaran pada kartu di tengah layar:
   - **Nama**: Nama lengkap Anda.
   - **Email**: Alamat email aktif dan belum pernah terdaftar.
   - **Nomor telepon (opsional)**: Nomor telepon atau WhatsApp (contoh: `081251000001`).
   - **Daftar sebagai**: Pilih peran akun Anda:
     - **Pelanggan** (`customer`) — untuk mencari jadwal dan memesan lapangan.
     - **Pemilik Lapangan** (`owner`) — untuk mendaftarkan dan mengelola venue olahraga.
   - **Password** dan **Konfirmasi password**: Minimal 8 karakter.
3. Klik tombol **Daftar**.
4. Sistem otomatis memasukkan Anda ke aplikasi dan mengarahkan ke halaman utama sesuai peran (**Cari Lapangan** untuk pelanggan, **Dasbor Pemilik** untuk pemilik lapangan).

### 1.2 Masuk ke Akun (`/login`)
1. Klik tombol **Masuk** di pojok kanan atas.
2. Masukkan **Email** dan **Password** Anda.
3. Centang kotak **Ingat saya** apabila ingin mempertahankan sesi login lebih lama.
4. Klik tombol **Masuk**.
5. **Ketentuan Keamanan Login**:
   - Percobaan login dibatasi maksimal **5 kali gagal per menit**. Pada percobaan ke-6 yang gagal, sistem mengunci sementara percobaan login dan menampilkan pesan *"Terlalu banyak percobaan login. Silakan coba lagi dalam ... detik."*
   - Jika akun telah dinonaktifkan oleh admin (`is_active = false`), login akan ditolak dengan pesan *"Akun Anda dinonaktifkan. Hubungi admin."*

### 1.3 Lupa Password (`/forgot-password`)
1. Pada halaman **Masuk** (`/login`), klik tautan **Lupa password?** di sisi kiri bawah formulir.
2. Masukkan alamat **Email** akun Anda, lalu klik tombol **Kirim tautan reset**.
3. Pada lingkungan dengan konfigurasi `MAIL_MAILER=log`, tautan pengaturan ulang password dicatat di berkas `/var/www/kapanmain/storage/logs/laravel.log`.
4. Buka tautan reset password tersebut (`/reset-password/{token}`), masukkan password baru beserta konfirmasinya, lalu simpan untuk kembali masuk.

### 1.4 Mengganti Tema Tampilan (Terang, Gelap, Sistem)
KapanMain memiliki tiga tema tampilan: **Terang** (bawaan, bilah atas *navy*), **Gelap** (bilah atas dan latar gelap, aksen biru), dan **Sistem** (tema merah khas KapanMain di mana seluruh aksen *navy* dan biru diganti menjadi merah).
- **Cara Cepat (Di Semua Halaman)**: Klik tombol ikon tema di sebelah kanan bilah navigasi atas (tersedia juga di halaman login, registrasi, dan lupa password). Setiap klik akan memutar tema secara berurutan: **Terang → Gelap → Sistem**.
- **Melalui Halaman Pengaturan**:
  1. Klik nama Anda di kanan atas bilah navigasi, lalu pilih **Profil**.
  2. Pada menu samping pengaturan, klik **Tampilan** (`/settings/appearance`).
  3. Pilih salah satu opsi pada pemilih bersegmen: **Terang**, **Gelap**, atau **Sistem**. Pilihan otomatis tersimpan di peramban.

### 1.5 Mengelola Profil dan Keamanan Akun (`/settings/profile` & `/settings/security`)
1. Klik nama Anda di pojok kanan atas, lalu pilih **Profil** (`/settings/profile`).
2. **Memperbarui Profil**:
   - Ubah **Nama lengkap**, **Email**, atau **Nomor telepon (opsional)**.
   - Klik tombol **Simpan perubahan** hingga muncul notifikasi *"Profil berhasil diperbarui."*
   - Di bagian bawah halaman **Profil**, Anda juga dapat menghapus akun secara permanen melalui bagian **Hapus akun** dengan memasukkan password konfirmasi. Akun yang masih memiliki venue atau riwayat booking tidak dapat dihapus; hubungi admin bila ingin menonaktifkannya. Bagian ini tidak tampil untuk akun admin karena akun admin tidak dapat dihapus.
3. **Mengubah Password dan 2FA**:
   - Klik tab **Keamanan** (`/settings/security`) pada menu pengaturan (masukkan password Anda terlebih dahulu jika diminta konfirmasi).
   - Pada bagian **Perbarui password**, isi **Password saat ini**, **Password baru**, dan **Konfirmasi password**, lalu klik **Simpan**.
   - Pada bagian **Autentikasi dua faktor**, klik **Aktifkan 2FA** untuk mengamankan akun dengan aplikasi autentikator, atau **Nonaktifkan 2FA** jika ingin mematikannya.

---

## 2. Panduan Pelanggan (`customer`)

### 2.1 Mencari Venue dan Lapangan (`/`)
1. Buka menu **Cari Lapangan** (`/`).
2. Gunakan panel filter di bagian atas halaman:
   - **Kota**: Pilih kota tertentu (misalnya `Banjarmasin`) atau biarkan **Semua kota**.
   - **Jenis olahraga**: Pilih **Futsal**, **Badminton**, **Mini soccer**, atau **Semua jenis olahraga**.
   - Klik tombol **Cari** untuk menyaring daftar venue, atau klik **Reset** untuk menampilkan kembali seluruh venue aktif.
3. Setiap kartu venue menampilkan kota, jam operasional (`08.00–23.00`), nama dan alamat venue, daftar *badge* jenis lapangan yang tersedia, informasi **Harga mulai dari** (`Rp ... / jam`), serta tombol **Lihat jadwal**.
4. Klik nama venue atau tombol **Lihat jadwal** untuk membuka halaman jadwal venue tersebut.

### 2.2 Membaca Warna Sel pada Grid Slot Jadwal (`/venues/{slug}`)
Pada halaman detail venue (`/venues/{slug}`), bagian kiri menampilkan pilihan **Pilih tanggal bermain** (hari ini hingga 30 hari ke depan) beserta tabel grid ketersediaan per lapangan dan jam operasional. Grid otomatis bergeser ke jam kosong pertama saat dibuka dan saat tanggal diganti. Geser ke samping untuk melihat jam lain; nama lapangan tetap terlihat.

Berikut arti warna setiap sel slot pada grid jadwal:

| Status Sel | Label di Sel | Warna Tampilan (Terang & Sistem / Gelap) | Arti dan Interaksi |
|---|---|---|---|
| **Kosong** (`kosong`) | `Kosong` | Latar hijau muda `#DCFCE7`, teks hijau `#166534`, garis hijau `#16A34A` (Gelap: latar `#0F2E1D`, teks `#86EFAC`, garis `#1F6B3F`) | Slot jadwal masih tersedia. **Dapat diklik** untuk memilih jam mulai bermain. |
| **Dipilih** (`dipilih`) | `Dipilih` | Terang: biru `#1D4ED8`<br>Gelap: biru `#2563EB`<br>Sistem: merah `#DC2626`<br>(Teks putih `#FFFFFF`) | Slot jam yang sedang Anda pilih berdasarkan jam mulai dan durasi bermain (1–4 jam). |
| **Terisi** (`terisi`) | `Terisi` | Latar abu-abu *slate* `#E2E8F0`, teks `#334155`, garis `#64748B` (Gelap: latar `#232A37`, teks `#94A3B8`) | Slot sudah dipesan oleh pengguna lain (`is_active = 1`). **Tidak dapat diklik**. |
| **Jam lewat** (`lewat`) | `Lewat` | Latar abu-abu pudar `#F8FAFC`, teks `#475569`, opasitas `50%` (Gelap: tanpa latar, teks `#64748B`) | Jam bermain pada hari ini yang sudah terlewat dari waktu sekarang. **Tidak dapat diklik**. |

### 2.3 Membuat Pemesanan (Booking)
1. Pada halaman detail venue (`/venues/{slug}`), pilih tanggal bermain melalui daftar pilih **Pilih tanggal bermain**.
2. Klik salah satu sel berstatus **Kosong** (berwarna hijau) pada baris lapangan dan kolom jam mulai yang Anda inginkan.
3. Perhatikan panel **Ringkasan pemesanan** di sebelah kanan:
   - Pilih **Durasi bermain (1–4 jam)** dengan mengeklik tombol **1 jam**, **2 jam**, **3 jam**, atau **4 jam**. (Apabila penambahan durasi menabrak slot yang sudah **Terisi** atau melewati jam tutup venue, tombol durasi tersebut otomatis dinonaktifkan).
   - Sistem langsung menampilkan rincian **Venue**, **Tanggal**, **Lapangan**, **Jam bermain**, **Harga per jam**, **Total harga**, dan nominal **DP (50%)**.
4. Klik tombol **Booking Sekarang**.
   - Jika Anda belum masuk (*guest*), Anda akan diarahkan ke halaman **Masuk** (`/login`).
   - Jika Anda masuk sebagai Pemilik atau Admin, panel akan menampilkan pesan *"Masuk sebagai pelanggan untuk memesan"* dan tombol dinonaktifkan.
   - Jika Anda masuk sebagai **Pelanggan**, pemesanan langsung disimpan dengan kode unik `KM-XXXXXXXX` dan Anda diarahkan ke halaman **Detail booking** (`/my-bookings/{booking}`).

### 2.4 Membayar DP (`/my-bookings/{booking}`)
Sesaat setelah pemesanan dibuat, status booking adalah **Menunggu pembayaran**. Di bagian atas halaman **Detail booking**, terdapat kartu beraksen merah **Batas waktu pembayaran uang muka (DP)** yang menampilkan nominal DP yang wajib dibayar, jam batas akhir pembayaran, dan penunjuk **Sisa waktu** hitung mundur (`30:00` menit).

**Pilihan utama: Midtrans**
1. Pada kartu **Bayar DP lewat Midtrans**, klik **Bayar DP dengan Midtrans**. Anda diarahkan ke halaman bayar Midtrans dengan nominal DP yang sudah terisi.
2. Pilih metode bayar dan selesaikan pembayaran sebelum batas waktu. Jika halaman bayar tertutup, klik tombol yang sama; transaksi sebelumnya dibuka lagi selama masih berlaku.
3. Setelah pembayaran diterima, status booking langsung menjadi **Terkonfirmasi** tanpa menunggu verifikasi pemilik. Jika belum berubah, klik **Cek status pembayaran**. Bila pembayaran memang belum masuk, muncul peringatan kuning *"Pembayaran Midtrans belum diterima."*
4. Selama aplikasi memakai mode Sandbox, kartu ini menampilkan *"Mode uji coba, tidak memakai uang asli"*.
5. Tombol bayar tidak dapat dipakai bila sisa waktu kurang dari 1 menit. Bila Midtrans sedang bermasalah, gunakan pembayaran manual di bawah.
6. Bila pembayaran baru masuk setelah booking **Kedaluwarsa** atau **Dibatalkan**, booking tidak aktif lagi dan muncul keterangan **Perlu pengembalian dana**. Hubungi venue untuk pengembaliannya.

**Pilihan kedua: pembayaran manual**
1. Transfer DP sesuai nominal yang tertera.
2. Pada kartu **Pembayaran manual** di kolom sebelah kanan:
   - Pilih **Metode pembayaran**: **Transfer bank** atau **E-wallet**.
   - Pilih berkas bukti transfer pada isian **Berkas bukti pembayaran (JPG, PNG, PDF maks. 2 MB)**.
   - Klik tombol **Unggah bukti pembayaran**.
3. Setelah berhasil diunggah:
   - Status booking otomatis berubah menjadi **Menunggu verifikasi**.
   - Data unggahan muncul pada bagian **Riwayat pembayaran DP** dengan status bukti **Menunggu verifikasi** dan tautan **Lihat bukti** untuk melihat/mengunduh berkas yang telah Anda kirim.

### 2.5 Memantau Status dan Membatalkan Booking (`/my-bookings`)
1. Klik menu **Booking Saya** (`/my-bookings`) di bilah navigasi atas untuk melihat seluruh riwayat pemesanan Anda. Di ponsel, riwayat tampil sebagai kartu; di layar lebih lebar sebagai tabel.
2. Klik kode booking (`KM-...`) atau tombol **Detail** untuk membuka rincian pemesanan:
   - Apabila pemilik venue **memverifikasi** bukti DP Anda, status booking berubah menjadi **Terkonfirmasi** (hijau).
   - Apabila pemilik venue **menolak** bukti DP Anda, status bukti lama ditandai **Ditolak**, status booking dikembalikan menjadi **Menunggu pembayaran**, dan batas waktu unggah ulang diperpanjang **30 menit** sejak waktu penolakan sehingga formulir unggah bukti muncul kembali.
   - Apabila batas waktu 30 menit habis sebelum Anda membayar DP, status booking otomatis berubah menjadi **Kedaluwarsa** dan slot jadwal dilepas kembali.
   - Apabila bukti DP belum diverifikasi sampai jam bermain selesai, booking juga ditutup menjadi **Kedaluwarsa**.
3. **Cara Membatalkan Booking**:
   - Pelanggan dapat membatalkan pemesanan selama statusnya masih **Menunggu pembayaran** atau **Menunggu verifikasi**.
   - Klik tombol merah **Batalkan** pada daftar **Booking Saya** atau tombol **Batalkan booking** di pojok kanan atas halaman **Detail booking**.
   - Pada jendela dialog **Konfirmasi pembatalan booking**, klik tombol merah **Ya, batalkan**. Status booking akan berubah menjadi **Dibatalkan** dan slot jadwal langsung terbuka kembali untuk publik.

---

## 3. Panduan Pemilik Lapangan (`owner`)

### 3.1 Memantau Dasbor Pemilik (`/owner/dashboard`)
Saat masuk sebagai Pemilik Lapangan, Anda diarahkan ke **Dasbor Pemilik** (`/owner/dashboard`) yang menampilkan:
1. **Lima Kartu Angka Ringkasan**:
   - **Booking hari ini**: Jumlah seluruh pemesanan yang dijadwalkan bermain hari ini di venue milik Anda.
   - **Menunggu verifikasi DP** (aksen merah): Jumlah booking yang telah mengunggah bukti DP dan memerlukan pemeriksaan segera.
   - **Lapangan aktif**: Jumlah lapangan berstatus aktif di seluruh venue milik Anda.
   - **DP diterima bulan ini** (aksen hijau): Jumlah pembayaran DP yang sudah **Terverifikasi**, termasuk dari booking yang kemudian dibatalkan atau kedaluwarsa.
   - **Nilai booking bulan ini**: Total harga booking berstatus **Terkonfirmasi** dan **Selesai**.
   - Kedua angka uang dihitung menurut tanggal bermain, bukan tanggal pembayaran.
2. **Tabel Booking Terbaru**: Menampilkan 10 pemesanan terakhir di venue Anda. Untuk booking yang berstatus **Menunggu verifikasi**, tersedia tombol pintas **Verifikasi** di samping tombol **Detail**.

### 3.2 Mendaftarkan Venue Baru dan Menunggu Verifikasi Admin (`/owner/venues`)
1. Klik menu **Lapangan** (`/owner/venues`) pada bilah navigasi atas.
2. Halaman **Venue dan lapangan** menampilkan kartu ringkasan (**Total venue**, **Venue aktif**, **Menunggu verifikasi admin**) serta tabel **Daftar venue milik Anda**.
3. Klik tombol hijau **Tambah venue** (`/owner/venues/create`).
4. Lengkapi formulir **Tambah venue baru**:
   - **Nama venue** (maks. 100 karakter, contoh: `Borneo Sport Center`).
   - **Kota** (maks. 100 karakter, contoh: `Banjarmasin`).
   - **Nomor telepon (opsional)** (maks. 20 karakter).
   - **Alamat lengkap** (maks. 255 karakter).
   - **Jam buka** (`00.00` s.d. `23.00`) dan **Jam tutup** (`01.00` s.d. `24.00`, wajib lebih besar daripada jam buka).
5. Klik tombol **Simpan venue**.
6. Venue baru akan dibuat dengan *slug* unik otomatis dan berstatus awal **Menunggu verifikasi admin** (`pending`).
   > **Catatan:** Selama venue masih berstatus **Menunggu verifikasi admin**, Anda sudah dapat menambahkan dan mengatur daftar lapangan di dalamnya, namun venue tersebut belum akan tampil di halaman pencarian pelanggan sampai diverifikasi (diaktifkan) oleh Admin Platform.
7. Untuk mengubah nama, kota, telepon, alamat, atau jam operasional venue di kemudian hari, klik tombol **Ubah venue** (`/owner/venues/{venue}/edit`), sesuaikan isian, lalu klik **Simpan perubahan**.

### 3.3 Mengelola Lapangan (`/owner/venues/{venue}/courts`)
1. Dari halaman **Venue dan lapangan** (`/owner/venues`), klik nama venue atau tombol **Kelola lapangan**.
2. Halaman kelola lapangan terbagi menjadi dua kolom: **Daftar lapangan** di sebelah kiri dan formulir **Tambah lapangan / Ubah lapangan** di sebelah kanan.
3. **Menambah Lapangan Baru**:
   - Pada formulir **Tambah lapangan** di kolom kanan, isi:
     - **Nama lapangan** (contoh: `Lapangan Futsal A`).
     - **Jenis olahraga**: Pilih **Futsal**, **Badminton**, atau **Mini soccer**.
     - **Harga sewa per jam (Rp)**: Masukkan angka bulat antara `1000` hingga `10000000` (contoh: `150000`).
     - **Status lapangan**: Pilih **Aktif (bisa dipesan)** atau **Nonaktif (ditutup sementara)**.
   - Klik tombol **Simpan lapangan**.
4. **Mengubah Data Lapangan**:
   - Klik tombol **Ubah** pada baris lapangan di tabel sebelah kiri.
   - Formulir di sebelah kanan akan memuat data lapangan tersebut dengan judul **Ubah lapangan**.
   - Perbarui data yang diinginkan lalu klik **Simpan perubahan** (atau klik **Batal** untuk kembali ke mode tambah).
5. **Menghapus Lapangan**:
   - Klik tombol merah **Hapus** pada baris lapangan di tabel, lalu klik **Ya, hapus** pada modal **Konfirmasi hapus lapangan**.
   - **Aturan Penghapusan**: Apabila lapangan masih memiliki booking aktif (**Menunggu pembayaran**, **Menunggu verifikasi**, atau **Terkonfirmasi**), sistem akan menolak penghapusan dan menampilkan pesan galat. Apabila tidak ada booking aktif, lapangan dihapus menggunakan *soft delete* sehingga histori laporan lama tetap utuh.

### 3.4 Memantau Daftar Booking dan Grid Jadwal Harian (`/owner/bookings`)
1. Klik menu **Booking** (`/owner/bookings`) di bilah navigasi atas.
2. Gunakan panel filter untuk menyaring daftar berdasarkan **Tanggal bermain** dan **Status booking** (`Semua status`, `Menunggu pembayaran`, `Menunggu verifikasi`, `Terkonfirmasi`, `Selesai`, `Dibatalkan`, `Kedaluwarsa`), lalu klik **Filter** (atau **Reset**).
3. Bagian atas menampilkan **Daftar booking venue Anda**, berupa kartu di ponsel dan tabel di layar lebih lebar (kode, nama & nomor telepon pelanggan, venue/lapangan, jadwal, total/DP, status, serta tombol **Detail** dan **Batalkan**).
4. Bagian bawah menampilkan **Grid jadwal venue Anda** (tampilan hanya baca) untuk tanggal yang dipilih sehingga pemilik dapat melihat peta ketersediaan seluruh lapangan (**Kosong**, **Terisi**, **Lewat**) dalam satu layar. Grid otomatis bergeser ke jam kosong pertama.

### 3.5 Memverifikasi atau Menolak Bukti Pembayaran DP (`/owner/bookings/{booking}`)
1. Dari **Dasbor Pemilik** atau halaman **Kelola booking** (`/owner/bookings`), klik kode booking atau tombol **Detail** (atau tombol **Verifikasi** di dasbor) pada pemesanan yang berstatus **Menunggu verifikasi**.
2. Pada kolom kanan di bawah **Rincian biaya**, periksa kartu **Bukti pembayaran terbaru**:
   - Klik tombol **Lihat berkas bukti pembayaran** (atau tautan **Lihat bukti** pada bagian **Riwayat pembayaran DP**) untuk membuka gambar JPG/PNG atau mengunduh berkas PDF bukti pembayaran di tab baru.
3. Pilih tindakan verifikasi:
   - **Terima / Verifikasi DP**: Klik tombol hijau **Verifikasi**. Status bukti pembayaran berubah menjadi **Terverifikasi** (mencatat nama pemeriksa dan waktu verifikasi), dan status booking berubah menjadi **Terkonfirmasi**.
   - **Tolak Bukti DP**: Klik tombol merah **Tolak**. Status bukti pembayaran ditandai **Ditolak**, status booking dikembalikan menjadi **Menunggu pembayaran**, dan batas waktu unggah ulang (`expires_at`) diperpanjang **30 menit** sejak saat penolakan agar pelanggan dapat mengunggah bukti yang valid.
4. **Pembayaran Midtrans** tidak perlu diverifikasi: booking terkonfirmasi otomatis dan pembayarannya tampil di **Riwayat pembayaran DP** beserta metode, waktu bayar, dan status.
5. Verifikasi bukti sebelum jam bermain selesai. Setelah itu, booking yang masih **Menunggu verifikasi** otomatis ditutup menjadi **Kedaluwarsa**.
6. Bila muncul keterangan **Perlu pengembalian dana**, uang DP lewat Midtrans sudah diterima padahal booking tidak aktif lagi, atau DP terbayar lebih dari sekali. Hubungi pelanggan dan kembalikan dananya di luar aplikasi.

### 3.6 Menandai Booking Selesai (`/owner/bookings/{booking}`)
1. Buka halaman **Detail booking** (`/owner/bookings/{booking}`) untuk pemesanan yang berstatus **Terkonfirmasi**.
2. Di pojok kanan atas terdapat tombol **Tandai selesai**:
   - Jika tanggal dan jam selesai bermain (`end_hour`) **belum lewat**, tombol **Tandai selesai** dalam keadaan nonaktif (*disabled*) disertai keterangan waktu kapan tombol akan aktif.
   - Setelah tanggal dan jam selesai bermain **lewat**, tombol **Tandai selesai** menjadi aktif. Klik tombol tersebut untuk mengubah status booking menjadi **Selesai**.

### 3.7 Membatalkan Booking oleh Pemilik
1. Pemilik venue dapat membatalkan pemesanan yang berstatus **Menunggu pembayaran**, **Menunggu verifikasi**, maupun **Terkonfirmasi**.
2. Klik tombol merah **Batalkan** pada **Daftar booking venue Anda** (`/owner/bookings`) atau tombol **Batalkan booking** di halaman **Detail booking** (`/owner/bookings/{booking}`).
3. Konfirmasi pada dialog modal dengan mengeklik **Ya, batalkan**. Status booking berubah menjadi **Dibatalkan** dan slot jadwal lapangan langsung dilepas kembali.

### 3.8 Melihat Laporan Booking dan DP serta Mengunduh CSV (`/owner/reports`)
1. Klik menu **Laporan** (`/owner/reports`) di bilah navigasi atas.
2. Secara bawaan, laporan menampilkan transaksi dari tanggal awal hingga akhir bulan berjalan. Untuk mengubah periode:
   - Pilih **Tanggal awal** dan **Tanggal akhir** (tanggal akhir harus sama atau setelah tanggal awal).
   - Klik tombol **Terapkan filter** (atau **Reset** untuk kembali ke bulan berjalan).
3. Halaman laporan menyajikan:
   - **Empat Kartu Ringkasan Utama**:
     1. **DP diterima** (hijau): jumlah pembayaran DP yang sudah **Terverifikasi**.
     2. **Nilai booking (terkonfirmasi dan selesai)** (biru/merah di tema Sistem).
     3. **Total booking periode ini** (biru/merah di tema Sistem).
     4. **Total jam terpakai** dari booking yang terkonfirmasi dan selesai.
   - **Jumlah booking per status**: Enam kartu yang merinci jumlah booking untuk masing-masing status pada periode terpilih.
   - **Tabel Rincian per lapangan**: Menampilkan nama lapangan, jenis olahraga, nama venue, jumlah booking, jam terpakai, nilai booking, dan DP diterima masing-masing lapangan.
4. **Mengunduh Laporan CSV**:
   - Klik tombol hijau **Unduh CSV** di pojok kanan atas halaman laporan.
   - Peramban akan mengunduh berkas bernama `laporan-kapanmain-YYYY-MM-DD_YYYY-MM-DD.csv` sesuai rentang tanggal filter aktif.
   - Berkas CSV dilengkapi penanda *UTF-8 Byte Order Mark* (BOM) sehingga kolom-kolomnya (`Kode`, `Tanggal`, `Jam`, `Venue`, `Lapangan`, `Pelanggan`, `Status`, `Total`, `DP`, `Nilai booking`, `DP diterima`) langsung terbaca rapi di Microsoft Excel maupun LibreOffice Calc.
   - `Total` dan `DP` adalah harga dan DP yang ditagihkan untuk setiap booking. `Nilai booking` bernilai `0` bila booking belum **Terkonfirmasi** atau **Selesai**, sehingga jumlah kolom `Nilai booking` dan `DP diterima` sama dengan angka di halaman laporan.

---

## 4. Panduan Admin Platform (`admin`)

### 4.1 Memantau Dasbor Admin (`/admin/dashboard`)
Saat masuk sebagai Admin Platform, Anda diarahkan ke **Dasbor Admin** (`/admin/dashboard`) yang menampilkan:
1. **Lima Kartu Angka Ringkasan Platform**:
   - **Venue menunggu verifikasi** (aksen merah — butuh tindakan).
   - **Venue aktif** (aksen hijau).
   - **Pemilik** (jumlah akun berperan `owner`).
   - **Pelanggan** (jumlah akun berperan `customer`).
   - **Booking bulan ini** (jumlah seluruh pemesanan pada bulan berjalan di seluruh venue).
2. **Tabel Venue Menunggu Verifikasi**: Menampilkan daftar venue baru yang berstatus `pending`. Klik tombol **Verifikasi** pada baris venue untuk menuju halaman verifikasi venue.

### 4.2 Memverifikasi dan Menonaktifkan Venue (`/admin/venues`)
1. Klik menu **Verifikasi Venue** (`/admin/venues`) di bilah navigasi atas.
2. Gunakan tombol filter status di bagian atas tabel untuk menyaring tampilan: **Semua**, **Menunggu verifikasi**, **Aktif**, atau **Nonaktif** (masing-masing menampilkan jumlah venue).
3. Pada kolom **Aksi** di sebelah kanan setiap baris venue:
   - Klik tombol hijau **Aktifkan** untuk menyetujui venue yang berstatus **Menunggu verifikasi admin** (`pending`) atau mengaktifkan kembali venue **Nonaktif** (`inactive`). Setelah berstatus **Aktif**, venue langsung tampil di halaman pencarian pelanggan.
   - Klik tombol merah **Nonaktifkan** untuk menonaktifkan venue (`inactive`). Venue yang dinonaktifkan tidak akan tampil di katalog publik dan lapangannya tidak dapat dipesan.

### 4.3 Mengelola Akun Pengguna (`/admin/users`)
1. Klik menu **Pengguna** (`/admin/users`) di bilah navigasi atas.
2. Untuk mencari akun tertentu, ketik nama atau alamat email pada kotak **Cari nama atau email pengguna...**, lalu klik tombol **Cari** (klik **Reset** untuk menampilkan kembali semua pengguna).
3. Tabel menampilkan **Nama lengkap** (beserta nomor telepon), **Email**, **Peran** (`Admin`, `Pemilik lapangan`, `Pelanggan`), **Status** (`Aktif` / `Nonaktif`), **Tanggal daftar**, dan **Aksi**.
4. Pada kolom **Aksi**:
   - Klik tombol merah **Nonaktifkan** pada akun yang aktif untuk mencabut akses login dan penggunaan aplikasi (`is_active = false`).
   - Klik tombol hijau **Aktifkan** pada akun yang nonaktif untuk memulihkan kembali akses pengguna (`is_active = true`).
   - Untuk baris akun admin yang sedang Anda gunakan sendiri, tombol aksi digantikan dengan teks **Akun Anda** karena admin tidak diizinkan menonaktifkan akunnya sendiri.

---

## 5. Tabel Arti Status dan Warna Badge

### 5.1 Status Booking (`x-booking-status-badge`)

| Nilai `status` di Database | Label Badge | Warna Badge (Terang & Sistem / Gelap) | Arti / Kondisi Pemicu | Status Slot (`booking_slots.is_active`) |
|---|---|---|---|---|
| `menunggu_pembayaran` | **Menunggu pembayaran** | Kuning *Amber* (`bg-amber-100 text-amber-950 border-amber-400` / Gelap: `bg-amber-950/80 text-amber-200 border-amber-700`) | Booking baru dibuat dan menunggu pelanggan membayar DP 50% (Midtrans atau unggah bukti) sebelum `expires_at` (30 menit), atau bukti DP sebelumnya baru saja ditolak pemilik. | `1` (Terkunci / Terisi) |
| `menunggu_verifikasi` | **Menunggu verifikasi** | Biru (`bg-blue-100 text-blue-950 border-blue-400` / Gelap: latar `#13233F`, teks `#93C5FD`, garis `#28497F`) | Pelanggan telah mengunggah berkas bukti pembayaran DP dan sedang menunggu pemeriksaan oleh pemilik venue. | `1` (Terkunci / Terisi) |
| `terkonfirmasi` | **Terkonfirmasi** | Hijau *Emerald* (`bg-emerald-100 text-emerald-950 border-emerald-400` / Gelap: latar `#0F2E1D`, teks `#86EFAC`, garis `#1F6B3F`) | Pembayaran Midtrans berhasil, atau bukti pembayaran DP telah diverifikasi oleh pemilik venue. Jadwal resmi terkonfirmasi dan masuk hitungan nilai booking. | `1` (Terkunci / Terisi) |
| `selesai` | **Selesai** | Abu-abu *Slate* (`bg-slate-200 text-slate-900 border-slate-400` / Gelap: latar `#232A37`, teks `#CBD5E1`, garis `#3A4558`) | Jadwal bermain telah selesai berlangsung dan pemilik venue telah menekan tombol **Tandai selesai**. Masuk hitungan nilai booking. | `1` (Riwayat selesai) |
| `dibatalkan` | **Dibatalkan** | Merah (`bg-red-100 text-red-950 border-red-400` / Gelap: latar `#3A1618`, teks `#FCA5A5`, garis `#7F2A2E`) | Pemesanan dibatalkan oleh pelanggan (saat `menunggu_pembayaran` / `menunggu_verifikasi`) atau oleh pemilik venue (termasuk saat `terkonfirmasi`). | `NULL` (Dilepas / Kosong kembali) |
| `kedaluwarsa` | **Kedaluwarsa** | Merah Muda *Rose* (`bg-rose-100 text-rose-900 border-rose-400` / Gelap: sama dengan badge merah) | Batas waktu 30 menit (`expires_at`) habis saat status masih `menunggu_pembayaran`, atau jam bermain selesai saat status masih `menunggu_verifikasi`. Diubah otomatis oleh *scheduler* atau saat halaman detail dibuka. | `NULL` (Dilepas / Kosong kembali) |

### 5.2 Status Pembayaran DP (`x-payment-status-badge`)

| Nilai `status` | Label Badge | Warna Badge | Arti |
|---|---|---|---|
| `pending` | **Menunggu verifikasi** | Kuning *Amber* (`bg-amber-100` / `dark:bg-amber-950/80`) | Bukti DP baru diunggah pelanggan dan belum diperiksa pemilik venue. Untuk Midtrans, label ini berbunyi **Menunggu pembayaran**. |
| `verified` | **Terverifikasi** | Hijau *Emerald* (`bg-emerald-100` / Gelap: `#0F2E1D`) | Bukti DP telah disetujui oleh pemilik venue, atau pembayaran Midtrans sudah diterima. |
| `rejected` | **Ditolak** | Merah (`bg-red-100` / Gelap: `#3A1618`) | Bukti DP ditolak oleh pemilik venue; pelanggan harus mengunggah bukti baru. |
| `expired` | **Kedaluwarsa** | Merah Muda *Rose* (`bg-rose-100` / Gelap: `#3A1618`) | Transaksi Midtrans tidak dibayar, dibatalkan, atau ditolak penyedia pembayaran. |

### 5.3 Status Venue (`x-venue-status-badge`)

| Nilai `status` | Label Badge | Warna Badge | Arti |
|---|---|---|---|
| `pending` | **Menunggu verifikasi admin** | Kuning *Amber* (`bg-amber-100` / `dark:bg-amber-950/80`) | Venue baru didaftarkan oleh pemilik dan belum tampil di halaman publik. |
| `active` | **Aktif** | Hijau *Emerald* (`bg-emerald-100` / Gelap: `#0F2E1D`) | Venue telah diverifikasi admin, tampil di katalog publik, dan lapangannya dapat dipesan. |
| `inactive` | **Nonaktif** | Abu-abu *Slate* (`bg-slate-200` / Gelap: `#232A37`) | Venue dinonaktifkan oleh admin dan disembunyikan dari halaman publik. |

