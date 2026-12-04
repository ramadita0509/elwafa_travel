<x-mail::message>
# Pesanan baru masuk

Ada pesanan baru dari **{{ $booking->contact_name }}** yang menunggu pembayaran.

<x-mail::table>
| | |
|:--|:--|
| Kode booking | **{{ $booking->code }}** |
| Produk | {{ $booking->productLabel() }} |
@if ($booking->room_type)
| Tipe kamar | {{ $booking->room_type->getLabel() }} |
@endif
| Penumpang | {{ $passengers }} |
| Total transfer | **{{ $amountDue }}** |
| Batas bayar | {{ $booking->expires_at?->format('d/m/Y H:i') }} WIB |
| Pemesan | {{ $booking->contact_name }} |
| No. WhatsApp | {{ $booking->contact_phone }} |
| Email | {{ $booking->contact_email ?? $booking->customer?->email ?? '-' }} |
@if ($booking->notes)
| Catatan | {{ $booking->notes }} |
@endif
</x-mail::table>

<x-mail::button :url="$adminUrl">
Lihat di Panel Admin
</x-mail::button>

Seat sudah ditahan sampai batas bayar. Setelah pelanggan mengunggah bukti transfer, verifikasi pembayarannya di panel admin.

Salam,<br>
Sistem {{ config('app.name') }}
</x-mail::message>
