# Panduan Deploy Elwafa Travel ke Rumahweb (Paket M)

7 Desember 2026 · Rama

## Ringkasan

Elwafa Travel bisa berjalan di hosting Rumahweb Paket M (Medium) asalkan PHP 8.3 atau lebih baru tersedia di cPanel. Itu satu-satunya syarat yang belum terkonfirmasi dari halaman paketnya. Perkiraan waktu deploy pertama: 1–2 jam.

Yang di-deploy adalah satu aplikasi Laravel 13 berisi website pelanggan (Inertia + Vue), panel admin (Filament 5), dan import Excel. Aset frontend di-build di komputer lokal, karena hosting tidak perlu menjalankan `npm`.

Struktur akhir di hosting:

- `/home/<user>/elwafa/` berisi kode aplikasi (app, vendor, storage, .env, dll). Folder ini tidak bisa diakses dari browser.
- `/home/<user>/public_html/` berisi isi folder `public` (index.php, build, css, js, images, templates). Hanya folder ini yang terbuka ke internet.

Paket M punya batas cron minimal 15 menit. Akibatnya, booking yang tidak dibayar baru dibatalkan otomatis paling lambat 15 menit setelah batas waktunya, bukan tepat waktu. Detailnya ada di [Langkah 5](#langkah-5--pasang-cron-job).

## Yang perlu disiapkan

Paket M sudah mencakup semua fitur hosting yang dibutuhkan aplikasi ini, kecuali versi PHP yang harus dicek sendiri.

| Kebutuhan aplikasi | Paket M Rumahweb | Catatan |
| --- | --- | --- |
| PHP 8.3 atau lebih baru | "Versi PHP terbaru", angka versi tidak dicantumkan | Cek di cPanel > Select PHP Version sebelum mulai |
| Ekstensi PHP: intl, gd, zip, bcmath, exif, fileinfo, mbstring, openssl, pdo_mysql, xml | Tidak dicantumkan | Aktifkan di Select PHP Version > Extensions |
| Database MySQL/MariaDB | Unlimited MariaDB, phpMyAdmin | |
| Akses SSH | Ada | Paling mudah untuk menjalankan perintah `php artisan` |
| Cron job | Ada, interval minimal 15 menit | Untuk scheduler Laravel |
| SSL | Gratis (Let's Encrypt) | |
| RAM / CPU | 2 GB, 1,5 core | Cukup untuk trafik awal |
| Inode | 250.000 | Folder `vendor` memakai sekitar 15.000–25.000 file |

Sumber: [halaman paket Rumahweb](https://www.rumahweb.com/hosting-murah/).

Siapkan juga:

- Akun cPanel (dari email aktivasi Rumahweb) dan domain yang sudah diarahkan ke hosting.
- Akun email pengirim, misalnya `noreply@domainanda.com`, dibuat di cPanel > Email Accounts. Email ini dipakai untuk verifikasi akun dan notifikasi pesanan.
- Di komputer lokal: PHP 8.3+, Composer, Node.js, dan aplikasi FTP (misalnya FileZilla) atau terminal untuk SSH.

> Sebelum membeli atau memulai, tanyakan ke CS Rumahweb: "Apakah Paket M bisa memilih PHP 8.3 atau 8.4?" Kalau belum tersedia, aplikasi tidak bisa jalan di paket ini.

## Langkah 1 — Siapkan paket di komputer lokal

Tujuannya membuat satu file zip berisi aplikasi yang sudah siap jalan, tanpa file development.

1. Pastikan kode terbaru sudah di-commit dan semua tes lulus: `php artisan test`.
2. Build aset frontend: `npm ci` lalu `npm run build`. Hasilnya ada di `public/build`.
3. Hapus file `public/hot` kalau ada. File ini hanya untuk `npm run dev`; kalau ikut ter-upload, website mencoba memuat aset dari localhost dan tampil kosong.
4. Install dependency PHP versi production: `composer install --no-dev --optimize-autoloader`.
5. Buat zip dari folder proyek, tanpa folder dan file berikut: `node_modules`, `.git`, `tests`, `.env`, `storage/logs/*.log`, `public/storage` (symlink, dibuat ulang di server).
6. Setelah zip jadi, kembalikan dependency lokal dengan `composer install` agar development tetap normal.

Contoh perintah zip di Mac/Linux, dari folder proyek:

```bash
zip -r ../elwafa-deploy.zip . -x "node_modules/*" ".git/*" "tests/*" ".env" "public/hot" "public/storage" "storage/logs/*.log"
```

Kalau Composer bisa dijalankan lewat SSH di hosting, langkah 4 boleh dilakukan di server. Zip-nya jadi jauh lebih kecil karena folder `vendor` tidak ikut. Ketersediaan Composer di Paket M belum terkonfirmasi, jadi cara di atas yang paling aman.

## Langkah 2 — Siapkan cPanel

Lakukan empat pengaturan ini sebelum upload, supaya aplikasi langsung bisa jalan.

1. **Versi PHP.** Buka cPanel > Select PHP Version. Pilih 8.3 atau versi terbaru yang tersedia (8.4/8.5), lalu klik Set as current.
2. **Ekstensi PHP.** Di halaman yang sama, buka tab Extensions. Centang: `bcmath`, `ctype`, `curl`, `dom`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `zip`. Di tab Options, naikkan `upload_max_filesize` dan `post_max_size` ke minimal 12M, karena import Excel menerima file sampai 10 MB.
3. **Database.** Buka cPanel > MySQL Databases.
    1. Buat database, misalnya `elwafa_app`. cPanel menambahkan prefix, jadi namanya menjadi `<user>_elwafa_app`.
    2. Buat user database dengan password yang kuat.
    3. Tambahkan user tersebut ke database dengan hak akses ALL PRIVILEGES.
    4. Catat nama database, user, dan password lengkap dengan prefix-nya untuk file `.env`.
4. **SSL.** Buka cPanel > SSL/TLS Status, pilih domain, klik Run AutoSSL. Tunggu sampai statusnya hijau, supaya website bisa dibuka dengan `https://`.

Kalau aplikasi dipasang di subdomain (misalnya `app.domainanda.com`), buat subdomain di cPanel > Domains dan atur document root-nya ke folder `public` aplikasi. Dengan cara itu, Langkah 3 cukup memakai folder `public` asli tanpa mengubah `index.php`.

## Langkah 3 — Upload dan susun folder

Kode aplikasi disimpan di luar `public_html`, supaya file `.env` dan kode tidak bisa dibuka dari browser.

1. Upload `elwafa-deploy.zip` ke folder home (`/home/<user>/`) lewat cPanel > File Manager atau FTP.
2. Extract ke folder baru `/home/<user>/elwafa/`.
3. Hubungkan `public_html` ke folder `public` aplikasi dengan salah satu opsi di bawah.

### Opsi A — symlink (disarankan, butuh SSH)

`public_html` dijadikan jalan pintas ke `elwafa/public`. Tidak ada file yang perlu diubah, dan update berikutnya cukup di satu folder.

```bash
cd ~
mv public_html public_html_lama
ln -s ~/elwafa/public public_html
```

Cek dengan `ls -la ~` bahwa `public_html -> /home/<user>/elwafa/public`. Kalau website tidak terbuka setelah ini, hosting tidak mengizinkan symlink untuk `public_html`. Kembalikan folder lama, lalu pakai Opsi B.

### Opsi B — kalau symlink tidak diizinkan: salin isi `public`

1. Kosongkan `public_html`. Pindahkan isinya ke folder backup dulu kalau ada file lama.
2. Salin semua isi `elwafa/public/` ke `public_html/`, termasuk file tersembunyi `.htaccess`. Di File Manager, aktifkan Settings > Show Hidden Files.
3. Edit `public_html/index.php` menjadi seperti ini:

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__.'/../elwafa/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../elwafa/vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../elwafa/bootstrap/app.php';

$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
```

Dengan Opsi B, setiap update aset (`public/build`, gambar, template Excel) juga harus disalin ulang ke `public_html`.

## Langkah 4 — Konfigurasi .env dan jalankan perintah Laravel

Semua perintah di bagian ini dijalankan lewat SSH (atau cPanel > Terminal) dari folder `~/elwafa`. Pastikan dulu `php -v` menampilkan versi yang dipilih di Langkah 2.

1. Buat file `.env` dari contoh: `cp .env.example .env`, lalu edit isinya (pakai File Manager atau `nano .env`):

    ```dotenv
    APP_ENV=production
    APP_DEBUG=false
    APP_URL=https://domainanda.com

    DB_CONNECTION=mysql
    DB_HOST=localhost
    DB_PORT=3306
    DB_DATABASE=<user>_elwafa_app
    DB_USERNAME=<user>_elwafa
    DB_PASSWORD=<password database>

    SESSION_DRIVER=database
    SESSION_SECURE_COOKIE=true
    QUEUE_CONNECTION=database
    CACHE_STORE=database

    MAIL_MAILER=smtp
    MAIL_SCHEME=smtps
    MAIL_HOST=mail.domainanda.com
    MAIL_PORT=465
    MAIL_USERNAME=noreply@domainanda.com
    MAIL_PASSWORD=<password email>
    MAIL_FROM_ADDRESS=noreply@domainanda.com
    MAIL_FROM_NAME="Elwafa Travel"
    ```

2. Jalankan perintah berikut berurutan:

    ```bash
    php artisan key:generate --force
    php artisan migrate --force
    php artisan db:seed --force
    php artisan storage:link
    php artisan optimize
    php artisan filament:optimize
    ```

    `db:seed` di production hanya mengisi data maskapai dan bandara. Data contoh tiket dan akun demo tidak ikut dibuat.

    Kalau memakai Opsi B, `storage:link` membuat link di folder yang salah. Buat link-nya manual dengan perintah di bawah. Link ini dibutuhkan untuk foto Paket LA/Visa dan logo maskapai yang di-upload dari admin.

    ```bash
    ln -s ~/elwafa/storage/app/public ~/public_html/storage
    ```

3. Atur izin folder supaya Laravel bisa menulis log, cache, dan file upload:

    ```bash
    chmod -R 775 storage bootstrap/cache
    ```

4. Buat akun admin pertama:

    ```bash
    php artisan make:filament-user
    php artisan tinker --execute 'App\Models\User::where("email", "emailadmin@domainanda.com")->update(["role" => "super_admin", "email_verified_at" => now()]);'
    ```

    Ganti `emailadmin@domainanda.com` dengan email yang diisi di perintah pertama. Perintah kedua menjadikan akun itu Super Admin dan menandai email-nya sudah terverifikasi.

Setiap kali `.env` diubah, jalankan lagi `php artisan optimize` supaya perubahannya terbaca.

## Langkah 5 — Pasang cron job

Satu cron job menjalankan scheduler Laravel, yang tugasnya membatalkan booking yang lewat batas bayar dan mengembalikan seat-nya. Tanpa cron ini, seat dari booking yang tidak dibayar tidak akan pernah kembali.

1. Lewat SSH, cari lokasi PHP yang dipakai: `which php`. Hasilnya misalnya `/opt/alt/php83/usr/bin/php` atau `/usr/local/bin/php`.
2. Buka cPanel > Cron Jobs. Pilih interval **Once Per Fifteen Minutes**, karena itu batas terkecil di Paket M.
3. Isi kolom Command (ganti path PHP dan `<user>` sesuai hasil langkah 1):

    ```bash
    cd /home/<user>/elwafa && /opt/alt/php83/usr/bin/php artisan schedule:run >> /dev/null 2>&1
    ```

Di kode, scheduler diatur jalan tiap menit. Di Paket M, scheduler hanya terpicu tiap 15 menit, jadi booking yang kedaluwarsa dibatalkan dengan jeda maksimal 15 menit. Kalau jeda ini tidak bisa diterima, pilihannya naik ke paket yang mengizinkan cron per menit atau pindah ke VPS.

Queue worker tidak dibutuhkan. Semua email notifikasi saat ini dikirim langsung, tidak lewat antrean.

## Langkah 6 — Cek setelah live

Centang semua poin ini sebelum website diumumkan ke pelanggan.

- [ ] `https://domainanda.com` terbuka dengan gembok SSL, dan beranda tampil lengkap (gambar, font, menu).
- [ ] Login admin di `https://domainanda.com/admin` berhasil dengan akun dari Langkah 4.
- [ ] Tambah satu tiket lewat admin, lalu tiket itu muncul di website.
- [ ] Unduh template di menu Import Excel, isi satu baris, lalu import berhasil.
- [ ] Upload foto di Paket LA, lalu foto tampil di website. Kalau gambar rusak, link `storage` belum benar.
- [ ] Daftar akun pelanggan baru, lalu email verifikasi diterima. Kalau tidak masuk, cek pengaturan `MAIL_*`.
- [ ] Buat satu pesanan, lalu invoice PDF bisa diunduh.
- [ ] Di cPanel > Cron Jobs, cek email laporan cron atau file `storage/logs/laravel.log` untuk memastikan tidak ada error.
- [ ] Buka URL yang tidak ada (misalnya `/tes-404`). Harus muncul halaman 404 biasa, bukan detail error. Kalau detail error muncul, `APP_DEBUG` masih `true`.

## Cara update ke versi berikutnya

1. Di lokal: `npm run build`, lalu `composer install --no-dev --optimize-autoloader`.
2. Upload file yang berubah ke `~/elwafa` (atau zip ulang dan extract, tanpa menimpa `.env` dan `storage`).
3. Kalau memakai Opsi B, salin juga isi `public` yang berubah (terutama `public/build`) ke `public_html`.
4. Lewat SSH di `~/elwafa`:

    ```bash
    php artisan down
    php artisan migrate --force
    php artisan optimize
    php artisan filament:optimize
    php artisan up
    ```

Backup database di cPanel > phpMyAdmin > Export sebelum update yang mengubah struktur database.

## Masalah umum dan solusinya

Hampir semua error pertama kali terlihat di `~/elwafa/storage/logs/laravel.log`. Buka file ini dulu sebelum mencoba solusi lain.

| Gejala | Penyebab paling mungkin | Solusi |
| --- | --- | --- |
| Halaman putih atau "500 Server Error" | Izin folder, `.env` salah, atau `APP_KEY` kosong | `chmod -R 775 storage bootstrap/cache`, cek `.env`, jalankan `php artisan key:generate --force` lalu `php artisan optimize` |
| "Your Composer dependencies require a PHP version >= 8.3" | Versi PHP di cPanel terlalu lama | Ganti versi di Select PHP Version; untuk SSH/cron, pakai path PHP yang sesuai |
| "Unable to locate file in Vite manifest" | `public/build` belum di-upload atau belum ter-build | Jalankan `npm run build` di lokal, upload ulang `public/build` (Opsi B: ke `public_html/build`) |
| Website memuat aset dari `localhost:5173` | File `public/hot` ikut ter-upload | Hapus `public/hot` (Opsi B: `public_html/hot`) |
| Tampilan admin berantakan atau tanpa CSS | Folder `public/css` dan `public/js` dari Filament tidak lengkap | Upload ulang kedua folder itu, lalu `php artisan filament:optimize` |
| Gambar upload tidak tampil (404) | Link `storage` belum ada atau salah arah | Ulangi pembuatan link di Langkah 4 |
| Selalu logout atau "419 Page Expired" | `APP_URL` tidak sama dengan domain, atau `SESSION_SECURE_COOKIE=true` tapi dibuka lewat http | Samakan `APP_URL` dengan domain https, lalu `php artisan optimize` |
| Import Excel gagal untuk file besar | Batas upload PHP terlalu kecil | Naikkan `upload_max_filesize` dan `post_max_size` di Select PHP Version > Options |
| Email tidak terkirim | Pengaturan SMTP salah | Cek `MAIL_HOST`, port 465 + `MAIL_SCHEME=smtps`, dan password akun email |
| Perubahan `.env` tidak berefek | Konfigurasi masih ter-cache | `php artisan optimize:clear` lalu `php artisan optimize` |

## Sumber

- [Rumahweb — paket hosting (spesifikasi Paket Medium)](https://www.rumahweb.com/hosting-murah/)
- [Rumahweb — Cara upload Laravel ke hosting](https://www.rumahweb.com/journal/cara-upload-laravel-ke-hosting/)
