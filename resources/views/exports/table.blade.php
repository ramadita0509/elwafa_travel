<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 28px 30px; }
        body { color: #263445; font-family: DejaVu Sans, sans-serif; font-size: 8.5px; }
        table { border-collapse: collapse; width: 100%; }
        .header td { vertical-align: middle; }
        .logo { height: 40px; width: auto; }
        .right { text-align: right; }
        h1 { color: #1b2a4a; font-size: 15px; margin: 0; }
        .muted { color: #6b7a8c; }
        .data { margin-top: 14px; }
        .data th { background: #1b2a4a; color: #ffffff; font-weight: bold; padding: 6px 5px; text-align: left; }
        .data td { border-bottom: 1px solid #e3e8ef; padding: 5px; vertical-align: top; }
        .data tr:nth-child(even) td { background: #f6f8fb; }
        .empty { color: #6b7a8c; padding: 18px; text-align: center; }
        .footer { color: #6b7a8c; margin-top: 10px; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                @if (is_file($logoPath))
                    <img class="logo" src="{{ $logoPath }}" alt="{{ $companyName }}">
                @else
                    <strong>{{ $companyName }}</strong>
                @endif
            </td>
            <td class="right">
                <h1>{{ $title }}</h1>
                <div class="muted">{{ $period }}</div>
                <div class="muted">Diexport {{ now()->translatedFormat('d M Y H:i') }}</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                @foreach ($headings as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    @foreach ($row as $value)
                        <td>{{ is_int($value) ? number_format($value, 0, ',', '.') : ($value ?? '-') }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ count($headings) + 1 }}">Tidak ada data pada rentang ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Total {{ count($rows) }} data</div>
</body>
</html>
