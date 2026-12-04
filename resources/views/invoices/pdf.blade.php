<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $booking->invoice_number ?: $booking->code }}</title>
    <style>
        @page {
            margin: 34px 38px;
        }

        body {
            color: #263445;
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        .header {
            border-bottom: 1px solid #d9e0e8;
            padding-bottom: 16px;
        }

        .logo {
            height: 58px;
            width: auto;
        }

        .right {
            text-align: right;
        }

        .status {
            background: #e8f7ef;
            border-radius: 12px;
            color: #067647;
            display: inline-block;
            font-size: 9px;
            font-weight: bold;
            padding: 6px 10px;
        }

        .label,
        .muted,
        th {
            color: #68778a;
        }

        .label {
            font-size: 8px;
            margin-bottom: 5px;
        }

        .value {
            color: #263445;
            font-weight: bold;
        }

        .invoice-number {
            color: #172b45;
            font-size: 15px;
            font-weight: bold;
            margin-top: 8px;
        }

        .pnr {
            color: #123f7a;
            font-weight: bold;
            margin-top: 5px;
        }

        h2 {
            color: #172b45;
            font-size: 13px;
            margin: 20px 0 9px;
        }

        .contact td,
        .payment-meta td {
            border: 1px solid #d9e0e8;
            padding: 10px 11px;
            vertical-align: top;
        }

        .payment-meta td {
            background: #f7f9fb;
            border-bottom-style: dashed;
            width: 50%;
        }

        .invoice-lines th {
            border-bottom: 1px solid #cbd4df;
            font-size: 8px;
            padding: 11px 8px;
            text-align: left;
        }

        .invoice-lines td {
            border-bottom: 1px solid #e1e6ed;
            padding: 11px 8px;
            vertical-align: top;
        }

        .amount {
            text-align: right;
            white-space: nowrap;
        }

        .product-name {
            color: #172b45;
            font-weight: bold;
        }

        .total-label {
            font-weight: bold;
            text-align: right;
        }

        .total-amount {
            color: #d97706;
            font-size: 15px;
            font-weight: bold;
            text-align: right;
        }

        .company {
            background: #f7f9fb;
            border-top: 1px solid #d9e0e8;
            margin-top: 20px;
        }

        .company td {
            padding: 9px 10px;
            vertical-align: top;
        }

        .footer {
            border-top: 1px solid #e1e6ed;
            color: #68778a;
            font-size: 8px;
            margin-top: 12px;
            padding-top: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td><img class="logo" src="{{ $logoPath }}" alt="El Wafa Travel"></td>
            <td class="right">
                <span class="status">PEMBAYARAN LUNAS</span>
                <div class="label" style="margin-top: 10px;">NO. INVOICE</div>
                <div class="invoice-number">{{ $booking->invoice_number ?: $booking->code }}</div>
                <div class="muted" style="margin-top: 5px;">Kode booking: {{ $booking->code }}</div>
                @if ($booking->pnrForCustomer())
                    <div class="pnr">Kode PNR: {{ $booking->pnrForCustomer() }}</div>
                @endif
            </td>
        </tr>
    </table>

    <h2>Detail Kontak</h2>
    <table class="contact">
        <tr>
            <td style="width: 34%;">
                <div class="label">Nama</div>
                <div class="value">{{ $booking->contact_name }}</div>
            </td>
            <td style="width: 38%;">
                <div class="label">Alamat Email</div>
                <div class="value">{{ $booking->contact_email ?: '—' }}</div>
            </td>
            <td style="width: 28%;">
                <div class="label">Nomor Telepon</div>
                <div class="value">{{ $booking->contact_phone }}</div>
            </td>
        </tr>
    </table>

    <h2>Detail Pembayaran</h2>
    <table class="payment-meta">
        <tr>
            <td>
                <div class="label">Waktu Pembayaran</div>
                <div class="value">{{ $booking->paid_at?->timezone('Asia/Jakarta')->translatedFormat('l, d F Y, H:i') }} WIB</div>
            </td>
            <td>
                <div class="label">Metode Pembayaran</div>
                <div class="value">
                    Transfer bank{{ $booking->paymentProofs->first()?->sender_bank ? ' · '.$booking->paymentProofs->first()->sender_bank : '' }}
                </div>
            </td>
        </tr>
    </table>

    <table class="invoice-lines">
        <thead>
            <tr>
                <th style="width: 6%;">No.</th>
                <th style="width: 19%;">Jenis Produk</th>
                <th>Deskripsi</th>
                <th class="amount" style="width: 20%;">Jumlah Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>{{ $booking->bookable instanceof \App\Models\UmrohPackage ? 'Paket Umroh' : 'Tiket Pesawat' }}</td>
                <td>
                    <div class="product-name">{{ $booking->productLabel() }}</div>
                    @if ($booking->bookable instanceof \App\Models\FlightTicket)
                        <div class="muted" style="line-height: 1.5; margin-top: 5px;">
                            Pergi · {{ $booking->bookable->departure_flight_number }} · {{ $booking->bookable->departure_date->translatedFormat('d F Y') }}<br>
                            Berangkat {{ substr($booking->bookable->departure_time, 0, 5) }} · Perkiraan tiba {{ substr($booking->bookable->arrival_time, 0, 5) }}<br>
                            Transit: {{ $booking->bookable->transit ?: 'Langsung' }}
                            @if ($booking->bookable->return_date)
                                <br>Pulang · {{ $booking->bookable->return_flight_number }} · {{ $booking->bookable->return_date->translatedFormat('d F Y') }}<br>
                                Berangkat {{ $booking->bookable->return_departure_time ? substr($booking->bookable->return_departure_time, 0, 5) : '—' }} ·
                                Perkiraan tiba {{ $booking->bookable->return_arrival_time ? substr($booking->bookable->return_arrival_time, 0, 5) : '—' }}
                            @endif
                        </div>
                    @elseif ($booking->bookable?->departure_date)
                        <div class="muted" style="margin-top: 4px;">Berangkat {{ $booking->bookable->departure_date->translatedFormat('d F Y') }}</div>
                    @endif
                    <div class="muted" style="margin-top: 4px;">
                        {{ $booking->adult_count + $booking->child_count + $booking->infant_count }} penumpang
                        @if ($booking->room_type)
                            · Kamar {{ $booking->room_type->getLabel() }}
                        @endif
                    </div>
                </td>
                <td class="amount">Rp{{ number_format($booking->total_price, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="3" class="total-label">Kode unik transfer</td>
                <td class="amount">Rp{{ number_format($booking->unique_code, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="3" class="total-label">Total Pembayaran</td>
                <td class="total-amount">Rp{{ number_format($booking->amountDue(), 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    @if ($booking->passengers->isNotEmpty())
        <h2>Daftar Penumpang</h2>
        <table class="contact">
            @foreach ($booking->passengers as $passenger)
                <tr>
                    <td>{{ $passenger->fullName() }}</td>
                    <td class="right muted">{{ $passenger->type->getLabel() }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <table class="company">
        <tr>
            <td style="width: 34%;">
                <div class="label">Nama Perusahaan</div>
                <div class="value">Elwafa Tour &amp; Travel</div>
            </td>
            <td style="width: 33%;">
                <div class="label">Nomor Telepon</div>
                <div class="value">{{ $company['whatsapp'] ?: '—' }}</div>
            </td>
            <td style="width: 33%;">
                <div class="label">Email</div>
                <div class="value">{{ $company['email'] ?: '—' }}</div>
            </td>
        </tr>
        <tr>
            <td colspan="3">
                <div class="label">Alamat</div>
                <div class="value">{{ $company['address'] ?: '—' }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">Invoice ini diterbitkan secara elektronik oleh {{ $company['name'] ?: 'Elwafa Tour &amp; Travel' }}.</div>
</body>
</html>
