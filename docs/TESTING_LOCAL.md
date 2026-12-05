# Menjalankan & Mengetes Elwafa Travel di Lokal

Panduan ini untuk developer yang ingin menjalankan aplikasi di komputer sendiri dan mencoba alur utamanya: daftar akun, verifikasi email, booking, upload bukti transfer, verifikasi admin, dan notifikasi email.

## 1. Kebutuhan

- PHP 8.3+ (proyek saat ini diuji dengan PHP 8.5), Composer
- Node.js 22 LTS + npm
- MySQL (database `elwafa_travel`)
- [MailHog](https://github.com/mailhog/MailHog) untuk menangkap email: `brew install mailhog`

## 2. Setup pertama kali

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database di `.env` (`DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`), lalu:

```bash
php artisan migrate --seed
php artisan storage:link
```

`--seed` mengisi data contoh saat `APP_ENV=local`:

| Data | Isi |
|---|---|
| Maskapai & bandara | Daftar maskapai (termasuk EgyptAir) dan bandara |
| Tiket pesawat & paket umroh | Contoh jadwal yang bisa dipesan |
| Akun admin | `admin@elwafa.test` / `password` (Super Admin) |

`storage:link` wajib supaya foto bandara, foto paket umroh, dan bukti transfer bisa tampil.

## 3. Menyalakan aplikasi

```bash
composer run dev
```

Perintah ini menjalankan sekaligus:

- web server di http://localhost:8000
- queue worker
- log viewer (`pail`)
- Vite (hot reload untuk Vue/Tailwind)

Biarkan terminal ini terbuka selama mengetes.

## 4. Mengetes email dengan MailHog

Semua email aplikasi (verifikasi email, notifikasi pesanan ke admin, pengingat pembayaran pelanggan, reset kata sandi) ditangkap oleh MailHog. **Tidak ada email yang benar-benar terkirim ke luar**, jadi aman memakai alamat email apa pun.

1. Jalankan MailHog di terminal terpisah dan biarkan terbuka:

   ```bash
   mailhog
   ```

2. Atur bagian email di `.env`:

   ```dotenv
   MAIL_MAILER=smtp
   MAIL_HOST=127.0.0.1
   MAIL_PORT=1025
   MAIL_USERNAME=null
   MAIL_PASSWORD=null
   MAIL_FROM_ADDRESS="noreply@elwafatravel.test"
   MAIL_FROM_NAME="${APP_NAME}"
   ```

3. Bersihkan cache konfigurasi:

   ```bash
   php artisan config:clear
   ```

4. Buka inbox MailHog di **http://localhost:8025**.

> Tidak mau memasang MailHog? Pakai `MAIL_MAILER=log`. Email tidak dikirim, tapi isinya ditulis ke `storage/logs/laravel.log`. Link verifikasi bisa disalin dari sana.

## 5. Skenario yang perlu dites

### a. Daftar akun & verifikasi email

1. Buka http://localhost:8000/register, lalu daftar dengan email bebas, misalnya `jamaah@contoh.test`.
2. Setelah daftar, Anda diarahkan ke halaman **"Cek email Anda"**.
3. Coba buka halaman pesan tiket. Anda akan dikembalikan ke halaman verifikasi, karena akun yang belum terverifikasi tidak bisa memesan.
4. Buka MailHog (http://localhost:8025), buka email **"Verifikasi email Anda"**, lalu klik **Verifikasi Email**.
5. Akun sekarang terverifikasi dan bisa memesan.
6. Opsional: di halaman verifikasi, klik **Kirim Ulang Email Verifikasi**. Email baru akan masuk ke MailHog.

### b. Booking & notifikasi email

1. Login sebagai pelanggan yang sudah terverifikasi.
2. Pilih tiket di beranda atau di menu **Tiket Pesawat**, lalu klik **Pesan** dan isi data penumpang.
3. Setelah booking dibuat, Anda diarahkan ke halaman detail booking. Di sana tampil kode booking, total transfer (sudah termasuk kode unik), dan batas bayar.
4. Di MailHog, admin dan super admin menerima email **"Pesanan baru EWF-…"** berisi detail pesanan dan tombol **Lihat di Panel Admin**.
5. Pelanggan menerima email pengingat berisi jumlah transfer, batas bayar, dan tombol untuk melihat detail booking. Email dikirim ke alamat kontak booking; bila kosong, sistem menggunakan email akun pelanggan.

Ulangi untuk **Paket Umrah** (pilih tipe kamar). Batas awal pembayaran adalah 1 jam.

### c. Upload bukti transfer & verifikasi admin

1. Pastikan sudah ada rekening bank. Login ke http://localhost:8000/admin, buka **Pengaturan → Rekening Bank**, lalu tambahkan satu rekening.
2. Sebagai pelanggan, buka **Booking Saya**, pilih booking, lalu upload gambar apa saja sebagai bukti transfer.
3. Sebagai admin, buka **Pesanan**, pilih booking tersebut, lalu klik **Verifikasi lunas** atau **Tolak bukti**. Status booking di sisi pelanggan akan ikut berubah.

### d. Lupa kata sandi

1. Di halaman login, klik **Lupa kata sandi?** dan masukkan email akun.
2. Buka email **"Atur Ulang Kata Sandi"** di MailHog, klik tombolnya, lalu buat kata sandi baru.

### e. Cek booking tanpa login

Di beranda, isi **kode booking** dan **nomor HP** pemesan di kotak "Sudah pesan? Cek status booking".

### f. Booking kedaluwarsa

Booking yang belum dibayar dalam 1 jam otomatis kedaluwarsa dengan status **Gagal bayar**, dan seat-nya dikembalikan. Bukti transfer yang ditolak memberi waktu 3 jam untuk unggah ulang. Untuk mencoba tanpa menunggu:

```bash
php artisan bookings:expire
```

Di server, Laravel scheduler harus dijalankan setiap menit. Untuk mencobanya di lokal, jalankan perintah berikut di terminal terpisah:

```bash
php artisan schedule:work
```

### g. Panel admin

- Login: http://localhost:8000/admin, dengan akun `admin@elwafa.test` / `password`.
- Coba juga menu **Import Excel** memakai template di halaman tersebut (`public/templates/template-import-elwafa.xlsx`).
- Di menu **Invoice**, buat invoice manual, lihat preview/download PDF, atau void invoice untuk menyimpan riwayat pembatalan.
- Pada daftar **Tiket Pesawat**, tiket dengan sisa seat 0 tampil sebagai **Habis** dan dapat dicari melalui filter status.

## 6. Mengetes API mobile

Semua endpoint ada di bawah `http://localhost:8000/api/v1`. Contoh dengan `curl`:

```bash
# Daftar. Email verifikasi masuk ke MailHog dan respons berisi token.
curl -s -X POST http://localhost:8000/api/v1/auth/register \
  -H 'Accept: application/json' \
  -d name='Uji Mobile' -d email='mobile@contoh.test' -d phone='081200000000' \
  -d password='rahasia-sekali-123' -d password_confirmation='rahasia-sekali-123' \
  -d device_name='Laptop'

TOKEN='isi-token-dari-respons-di-atas'

# Data akun, termasuk status "email_verified"
curl -s http://localhost:8000/api/v1/me -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"

# Kirim ulang email verifikasi
curl -s -X POST http://localhost:8000/api/v1/auth/email/verification-notification \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

Selama email belum diverifikasi, membuat booking dan upload bukti transfer lewat API mengembalikan **403**. Klik link verifikasi di MailHog dulu. Kalau diminta login di browser, login dengan akun yang sama.

## 7. Menjalankan automated test

```bash
php artisan test --compact
```

Test memakai database terpisah dan memalsukan pengiriman email, jadi tidak perlu MailHog dan tidak mengubah data lokal Anda. Untuk menjalankan satu file saja:

```bash
php artisan test --compact tests/Feature/FlightBookingTest.php
```

## 8. Masalah umum

| Gejala | Solusi |
|---|---|
| Email tidak muncul di MailHog | Pastikan `mailhog` masih berjalan, `.env` sudah benar, lalu `php artisan config:clear`. |
| Error "Connection refused" saat daftar/booking | MailHog belum jalan padahal `MAIL_MAILER=smtp`. Nyalakan `mailhog`, atau ganti ke `MAIL_MAILER=log`. |
| Logo di email tidak tampil | Wajar di lokal. Logo memakai `APP_URL`, dan di server dengan domain publik logo akan tampil. |
| Foto / bukti transfer tidak tampil | Jalankan `php artisan storage:link`. |
| Perubahan tampilan tidak muncul | Pastikan `composer run dev` berjalan, atau jalankan `npm run build`. |
| Tidak bisa memesan setelah daftar | Email belum diverifikasi. Klik link di MailHog. |
