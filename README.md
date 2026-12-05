# Elwafa Travel

Website pemesanan tiket pesawat dan paket umrah, dengan panel admin untuk mengelola produk, pesanan, pembayaran, dan invoice. Aplikasi juga menyediakan API berversi untuk integrasi aplikasi mobile.

## Fitur utama

- Katalog tiket pesawat dan paket umrah dengan pencarian dan detail produk.
- Akun pelanggan terpisah dari akun admin; pelanggan harus memverifikasi email sebelum melakukan pemesanan.
- Pemesanan dengan kode booking, penahanan seat, kode unik transfer, upload bukti pembayaran, dan pelacakan status.
- Email pesanan baru ke admin dan pengingat pembayaran ke pelanggan.
- Verifikasi atau penolakan bukti transfer oleh admin, dengan invoice otomatis setelah pembayaran disetujui.
- Invoice manual untuk transaksi B2B, dengan nomor unik, preview/download PDF, edit detail, dan void tanpa menghapus riwayat.
- Panel admin untuk mengelola tiket, paket umrah, pesanan, pelanggan, rekening bank, dan data pendukung.
- API mobile untuk akun pelanggan, katalog, booking, pembayaran, dan pengecekan status.

Lihat [Blueprint dan Panduan Website](docs/BLUEPRINT_WEBSITE.md) untuk penjelasan alur dan arsitektur. Untuk setup dan skenario lokal, lihat [Panduan Testing Lokal](docs/TESTING_LOCAL.md).

## Teknologi

- PHP 8.3+ dan Laravel 13
- Filament 5 untuk panel admin
- Inertia.js 2 dan Vue 3 untuk website pelanggan
- MySQL untuk database utama
- Laravel Sanctum untuk autentikasi API
- Vite 8 untuk aset frontend (gunakan Node.js 22 LTS)
- DomPDF untuk pembuatan invoice PDF

## Menjalankan di komputer lokal

Pastikan PHP, Composer, Node.js 22 LTS, npm, dan MySQL tersedia.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database dan email di `.env`, lalu jalankan:

```bash
php artisan migrate --seed
php artisan storage:link
npm install
composer run dev
```

Seeder membuat data contoh dan akun admin lokal saat aplikasi berjalan dengan `APP_ENV=local`. Detail akun uji, MailHog, scheduler, dan skenario manual tersedia di [Panduan Testing Lokal](docs/TESTING_LOCAL.md).

## Aturan bisnis penting

- Batas pembayaran booking baru adalah 1 jam, kecuali batas produk yang lebih awal.
- Bukti transfer yang ditolak memberi pelanggan waktu 3 jam untuk mengunggah ulang.
- Booking yang kedaluwarsa diproses scheduler dan seat-nya dikembalikan.
- Status **Habis** pada daftar tiket dihitung dari ketersediaan seat; nilai database `active`/`inactive` tetap mengatur apakah produk diaktifkan admin.
- Nomor invoice unik dan tidak dapat diubah setelah diterbitkan.

## Menjalankan test dan build

```bash
php artisan test --compact
npm run build
```

Untuk test yang menggunakan waktu, database, dan email secara terisolasi, ikuti perintah di [Panduan Testing Lokal](docs/TESTING_LOCAL.md).
