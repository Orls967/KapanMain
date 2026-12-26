# Panduan Instalasi KapanMain

Dokumen ini menjelaskan langkah-langkah instalasi **KapanMain** secara berurutan mulai dari pembuatan mesin virtual (VM) kosong hingga aplikasi berjalan dalam mode produksi dan dapat diakses secara publik melalui HTTPS.

---

## Spesifikasi Lingkungan Acuan

| Komponen | Spesifikasi |
|---|---|
| **Perangkat Host** | MacBook Apple Silicon (ARM64), RAM 16 GB, Oracle VirtualBox 7.2 |
| **Mesin Virtual (VM)** | `kapanmain-srv` — Ubuntu Server 26.04.1 LTS ARM64 (`aarch64`), 2 vCPU, 4 GB RAM, Disk VDI 40 GB dinamis (LVM) |
| **Zona Waktu** | `Asia/Makassar` (WITA / UTC+8) |
| **Jaringan VM** | Adapter 1 (NAT): `enp0s8` (DHCP `10.0.2.15`)<br>Adapter 2 (Host-only `vboxnet0`): `enp0s9` (Statis `192.168.56.10/24`) |
| **Pengguna Server** | `kapan` (anggota grup `sudo` dan `www-data`) |
| **Tumpukan Perangkat Lunak** | Nginx 1.28, PHP 8.5 (`php8.5-fpm`), MySQL 8.4, Composer 2.9, Node.js 22, npm 10 (`~/.local`), `cloudflared` ARM64 |
| **Direktori Aplikasi** | `/var/www/kapanmain` |

---

## Tahap (a): Membuat VM di VirtualBox dan Memasang Ubuntu Server ARM64

> **Catatan Arsitektur Host (ARM64 vs x86-64):**
> Lingkungan acuan menggunakan MacBook Apple Silicon (ARM64) dengan citra ISO **Ubuntu Server 26.04.1 LTS ARM64 (`aarch64`)**. Apabila Anda memasang pada komputer host berarsitektur **x86-64 (Intel/AMD)**, gunakan citra ISO edisi **AMD64 (`x86_64`)** serta paket `cloudflared-linux-amd64.deb`. Selain itu, penamaan antarmuka jaringan pada host yang berbeda dapat bervariasi (misalnya `enp0s3` dan `enp0s8`, bukan `enp0s8` dan `enp0s9`); selalu periksa nama antarmuka aktual dengan perintah `ip -brief a`.

1. Buka **Oracle VirtualBox 7.2** di perangkat host.
2. Buat jaringan *Host-only* terlebih dahulu melalui **Tools > Network Manager > Host-only Networks**:
   - Buat jaringan bernama `vboxnet0` dengan IPv4 Address `192.168.56.1` dan Netmask `255.255.255.0` (matikan DHCP Server pada `vboxnet0` karena IP VM akan diatur statis).
3. Buat mesin virtual baru dengan konfigurasi berikut:
   - **Name**: `kapanmain-srv`
   - **ISO Image**: `ubuntu-26.04.1-live-server-arm64.iso` (atau `amd64` pada host x86-64)
   - **Base Memory (RAM)**: `4096 MB` (4 GB)
   - **Processors**: `2 vCPU`
   - **Virtual Hard Disk**: VDI, Dynamically allocated, ukuran `40 GB`
4. Sebelum menyalakan VM, buka **Settings > Network**:
   - **Adapter 1**: Enable Network Adapter, Attached to: **NAT**
   - **Adapter 2**: Enable Network Adapter, Attached to: **Host-only Adapter**, Name: **`vboxnet0`**
5. Nyalakan VM dan ikuti instalasi Ubuntu Server:
   - Pilih bahasa `English` dan tata letak papan ketik standar.
   - Pada konfigurasi penyimpanan, gunakan seluruh disk (`40 GB`) dengan opsi **Set up this disk as an LVM group**.
   - Pada bagian **Profile configuration**:
     - Your name: `kapan`
     - Your server's name: `kapanmain-srv`
     - Pick a username: `kapan`
     - Password: `ISI_PASSWORD_SUDO`
   - Centang **Install OpenSSH server**.
   - Tunggu proses instalasi selesai, lepaskan media ISO, lalu *reboot* VM.
6. Setelah masuk sebagai pengguna `kapan`, atur zona waktu server ke `Asia/Makassar`:

```bash
sudo timedatectl set-timezone Asia/Makassar
```

### Verifikasi Tahap (a)

```bash
uname -m && lsb_release -ds && timedatectl status | grep "Time zone"
ip -brief a
```

Pastikan arsitektur menampilkan `aarch64` (atau `x86_64`), distribusi `Ubuntu 26.04.1 LTS`, zona waktu `Asia/Makassar (WITA, +0800)`, serta terlihat dua antarmuka jaringan (`enp0s8` untuk NAT dan `enp0s9` untuk Host-only).

---

## Tahap (b): Jaringan Host-Only dan Netplan

Konfigurasikan antarmuka kedua (`enp0s9`) agar selalu menggunakan alamat IP statis `192.168.56.10/24` tanpa membuat *default gateway* ganda (agar koneksi internet tetap melalui Adapter 1 NAT `enp0s8`).

1. Buat berkas konfigurasi Netplan `/etc/netplan/60-hostonly.yaml`:

```bash
sudo tee /etc/netplan/60-hostonly.yaml > /dev/null <<'EOF'
network:
  version: 2
  ethernets:
    enp0s9:
      dhcp4: false
      addresses:
        - 192.168.56.10/24
EOF
```

2. Perketat izin berkas Netplan dan terapkan konfigurasi:

```bash
sudo chmod 600 /etc/netplan/60-hostonly.yaml
sudo netplan apply
```

### Verifikasi Tahap (b)

Jalankan di dalam VM untuk memastikan IP `10.0.2.15/24` (NAT) dan `192.168.56.10/24` (Host-only) sudah aktif serta internet dapat diakses:

```bash
ip -brief a show enp0s8 enp0s9
ping -c 2 ubuntu.com
```

Dari terminal MacBook (host), uji konektivitas ke VM:

```bash
ping -c 2 192.168.56.10
```

---

## Tahap (c): SSH Key dan Hardening

1. Di terminal **host (MacBook)**, buat pasangan kunci SSH (jika belum ada) dan salin kunci publik ke server VM:

```bash
ssh-keygen -t ed25519 -C "kapan@macbook"
ssh-copy-id kapan@192.168.56.10
```

2. Masuk ke VM melalui SSH dari host:

```bash
ssh kapan@192.168.56.10
```

3. Tambahkan pengguna `kapan` ke dalam grup `www-data` agar dapat mengelola berkas web bersama PHP-FPM dan Nginx:

```bash
sudo usermod -aG www-data kapan
```

4. Perkeras konfigurasi SSH di `/etc/ssh/sshd_config` dengan menonaktifkan login root dan autentikasi berbasis password:

```bash
sudo sed -i 's/^#\?PermitRootLogin.*/PermitRootLogin no/' /etc/ssh/sshd_config
sudo sed -i 's/^#\?PasswordAuthentication.*/PasswordAuthentication no/' /etc/ssh/sshd_config
```

> Jika terdapat direktori `/etc/ssh/sshd_config.d/`, pastikan tidak ada berkas tambahan di dalamnya yang menimpa `PasswordAuthentication yes`.

5. Uji sintaks konfigurasi SSH dan muat ulang layanan:

```bash
sudo sshd -t && sudo systemctl restart ssh
```

### Verifikasi Tahap (c)

```bash
sudo sshd -T | grep -E '^(permitrootlogin|passwordauthentication)'
groups kapan
```

Pastikan keluaran menampilkan `permitrootlogin no`, `passwordauthentication no`, serta daftar grup memuat `sudo` dan `www-data`.

---

## Tahap (d): Konfigurasi Firewall (UFW)

Atur UFW agar menolak seluruh koneksi masuk secara bawaan, mengizinkan koneksi keluar, serta hanya mengizinkan port `22/tcp` (SSH) dan `80/tcp` (HTTP) dari jaringan *Host-only* `192.168.56.0/24` (trafik publik melalui Cloudflare Tunnel tidak membutuhkan pembukaan port *inbound* karena `cloudflared` terhubung ke `localhost:80` dari dalam VM).

```bash
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow from 192.168.56.0/24 to any port 22 proto tcp
sudo ufw allow from 192.168.56.0/24 to any port 80 proto tcp
sudo ufw --force enable
```

### Verifikasi Tahap (d)

```bash
sudo ufw status verbose
```

Pastikan status `active`, default `deny (incoming)`, serta port `22/tcp` dan `80/tcp` hanya diizinkan dari `192.168.56.0/24`.

---

## Tahap (e): Pemasangan Paket LEMP, Node.js, npm 10, dan Composer

1. Perbarui indeks paket dan pasang **Nginx 1.28**, **MySQL 8.4**, **PHP 8.5** beserta seluruh ekstensi yang dibutuhkan Laravel, serta utilitas pendukung:

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y \
  nginx \
  mysql-server \
  php8.5-fpm \
  php8.5-cli \
  php8.5-mysql \
  php8.5-mbstring \
  php8.5-xml \
  php8.5-curl \
  php8.5-zip \
  php8.5-bcmath \
  php8.5-intl \
  php8.5-gd \
  git \
  curl \
  unzip \
  ca-certificates
```

2. Pastikan MySQL hanya mengikat (*bind*) ke `127.0.0.1` pada `/etc/mysql/mysql.conf.d/mysqld.cnf` dan layanan aktif:

```bash
grep -E '^bind-address' /etc/mysql/mysql.conf.d/mysqld.cnf
sudo systemctl enable --now nginx mysql php8.5-fpm
```

3. Pasang **Node.js 22** dan perbarui **npm ke versi 10** di direktori `~/.local` milik pengguna `kapan` (karena versi npm bawaan repositori apt terlalu lama untuk *overrides* paket frontend):

```bash
sudo apt install -y nodejs npm
mkdir -p ~/.local
npm config set prefix ~/.local
npm install -g npm@10
```

Tambahkan `~/.local/bin` ke urutan awal `PATH` di `~/.bashrc` dan muat ulang sesi shell:

```bash
grep -qxF 'export PATH="$HOME/.local/bin:$PATH"' ~/.bashrc || echo 'export PATH="$HOME/.local/bin:$PATH"' >> ~/.bashrc
export PATH="$HOME/.local/bin:$PATH"
hash -r
```

4. Pasang **Composer 2.9** secara global di `/usr/local/bin/composer`:

```bash
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
sudo php composer-setup.php --install-dir=/usr/local/bin --filename=composer
php -r "unlink('composer-setup.php');"
```

### Verifikasi Tahap (e)

```bash
nginx -v
php -v | head -n 1
php -m | grep -E 'pdo_mysql|mbstring|xml|curl|zip|bcmath|intl|gd'
mysql --version
node -v && which npm && npm -v
composer --version
```

Pastikan versi yang tampil sesuai spesifikasi: Nginx `1.28.x`, PHP `8.5.x`, MySQL `8.4.x`, Node.js `v22.x`, npm `10.x` (dari `/home/kapan/.local/bin/npm`), dan Composer `2.9.x`.

---

## Tahap (f): Konfigurasi Database dan User MySQL

> **Ketentuan `validate_password`:**
> Jika komponen `validate_password` aktif di MySQL 8.4, setiap password wajib memiliki minimal 8 karakter yang memuat huruf besar, huruf kecil, angka, dan simbol. Gunakan password kuat pada tempat penampung `ISI_PASSWORD_DB` dan `ISI_PASSWORD_BACKUP`.

Masuk ke konsol MySQL sebagai root:

```bash
sudo mysql
```

Jalankan pernyataan SQL berikut untuk membuat basis data utama (`kapanmain`), basis data pengujian (`kapanmain_test`), pengguna aplikasi (`kapanmain`), dan pengguna khusus pencadangan (`kapanmain_backup`):

```sql
CREATE DATABASE IF NOT EXISTS kapanmain
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE DATABASE IF NOT EXISTS kapanmain_test
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'kapanmain'@'localhost'
  IDENTIFIED BY 'ISI_PASSWORD_DB';

GRANT ALL PRIVILEGES ON kapanmain.* TO 'kapanmain'@'localhost';
GRANT ALL PRIVILEGES ON kapanmain_test.* TO 'kapanmain'@'localhost';

CREATE USER IF NOT EXISTS 'kapanmain_backup'@'localhost'
  IDENTIFIED BY 'ISI_PASSWORD_BACKUP';

GRANT SELECT, SHOW VIEW, TRIGGER, LOCK TABLES, EVENT
  ON kapanmain.* TO 'kapanmain_backup'@'localhost';

FLUSH PRIVILEGES;
EXIT;
```

### Verifikasi Tahap (f)

```bash
mysql -u kapanmain -p -h 127.0.0.1 -e "SHOW DATABASES LIKE 'kapanmain%';"
```

Masukkan `ISI_PASSWORD_DB` saat diminta; pastikan kedua basis data (`kapanmain` dan `kapanmain_test`) muncul pada daftar.

---

## Tahap (g): Clone Repositori, Konfigurasi `.env`, dan Instalasi Aplikasi

1. Buat direktori `/var/www/kapanmain`, atur kepemilikan ke `kapan:www-data`, lalu klon repositori proyek:

```bash
sudo mkdir -p /var/www/kapanmain
sudo chown -R kapan:www-data /var/www/kapanmain
git clone ISI_URL_REPO_GIT /var/www/kapanmain
cd /var/www/kapanmain
```

2. Salin berkas `.env.example` menjadi `.env`:

```bash
cp .env.example .env
```

3. Sesuaikan isi berkas `.env` menggunakan editor teks (`nano .env`). Berikut adalah daftar variabel penting beserta nilai *placeholder* yang harus diatur:

```ini
APP_NAME=KapanMain
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://192.168.56.10
APP_TIMEZONE=Asia/Makassar

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kapanmain
DB_USERNAME=kapanmain
DB_PASSWORD=ISI_PASSWORD_DB

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

MAIL_MAILER=log

ADMIN_NAME="Admin KapanMain"
ADMIN_EMAIL=admin@kapanmain.test
ADMIN_PASSWORD=ISI_PASSWORD_ADMIN
DEMO_PASSWORD=ISI_PASSWORD_DEMO
PAYMENT_WINDOW_MINUTES=30

MIDTRANS_SERVER_KEY=
MIDTRANS_SIGNATURE_KEY=
MIDTRANS_IS_PRODUCTION=false
```

   Tiga variabel Midtrans boleh dikosongkan dulu; cara mengisinya ada di Tahap (l). Selama kosong, pelanggan membayar DP lewat unggah bukti manual.

4. Pasang dependensi PHP dan JavaScript, bangun aset frontend, bangkitkan `APP_KEY`, serta jalankan migrasi beserta *seeder* awal (`AdminSeeder` dan `DemoSeeder`):

```bash
composer install
npm install && npm run build
php artisan key:generate
php artisan migrate --seed
```

### Verifikasi Tahap (g)

```bash
php artisan migrate:status
```

Pastikan seluruh berkas migrasi berstatus `Ran` dan akun admin beserta data demo berhasil dibuat tanpa pesan galat.

---

## Tahap (h): Pengaturan Kepemilikan dan Izin Folder

Atur kepemilikan proyek ke `kapan:www-data`, berikan izin `2775` (termasuk bit `setgid` agar berkas baru di dalamnya otomatis mewarisi grup `www-data`) pada direktori `storage` dan `bootstrap/cache`, serta batasi izin berkas `.env` menjadi `640`:

```bash
sudo chown -R kapan:www-data /var/www/kapanmain
sudo find /var/www/kapanmain/storage /var/www/kapanmain/bootstrap/cache -type d -exec chmod 2775 {} \;
sudo find /var/www/kapanmain/storage /var/www/kapanmain/bootstrap/cache -type f -exec chmod ug+rw {} \;
chmod 640 /var/www/kapanmain/.env
```

### Verifikasi Tahap (h)

```bash
stat -c "%a %U:%G %n" /var/www/kapanmain/.env /var/www/kapanmain/storage /var/www/kapanmain/bootstrap/cache
```

Pastikan keluaran menampilkan `640 kapan:www-data` untuk `.env`, serta `2775 kapan:www-data` untuk `storage` dan `bootstrap/cache`.

---

## Tahap (i): Konfigurasi Nginx dan PHP-FPM (`php.ini`)

1. Buat konfigurasi *server block* Nginx di `/etc/nginx/sites-available/kapanmain`:

```bash
sudo tee /etc/nginx/sites-available/kapanmain > /dev/null <<'EOF'
server {
    listen 80;
    server_name 192.168.56.10 localhost _;
    root /var/www/kapanmain/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;
    client_max_body_size 10M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF
```

2. Aktifkan situs `kapanmain` dan hapus konfigurasi `default`:

```bash
sudo ln -sf /etc/nginx/sites-available/kapanmain /etc/nginx/sites-enabled/kapanmain
sudo rm -f /etc/nginx/sites-enabled/default
```

3. Sesuaikan batas ukuran unggahan di `/etc/php/8.5/fpm/php.ini` menjadi `upload_max_filesize = 10M` dan `post_max_size = 12M`:
   > **Catatan:** Batas unggahan di tingkat Nginx (`10M`) dan PHP-FPM (`10M`/`12M`) sengaja dibuat lebih besar daripada batas aplikasi (`2 MB`), sehingga berkas berukuran di antara 2–10 MB tidak langsung diputus oleh server web melainkan diteruskan ke validasi Form Request Laravel agar pesan galat berbahasa Indonesia ditampilkan dengan rapi kepada pengguna.

```bash
sudo sed -i 's/^upload_max_filesize\s*=.*/upload_max_filesize = 10M/' /etc/php/8.5/fpm/php.ini
sudo sed -i 's/^post_max_size\s*=.*/post_max_size = 12M/' /etc/php/8.5/fpm/php.ini
```

4. Uji konfigurasi Nginx dan muat ulang layanan PHP-FPM serta Nginx:

```bash
sudo nginx -t
sudo systemctl restart php8.5-fpm nginx
```

### Verifikasi Tahap (i)

```bash
php-fpm8.5 -i | grep -E '^(upload_max_filesize|post_max_size)'
curl -I http://192.168.56.10
```

Pastikan `upload_max_filesize => 10M`, `post_max_size => 12M`, dan `curl` mengembalikan status `HTTP/1.1 200 OK`.

---

## Tahap (j): Penjadwal Tugas Otomatis (Laravel Scheduler)

KapanMain menjalankan tugas terjadwal `expire-bookings` setiap menit (`routes/console.php`) untuk mengubah booking `menunggu_pembayaran` yang telah melewati `expires_at`, serta booking `menunggu_verifikasi` yang jam bermainnya sudah selesai, menjadi `kedaluwarsa` dan melepas slot jadwalnya melalui `BookingService::release()`. Sebelum melepas, tugas ini memeriksa transaksi Midtrans yang tertunda, sehingga server perlu dapat mengakses `api.sandbox.midtrans.com`.

Tambahkan entri cron untuk pengguna `www-data`:

```bash
echo '* * * * * cd /var/www/kapanmain && php artisan schedule:run >> /dev/null 2>&1' | sudo crontab -u www-data -
```

### Verifikasi Tahap (j)

```bash
sudo crontab -u www-data -l
cd /var/www/kapanmain && sudo -u www-data php artisan schedule:list
```

Pastikan entri crontab tampil dan `schedule:list` menampilkan jadwal `* * * * *` untuk `expire-bookings`.

---

## Tahap (k): Konfigurasi Mode Produksi

> **Catatan Penting Sebelum Beralih ke Mode Produksi:**
> Perintah `composer install --no-dev` akan menghapus paket pengembangan termasuk PHPUnit. Jika Anda ingin menjalankan pengujian otomatis (`php artisan test`), jalankan terlebih dahulu sebelum beralih ke mode produksi (lihat [Panduan Pengujian](PENGUJIAN.md)).

1. Ubah variabel lingkungan di `/var/www/kapanmain/.env` untuk produksi:

```ini
APP_ENV=production
APP_DEBUG=false
```

2. Optimalkan *autoloader* Composer tanpa paket dev, bangun ulang aset frontend, dan jalankan migrasi:

```bash
cd /var/www/kapanmain
composer install --no-dev --optimize-autoloader
npm run build
php artisan migrate --force
```

3. Buat tembolok (*cache*) konfigurasi dan rute sebagai pengguna `kapan`, lalu jalankan kompilasi tembolok tampilan (`view:cache`) sebagai pengguna **`www-data`** agar berkas di `storage/framework/views` dimiliki oleh `www-data` dan tidak menimbulkan galat izin `touch()` saat halaman Livewire/Blade diakses:

```bash
php artisan config:cache
php artisan route:cache
sudo -u www-data php artisan view:cache
```

### Verifikasi Tahap (k)

```bash
cd /var/www/kapanmain && php artisan about | grep -E 'Environment|Debug Mode|Config|Routes|Views'
```

Pastikan `Environment` bernilai `production`, `Debug Mode` bernilai `OFF`, serta `Config`, `Routes`, dan `Views` berstatus `CACHED`.

---

## Tahap (l): Publikasi dengan Cloudflare Quick Tunnel

Aplikasi dipublikasikan ke internet melalui HTTPS menggunakan **Cloudflare Quick Tunnel** tanpa perlu membuka port publik pada router. Middleware `trustProxies(at: '*')` telah diaktifkan di `bootstrap/app.php` agar Laravel mengenali header `X-Forwarded-Proto: https` dari Cloudflare.

1. Unduh dan pasang paket `cloudflared` untuk arsitektur ARM64:

```bash
cd /tmp
curl -fsSL https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-arm64.deb -o cloudflared-linux-arm64.deb
sudo dpkg -i cloudflared-linux-arm64.deb
rm -f cloudflared-linux-arm64.deb
```

2. Buat unit layanan systemd `/etc/systemd/system/cloudflared-quick.service`:

```bash
sudo tee /etc/systemd/system/cloudflared-quick.service > /dev/null <<'EOF'
[Unit]
Description=Cloudflare Quick Tunnel for KapanMain
After=network-online.target nginx.service
Wants=network-online.target

[Service]
Type=simple
User=kapan
ExecStart=/usr/bin/cloudflared tunnel --no-autoupdate --url http://localhost:80
Restart=on-failure
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF
```

3. Aktifkan dan jalankan layanan `cloudflared-quick`:

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now cloudflared-quick.service
```

4. Tambahkan alias `kapanmain-url` ke `~/.bashrc` untuk memudahkan pengecekan URL acak `*.trycloudflare.com` (karena URL Quick Tunnel berganti setiap kali layanan atau VM dimulai ulang):

```bash
cat <<'EOF' >> ~/.bashrc
alias kapanmain-url="sudo journalctl -u cloudflared-quick -b --no-pager | grep -o 'https://[a-z0-9-]*\.trycloudflare\.com' | tail -1"
EOF
source ~/.bashrc
```

5. Setelah mendapatkan URL dari `kapanmain-url`, Anda dapat menyesuaikan `APP_URL` di `/var/www/kapanmain/.env` dengan URL tersebut lalu menjalankan `php artisan config:cache`.

> **Alternatif Domain Sendiri (*Named Tunnel*):**
> Apabila Anda memiliki nama domain sendiri yang terdaftar di Cloudflare DNS, Anda dapat mengganti Quick Tunnel dengan *Named Tunnel* (`cloudflared tunnel login`, `cloudflared tunnel create kapanmain`, dan mengarahkan CNAME ke tunnel) agar URL publik bersifat permanen dan tidak berubah saat layanan dimulai ulang.

### Verifikasi Tahap (l)

```bash
sudo systemctl is-active cloudflared-quick.service
kapanmain-url
```

Pastikan status layanan `active` dan perintah `kapanmain-url` menampilkan URL `https://nama-acak.trycloudflare.com`.

### Mengaktifkan Pembayaran Midtrans (Sandbox)

1. Masuk ke dashboard Midtrans, pilih lingkungan **Sandbox**, lalu buka **Settings > Access Keys**.
2. Salin **Server Key** dan **Signature Secret Key** ke `/var/www/kapanmain/.env`:

```ini
MIDTRANS_SERVER_KEY=ISI_SERVER_KEY_SANDBOX
MIDTRANS_SIGNATURE_KEY=ISI_SIGNATURE_SECRET_KEY_SANDBOX
MIDTRANS_IS_PRODUCTION=false
```

3. Muat ulang tembolok konfigurasi bila aplikasi berjalan dalam mode produksi:

```bash
cd /var/www/kapanmain && php artisan config:cache
```

> Alamat notifikasi tidak perlu diisi di dashboard Midtrans. Aplikasi mengirim alamat host HTTPS yang sedang dipakai pada setiap transaksi, sehingga tetap benar walaupun URL Quick Tunnel berganti. Bila aplikasi dibuka lewat `http://192.168.56.10`, Midtrans tidak dapat mengirim notifikasi; status tetap diperbarui saat halaman detail booking dibuka, lewat tombol **Cek status pembayaran**, atau oleh *scheduler*.

---

## Tahap (m): Pencadangan Otomatis (Backup) dan Uji Restore

1. Buat direktori penyimpanan kredensial `/etc/kapanmain` dan direktori tujuan cadangan `/var/backups/kapanmain`:

```bash
sudo mkdir -p /etc/kapanmain /var/backups/kapanmain
sudo chmod 700 /etc/kapanmain /var/backups/kapanmain
```

2. Buat berkas kredensial MySQL `/etc/kapanmain/backup.cnf` dengan izin ketat `600`:

```bash
sudo tee /etc/kapanmain/backup.cnf > /dev/null <<'EOF'
[client]
host=127.0.0.1
user=kapanmain_backup
password="ISI_PASSWORD_BACKUP"
EOF
sudo chmod 600 /etc/kapanmain/backup.cnf
```

3. Buat skrip pencadangan `/usr/local/bin/kapanmain-backup.sh` yang menjalankan `mysqldump --single-transaction --no-tablespaces`, memampatkan hasil ke `.sql.gz`, dan menghapus arsip yang berusia lebih dari 7 hari:

```bash
sudo tee /usr/local/bin/kapanmain-backup.sh > /dev/null <<'EOF'
#!/usr/bin/env bash
set -euo pipefail

BACKUP_DIR="/var/backups/kapanmain"
CNF_FILE="/etc/kapanmain/backup.cnf"
DB_NAME="kapanmain"
DATE_STAMP="$(date +%F)"
OUT_FILE="${BACKUP_DIR}/kapanmain-${DATE_STAMP}.sql.gz"

mkdir -p "${BACKUP_DIR}"

mysqldump --defaults-extra-file="${CNF_FILE}" \
  --single-transaction \
  --no-tablespaces \
  "${DB_NAME}" | gzip -9 > "${OUT_FILE}"

chmod 600 "${OUT_FILE}"
find "${BACKUP_DIR}" -type f -name "kapanmain-*.sql.gz" -mtime +7 -delete
EOF
sudo chmod 750 /usr/local/bin/kapanmain-backup.sh
```

4. Buat jadwal cron harian setiap pukul **02.00 WITA** di `/etc/cron.d/kapanmain-backup`:

```bash
sudo tee /etc/cron.d/kapanmain-backup > /dev/null <<'EOF'
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/sbin:/bin:/usr/sbin:/usr/bin
0 2 * * * root /usr/local/bin/kapanmain-backup.sh
EOF
sudo chmod 644 /etc/cron.d/kapanmain-backup
```

### Verifikasi Tahap (m) dan Uji Restore Singkat

Jalankan skrip cadangan secara manual, periksa berkas `.sql.gz` yang terbentuk, lalu uji pemulihan ke basis data sementara `kapanmain_restore_test`:

```bash
sudo /usr/local/bin/kapanmain-backup.sh
sudo ls -lh /var/backups/kapanmain/

sudo mysql -e "CREATE DATABASE IF NOT EXISTS kapanmain_restore_test;"
sudo bash -c "gunzip -c /var/backups/kapanmain/kapanmain-$(date +%F).sql.gz | mysql kapanmain_restore_test"
sudo mysql -e "USE kapanmain_restore_test; SHOW TABLES;"
sudo mysql -e "DROP DATABASE kapanmain_restore_test;"
```

---

## Tahap (n): Pengelolaan Snapshot VirtualBox

Selama siklus pembangunan hingga rilis akhir, kondisi VM disimpan secara bertahap menggunakan fitur **Snapshot VirtualBox** agar server dapat dikembalikan ke titik stabil kapan saja:

| Urutan | Nama Snapshot | Deskripsi Titik Pemulihan |
|---|---|---|
| 1 | `01-fresh-install` | Instalasi awal Ubuntu Server 26.04.1 LTS ARM64 selesai. |
| 2 | `02-base-secured` | Jaringan Netplan statis `192.168.56.10`, SSH key-only hardening, dan firewall UFW aktif. |
| 3 | `03-lemp-ready` | Nginx 1.28, PHP 8.5-FPM, MySQL 8.4, Node.js 22, npm 10, dan Composer 2.9 terpasang. |
| 4 | `04-laravel-ready` | Proyek Laravel 13 Livewire terpasang, database terhubung, dan situs Nginx aktif. |
| 5 | `05-roles` | Skema multi-role (`admin`, `owner`, `customer`), middleware `role`, dan autentikasi siap. |
| 6 | `05b-temaui` | Sistem tiga tema tampilan (Terang, Gelap, Sistem) dan tata letak bilah navigasi atas selesai. |
| 7 | `06-crud` | Manajemen venue, verifikasi admin, isolasi tenant, dan CRUD lapangan pemilik selesai. |
| 8 | `07-booking` | Katalog publik, komponen Livewire grid jadwal, dan `BookingService` anti-*double-booking* selesai. |
| 9 | `08-payment` | Alur unggah bukti DP, verifikasi/tolak pemilik, *scheduler* kedaluwarsa, dasbor, dan laporan CSV selesai. |
| 10 | `09-deployed` | Mode produksi, Cloudflare Quick Tunnel, skrip backup harian, dan seluruh pengujian lulus. |

Untuk mengambil snapshot dari terminal host (MacBook):

```bash
VBoxManage snapshot "kapanmain-srv" take "09-deployed" --description "Aplikasi siap produksi dengan Cloudflare Tunnel dan backup otomatis"
```

### Verifikasi Tahap (n)

Jalankan di terminal host (MacBook):

```bash
VBoxManage snapshot "kapanmain-srv" list
```

---

## Pemecahan Masalah (Troubleshooting)

### 1. Galat `413 Request Entity Too Large` Saat Mengunggah Bukti DP
- **Penyebab**: Batas ukuran *body* permintaan pada Nginx (`client_max_body_size` bawaan `1M`) atau PHP-FPM (`upload_max_filesize` bawaan `2M`) terlalu kecil, sehingga berkas dihentikan oleh Nginx sebelum mencapai validasi Laravel.
- **Solusi**:
  1. Pastikan `client_max_body_size 10M;` terdapat di dalam blok `server` pada `/etc/nginx/sites-available/kapanmain`.
  2. Pastikan `upload_max_filesize = 10M` dan `post_max_size = 12M` sudah diatur pada `/etc/php/8.5/fpm/php.ini`.
  3. Muat ulang kedua layanan:
     ```bash
     sudo systemctl restart php8.5-fpm nginx
     ```

### 2. Galat `500 touch(): Utime failed: Operation not permitted`
- **Penyebab**: Perintah `php artisan view:cache` atau `php artisan test` dijalankan sebagai pengguna `kapan`, sehingga berkas tampilan terkompilasi di `storage/framework/views/` dimiliki oleh `kapan`. Saat proses `php8.5-fpm` (yang berjalan sebagai `www-data`) mencoba memperbarui waktu modifikasi (`touch()`) berkas tersebut, sistem operasi menolak karena `www-data` bukan pemilik berkas.
- **Solusi**: Bersihkan tembolok tampilan dan jalankan ulang kompilasi tampilan sebagai pengguna `www-data`:
  ```bash
  cd /var/www/kapanmain
  php artisan view:clear
  sudo -u www-data php artisan view:cache
  ```

### 3. Galat MySQL `ERROR 1819 (HY000): Your password does not satisfy the current policy requirements`
- **Penyebab**: Komponen `validate_password` pada MySQL 8.4 menolak password yang terlalu pendek atau tidak mengandung kombinasi karakter yang disyaratkan.
- **Solusi**: Gunakan password yang terdiri dari minimal 8 karakter dengan kombinasi **huruf besar**, **huruf kecil**, **angka**, dan **simbol** (misalnya saat membuat user `kapanmain` dan `kapanmain_backup`), lalu pastikan nilai `DB_PASSWORD` di `.env` dan `password` di `/etc/kapanmain/backup.cnf` menggunakan password yang sama.

### 4. Galat `502 Bad Gateway` dari Nginx
- **Penyebab**: Layanan `php8.5-fpm` sedang berhenti atau jalur *socket* pada `fastcgi_pass` di konfigurasi Nginx tidak sesuai dengan *socket* aktual `/run/php/php8.5-fpm.sock`.
- **Solusi**:
  ```bash
  sudo systemctl status php8.5-fpm
  ls -l /run/php/php8.5-fpm.sock
  sudo systemctl restart php8.5-fpm nginx
  ```

### 5. URL Publik Cloudflare Tunnel Berganti atau Tidak Dapat Diakses
- **Penyebab**: Cloudflare Quick Tunnel tidak memerlukan akun namun menghasilkan subdomain `*.trycloudflare.com` baru setiap kali layanan `cloudflared-quick` atau VM dimulai ulang.
- **Solusi**:
  1. Jalankan perintah alias `kapanmain-url` di terminal VM untuk melihat URL aktif terbaru:
     ```bash
     kapanmain-url
     ```
  2. Jika URL lama sudah tidak merespons, mulai ulang layanan tunnel lalu periksa URL baru:
     ```bash
     sudo systemctl restart cloudflared-quick
     sleep 5 && kapanmain-url
     ```

### 6. Booking Berstatus `menunggu_pembayaran` Tidak Kedaluwarsa Otomatis
- **Penyebab**: Crontab untuk pengguna `www-data` belum terpasang, layanan `cron` tidak berjalan, atau perubahan nilai `PAYMENT_WINDOW_MINUTES` di `.env` belum dimuat ke tembolok konfigurasi (`config:cache`).
- **Solusi**:
  1. Pastikan layanan cron aktif dan entri crontab `www-data` sudah benar:
     ```bash
     sudo systemctl status cron
     sudo crontab -u www-data -l
     ```
  2. Segarkan tembolok konfigurasi setelah mengubah `.env`:
     ```bash
     cd /var/www/kapanmain
     php artisan config:cache
     ```

### 7. Pembayaran Midtrans Gagal Dimulai atau Statusnya Tidak Berubah
- **Penyebab**: Server Key atau Signature Secret Key kosong, salah, atau berasal dari lingkungan yang berbeda (Sandbox dan Production memiliki kunci sendiri), atau VM tidak dapat mengakses Midtrans.
- **Solusi**:
  1. Periksa catatan aplikasi. Kode `401` berarti Server Key salah:
     ```bash
     grep -i midtrans /var/www/kapanmain/storage/logs/laravel.log | tail
     ```
  2. Bila pembayaran berhasil tetapi notifikasi dibalas `403`, periksa `MIDTRANS_SIGNATURE_KEY`. Nilainya adalah **Signature Secret Key**, bukan Server Key.
  3. Setelah memperbaiki `.env`, jalankan `php artisan config:cache` bila memakai mode produksi, lalu klik **Cek status pembayaran** di detail booking.

### 8. VM Berhenti Merespons karena MacBook (Host) Masuk Mode Sleep
- **Penyebab**: Ketika MacBook masuk ke mode tidur (*sleep*) atau layar ditutup (*clamshell*), proses VirtualBox dihentikan sementara oleh macOS sehingga VM dan koneksi `cloudflared` ikut terputus.
- **Solusi**: Selama server VM digunakan untuk pengujian atau demonstrasi publik, jalankan perintah `caffeinate` di terminal MacBook (host) dan **jangan menutup layar MacBook**:
  ```bash
  caffeinate -ims
  ```
  Biarkan jendela terminal tersebut tetap terbuka hingga sesi selesai (tekan `Ctrl+C` untuk menghentikan).

