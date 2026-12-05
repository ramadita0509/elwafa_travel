# Fitur Aplikasi Elwafa Tour & Travel

_Per 5 Desember 2026_

## Ringkasan

Elwafa adalah platform pemesanan **tiket pesawat grup** dan **paket umroh** yang terdiri dari tiga bagian: website pelanggan, panel admin, dan aplikasi Android. Ketiganya memakai satu database dan satu backend yang sama, jadi data pesanan selalu sinkron di semua perangkat.

## Website pelanggan

- **Katalog tiket pesawat grup**: cari dan filter berdasarkan rute, maskapai, dan tanggal, lengkap dengan detail jadwal pergi-pulang dan transit.
- **Katalog paket umroh**: detail paket, hotel Makkah dan Madinah, durasi, dan pilihan tipe kamar.
- **Pemesanan online**: isi data pemesan dan penumpang (dewasa, anak, bayi).
- **Pembayaran transfer bank** dengan kode unik, sehingga transfer mudah dicocokkan.
- **Upload bukti transfer** dan pembatalan pesanan langsung dari website.
- **Cek booking tanpa login**, cukup dengan kode booking.
- **Halaman "Booking Saya"** untuk melihat status semua pesanan.
- **Invoice online + unduh PDF**, termasuk kode PNR setelah lunas.
- **Notifikasi** di website dan email saat status pesanan berubah.
- **Akun pelanggan**: daftar, login, verifikasi email, dan two-factor authentication (2FA).

## Panel admin

- **Dashboard** ringkasan pesanan dan penjualan.
- **Kelola inventori**: tiket pesawat grup (PNR, seat, jadwal) dan paket umroh.
- **Import inventori dari Excel** sekaligus, lengkap dengan validasi dan deteksi duplikat.
- **Verifikasi pembayaran**: cek bukti transfer, lalu setujui atau tolak dengan alasan.
- **Kelola booking dan pelanggan**, termasuk pencarian berdasarkan PNR.
- **Invoice**: buat, preview, unduh PDF, dan void invoice.
- **Export data ke Excel/CSV** dan aksi massal (edit atau hapus banyak data sekaligus).
- **Master data**: maskapai, bandara, rekening bank, dan pengguna admin.

## Aplikasi Android

- **Daftar dan login akun**, dengan sesi tersimpan aman di perangkat.
- **Katalog tiket pesawat dan paket umroh**, dengan pencarian dan filter.
- **Pesan langsung dari aplikasi**, termasuk data penumpang.
- **Upload bukti transfer** dari kamera atau galeri.
- **Daftar dan detail pesanan**, menampilkan status dan kode PNR yang bisa disalin.
- **E-Voucher** berisi kode booking, PNR, dan jadwal penerbangan, yang bisa dibagikan atau disimpan sebagai gambar.
- **Cek booking** dengan kode booking.
- **Chat CS via WhatsApp** dengan pesan yang sudah terisi otomatis.
- **Profil perusahaan**: kontak, alamat, dan izin PPIU.

## Teknologi

| Bagian | Teknologi |
| --- | --- |
| Backend | Laravel (PHP 8.5) |
| Website pelanggan | Inertia.js + Vue + Tailwind CSS |
| Panel admin | Filament |
| Aplikasi Android | Flutter (Riverpod, Dio, GoRouter) |
| Integrasi mobile | REST API v1 dengan autentikasi token (Laravel Sanctum) |
| Dokumen | Invoice PDF (DomPDF), import/export Excel (PhpSpreadsheet) |
| Kualitas | Automated test (PHPUnit untuk backend, flutter_test untuk Android) |

Karena memakai Flutter, aplikasi mobile ini juga bisa dikembangkan ke iOS tanpa menulis ulang dari nol.
