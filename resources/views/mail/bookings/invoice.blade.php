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
| Ditagihkan kepada | {{ $invoice['billing_name'] }} ({{ $invoice['billing_phone'] ?: '—' }}) |
| Produk | {{ $invoice['description'] }} |
@if ($booking->bookable?->departure_date)
| Keberangkatan | {{ $booking->bookable->departure_date->translatedFormat('d F Y') }} |
@endif
@if ($booking->bookable instanceof \App\Models\FlightTicket)
| Penerbangan pergi | {{ $booking->bookable->departure_flight_number }} |
| Jam berangkat | {{ substr($booking->bookable->departure_time, 0, 5) }} |
| Perkiraan tiba | {{ substr($booking->bookable->arrival_time, 0, 5) }} |
| Transit | {{ $booking->bookable->transit ?: 'Langsung' }} |
@if ($booking->bookable->return_date)
| Penerbangan pulang | {{ $booking->bookable->return_flight_number }} |
| Jam berangkat pulang | {{ $booking->bookable->return_departure_time ? substr($booking->bookable->return_departure_time, 0, 5) : '—' }} |
| Perkiraan tiba pulang | {{ $booking->bookable->return_arrival_time ? substr($booking->bookable->return_arrival_time, 0, 5) : '—' }} |
@endif
@endif
@if ($booking->room_type)
| Tipe kamar | {{ $booking->room_type->getLabel() }} |
@endif
| Penumpang | {{ $passengers }} |
| Harga | {{ $totalPrice }} |
| Kode unik | {{ $uniqueCode }} |
| **Total dibayar** | **{{ $amountDue }}** |
</x-mail::table>

@if ($invoice['billing_email'])
Email penagih: {{ $invoice['billing_email'] }}
@endif

@if ($invoice['notes'])
Catatan invoice: {{ $invoice['notes'] }}
@endif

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
