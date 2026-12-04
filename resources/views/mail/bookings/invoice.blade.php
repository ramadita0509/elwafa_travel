<x-mail::message>
# Invoice Pembayaran

Terima kasih, pembayaran Anda telah kami verifikasi dan berstatus **Lunas**.

<x-mail::table>
| | |
|:--|:--|
| No. Invoice | **{{ $booking->invoice_number }}** |
| Kode booking | **{{ $booking->code }}** |
@if ($booking->pnrForCustomer())
| Kode PNR | **{{ $booking->pnrForCustomer() }}** |
@endif
| Status | **Lunas** |
| Tanggal lunas | {{ $booking->paid_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB |
| Ditagihkan kepada | {{ $booking->contact_name }} ({{ $booking->contact_phone }}) |
| Produk | {{ $booking->productLabel() }} |
@if ($booking->bookable?->departure_date)
| Keberangkatan | {{ $booking->bookable->departure_date->translatedFormat('d F Y') }} |
@endif
@if ($booking->room_type)
| Tipe kamar | {{ $booking->room_type->getLabel() }} |
@endif
| Penumpang | {{ $passengers }} |
| Harga | {{ $totalPrice }} |
| Kode unik | {{ $uniqueCode }} |
| **Total dibayar** | **{{ $amountDue }}** |
</x-mail::table>

@if ($booking->passengers->isNotEmpty())
**Daftar Penumpang:**
@foreach ($booking->passengers as $passenger)
- {{ $passenger->fullName() }} ({{ $passenger->type->getLabel() }})
@endforeach
@endif

<x-mail::button :url="$invoiceUrl">
Lihat & Cetak Invoice
</x-mail::button>

Simpan invoice ini sebagai bukti pembayaran resmi. Tim kami akan menghubungi Anda melalui WhatsApp untuk dokumen perjalanan selanjutnya.

Salam,<br>
{{ config('app.name') }}
@if (config('elwafa.ppiu_license'))
({{ config('elwafa.ppiu_license') }})
@endif
</x-mail::message>
