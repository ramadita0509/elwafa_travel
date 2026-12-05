# Blueprint dan Panduan Website Elwafa Travel

Dokumen ini merangkum fungsi website dan alur bisnisnya untuk bahan presentasi, onboarding, atau penjelasan kepada pihak lain.

## Penjelasan singkat

Elwafa Travel adalah platform pemesanan tiket pesawat dan paket umrah. Pelanggan dapat mencari produk, membuat booking, membayar melalui transfer bank, dan mengunggah bukti pembayaran. Admin mengelola produk dan memverifikasi pembayaran melalui panel khusus. Invoice diterbitkan setelah pembayaran disetujui, dan admin juga dapat membuat invoice manual untuk transaksi B2B.

## Siapa yang menggunakan sistem?

| Pengguna | Akses dan tanggung jawab |
|---|---|
| Pelanggan website | Mencari produk, membuat booking, membayar, mengunggah bukti transfer, dan melihat status booking. |
| Pelanggan aplikasi mobile | Mengakses fungsi pelanggan melalui API dengan token. Email harus diverifikasi sebelum membuat booking atau mengunggah bukti transfer. |
| Admin / Super Admin | Masuk melalui `/admin`, mengelola katalog, pelanggan, pesanan, rekening bank, dan invoice. |

Akun pelanggan dan akun admin disimpan serta diautentikasi secara terpisah. Akun admin tidak masuk melalui login aplikasi mobile.

## Alur utama pelanggan

1. Pelanggan melihat katalog **Tiket Pesawat** atau **Paket Umrah**, lalu mencari jadwal dan memilih produk.
2. Pelanggan mendaftar atau login. Email harus diverifikasi sebelum dapat memesan.
3. Pelanggan mengisi kontak dan data penumpang; untuk paket umrah, pelanggan juga memilih tipe kamar.
4. Sistem membuat kode booking, menghitung total transfer termasuk kode unik, menahan seat, dan menetapkan batas pembayaran 1 jam. Jika produk memiliki batas pelunasan yang lebih awal, batas itu yang digunakan.
5. Sistem mengirim email pesanan baru kepada admin dan email pengingat pembayaran kepada pelanggan. Pengingat berisi jumlah transfer, tenggat, dan tautan ke detail booking.
6. Pelanggan mentransfer pembayaran ke rekening yang tersedia, lalu mengunggah bukti transfer.
7. Admin memeriksa bukti transfer:
   - Jika disetujui, booking menjadi **Lunas**, invoice booking dibuat, dan pelanggan menerima pemberitahuan invoice.
   - Jika ditolak, pelanggan menerima alasan penolakan dan mendapat 3 jam untuk mengunggah bukti yang benar.
8. Pelanggan dapat memantau booking melalui **Booking Saya**. Pengecekan tanpa login juga tersedia dengan kode booking dan nomor WhatsApp.

## Status booking dan pembayaran

| Status booking | Arti |
|---|---|
| Menunggu Pembayaran | Booking dibuat; pelanggan belum mengirim bukti transfer. Batas awal 1 jam. |
| Menunggu Verifikasi | Bukti transfer telah dikirim dan menunggu pemeriksaan admin. |
| Lunas | Pembayaran disetujui; seat tetap terpakai dan invoice tersedia. |
| Dibatalkan | Booking dibatalkan; seat yang ditahan dikembalikan. |
| Gagal bayar | Batas pembayaran terlewati; booking kedaluwarsa dan seat dikembalikan. |

Status bukti transfer dikelola terpisah: **Menunggu**, **Disetujui**, atau **Ditolak**. Scheduler menjalankan pemeriksaan booking kedaluwarsa setiap menit. Perintah yang digunakan adalah `bookings:expire`.

## Apa arti status “Habis” pada tiket?

Di daftar admin, tiket dengan sisa seat 0 ditampilkan sebagai **Habis**. Label ini dihitung dari jumlah seat, bukan nilai status yang disimpan di database:

- `active` / **Aktif**: produk diaktifkan admin untuk ditampilkan.
- `inactive` / **Nonaktif**: produk dinonaktifkan admin.
- **Habis**: tiket aktif yang sudah tidak memiliki seat tersisa.

Karena **Habis** bersifat otomatis, pilihan edit tetap hanya **Aktif** dan **Nonaktif**. Bila seat tersedia kembali, misalnya booking dibatalkan, label dapat kembali menjadi **Aktif**. Daftar tiket admin menyediakan filter untuk **Aktif**, **Habis**, dan **Nonaktif**.

## Alur dan fungsi admin

Panel admin berada di `/admin` dan menyediakan:

- **Tiket Pesawat**: mengelola jadwal, maskapai, rute, harga, seat, dan status publik.
- **Paket Umrah**: mengelola jadwal, tipe kamar, harga, dan kapasitas.
- **Pesanan**: melihat detail pelanggan dan penumpang, memeriksa bukti transfer, menyetujui atau menolak pembayaran.
- **Pelanggan**: melihat akun pelanggan yang terpisah dari akun admin.
- **Rekening Bank**: mengelola rekening yang ditampilkan sebagai tujuan transfer.
- **Invoice**: membuat dan mengelola invoice booking maupun invoice manual.
- **Data pendukung**: mengelola maskapai dan bandara; tersedia juga halaman import inventori.

## Invoice

- Saat pembayaran booking disetujui, sistem membuat invoice yang terhubung ke booking.
- Admin dapat membuat invoice manual, misalnya untuk transaksi B2B atau pemesanan di luar aplikasi. Invoice manual dapat memiliki beberapa item.
- Nomor invoice unik dan tidak dapat diedit atau digunakan kembali.
- Invoice dapat diedit pada detail penagihannya dan dapat di-void. Invoice yang di-void tetap disimpan sebagai riwayat.
- Preview dan download PDF admin menggunakan nomor invoice pada URL, yaitu `/admin/invoices/{nomor-invoice}/preview`.

## Aplikasi mobile dan API

API menggunakan prefix `/api/v1`. Secara ringkas, API menyediakan:

- Registrasi, login pelanggan, logout, dan pengiriman ulang email verifikasi.
- Katalog tiket pesawat dan paket umrah, opsi pencarian, serta filter/facet.
- Pembuatan dan pengecekan booking, pembatalan sesuai izin, dan upload bukti transfer.
- Informasi rekening bank, perusahaan, destinasi, dan kredit foto.

API pelanggan yang memerlukan identitas menggunakan token Laravel Sanctum. Membuat booking dan mengunggah bukti pembayaran juga memerlukan email yang sudah diverifikasi.

## Peta teknis

```mermaid
flowchart LR
    Browser["Browser pelanggan<br/>Inertia + Vue"] --> Web["Laravel web"]
    Admin["Panel admin<br/>Filament"] --> Web
    Mobile["Aplikasi mobile"] --> API["Laravel API v1<br/>Sanctum"]
    API --> Actions["Actions dan controllers"]
    Web --> Actions
    Actions --> Models["Model dan database"]
    Actions --> Notifications["Notifikasi"]
    Notifications --> Email["Email pelanggan/admin"]
    Scheduler["Laravel scheduler"] --> Expirer["bookings:expire"]
    Expirer --> Models
```

### Komponen utama

| Komponen | Tanggung jawab |
|---|---|
| `routes/web.php` | Halaman website pelanggan dan route preview/download invoice admin. |
| `routes/api.php` | Endpoint mobile di bawah `/api/v1`. |
| `app/Http/Controllers` | Mengatur request web dan API serta menyiapkan response. |
| `app/Actions/Bookings` | Logika pembuatan booking, pembayaran, pembatalan, dan pemrosesan bukti transfer. |
| `app/Models` | Entitas data seperti pelanggan, tiket, paket umrah, booking, bukti transfer, dan invoice. |
| `app/Filament/Resources` | Tabel, formulir, dan aksi yang digunakan panel admin. |
| `resources/js/Pages` | Halaman Vue yang dirender melalui Inertia. |
| `database/migrations` | Skema database yang dapat diterapkan melalui Artisan. |

### Entitas data inti

- **Customer**: akun pelanggan website dan mobile.
- **User**: akun admin dan super admin.
- **FlightTicket / UmrohPackage**: produk yang memiliki jadwal dan kapasitas seat.
- **Booking**: pemesan, produk, jumlah penumpang, nilai transfer, tenggat, dan status.
- **BookingPassenger**: rincian tiap penumpang.
- **PaymentProof**: file dan status pemeriksaan bukti transfer.
- **Invoice**: invoice yang terkait booking atau invoice manual.
- **BankAccount**, **Airline**, dan **Airport**: data pendukung transaksi dan katalog.

## Cara menjalankan demo presentasi

Urutan demo yang mudah diikuti:

1. Tampilkan katalog tiket atau paket umrah dan lakukan pencarian.
2. Masuk sebagai pelanggan, lalu buat booking dan tunjukkan kode serta tenggat bayar.
3. Tunjukkan email pesanan baru yang diterima admin dan email pengingat pelanggan.
4. Unggah bukti transfer sebagai pelanggan.
5. Masuk ke panel admin, buka pesanan, lalu setujui atau tolak bukti.
6. Jika disetujui, tunjukkan invoice dan file PDF; jika ditolak, tunjukkan alasan serta tenggat unggah ulang.
7. Tunjukkan menu Invoice untuk membuat invoice manual B2B dan filter status **Habis** pada daftar tiket.

## Menjalankan dan menguji secara lokal

Prasyarat, setup database, akun uji, konfigurasi MailHog, serta perintah testing dijelaskan di [Panduan Testing Lokal](TESTING_LOCAL.md). Untuk memastikan booking kedaluwarsa otomatis, jalankan scheduler di lingkungan lokal dengan `php artisan schedule:work`; pada server, Laravel scheduler harus dipanggil setiap menit.
