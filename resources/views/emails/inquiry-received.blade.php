@php
    $typeLabel = match ($inquiry->type) {
        'group' => 'Tiket Group',
        'paket-la' => 'Paket LA',
        'request-group' => 'Request Ticket Group',
        default => $inquiry->type,
    };

    // Tanda "|" dari input pengunjung bisa merusak tabel markdown.
    $clean = fn ($value) => str_replace(['|', "\n", "\r"], [' ', ' ', ''], (string) $value);
@endphp
<x-mail::message>
# Permintaan Baru

Ada permintaan baru dari website yang perlu segera ditindaklanjuti.

<x-mail::table>
| | |
|:--|:--|
| Jenis | **{{ $typeLabel }}** |
| Tujuan / rute | **{{ $clean($inquiry->destination) }}** |
| Jumlah pax | **{{ $inquiry->pax }} pax** |
| Rencana berangkat | {{ $inquiry->travel_date?->translatedFormat('d F Y') ?? '—' }} |
| Nama | {{ $clean($inquiry->name) }} |
| WhatsApp | {{ $clean($inquiry->phone) }} |
| Email | {{ $clean($inquiry->email) ?: '—' }} |
| Dikirim | {{ $inquiry->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB |
</x-mail::table>

@if ($inquiry->message)
**Catatan dari pelanggan:**

> {{ $inquiry->message }}
@endif

@if ($whatsappUrl)
<x-mail::button :url="$whatsappUrl">
Hubungi via WhatsApp
</x-mail::button>
@endif

Balas email ini untuk menghubungi pelanggan lewat email (jika diisi), atau gunakan tombol di atas untuk langsung chat WhatsApp.

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
