<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Kas Umum (BKU) — {{ $fromDate }} s.d. {{ $toDate }}</title>
    <style>
        @page { margin: 14mm 15mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 9.5px; line-height: 1.4; }
        .kop { width: 100%; border-bottom: 3px double #14533D; padding-bottom: 6px; margin-bottom: 10px; }
        .kop td { vertical-align: middle; }
        .inst-name { font-size: 14px; font-weight: bold; color: #14533D; text-transform: uppercase; }
        .title { text-align: center; margin-bottom: 10px; }
        .title h2 { margin: 0; font-size: 12px; text-transform: uppercase; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .data-table th, .data-table td { border: 1px solid #CBD5E1; padding: 4px 6px; vertical-align: top; }
        .data-table th { background: #E9F3EE; color: #14533D; font-size: 8.5px; text-transform: uppercase; }
        .num { text-align: right; font-family: DejaVu Sans Mono, monospace; white-space: nowrap; }
        .sign-table { width: 100%; margin-top: 16px; }
        .sign-table td { width: 50%; text-align: center; vertical-align: bottom; font-size: 9.5px; }
        .seal-wrap { height: 54px; position: relative; margin: 4px auto; width: 170px; }
        .stamp-img { position: absolute; left: 8px; top: 0; width: 50px; height: 50px; opacity: 0.85; }
        .sign-img { position: absolute; left: 42px; top: 6px; width: 105px; height: 44px; object-fit: contain; }
    </style>
</head>
<body>
    @if ($profile)
    <table class="kop">
        <tr>
            @if ($logoDataUri)
                <td style="width: 58px;"><img src="{{ $logoDataUri }}" style="width: 50px; height: 50px;" alt="Logo"></td>
            @endif
            <td style="text-align: center;">
                <div class="inst-name">{{ $profile->name }}</div>
                <div style="font-size: 8.5px; color: #475569;">NPSN: {{ $profile->npsn }} &bull; {{ $profile->address }}, {{ $profile->city }}</div>
            </td>
        </tr>
    </table>
    @endif

    <div class="title">
        <h2>Buku Kas Umum (BKU) — Standar Akuntansi Nonlaba ISAK 335</h2>
        <div style="font-size: 9px; color: #475569;">Akun: {{ $accountLabel }} &bull; Periode: {{ $fromDate }} s.d. {{ $toDate }}</div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 9%;">Tanggal</th>
                <th style="width: 13%;">No. Jurnal</th>
                <th style="width: 16%;">Akun Kas/Bank</th>
                <th style="width: 26%;">Uraian Transaksi</th>
                <th style="width: 12%; text-align: right;">Penerimaan (Rp)</th>
                <th style="width: 12%; text-align: right;">Pengeluaran (Rp)</th>
                <th style="width: 12%; text-align: right;">Saldo (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr style="background: #F8FAFC; font-weight: bold;">
                <td>{{ $fromDate }}</td>
                <td>SALDO-AWAL</td>
                <td>-</td>
                <td>Saldo Awal Kas / Bank Sebelum Periode</td>
                <td class="num">-</td>
                <td class="num">-</td>
                <td class="num">{{ number_format($bku['opening_balance'], 0, ',', '.') }}</td>
            </tr>
            @forelse ($bku['rows'] as $row)
                <tr>
                    <td>{{ $row['entry_date'] }}</td>
                    <td style="font-family: monospace; font-size: 8.5px;">{{ $row['entry_number'] }}</td>
                    <td>{{ $row['account_code'] }} {{ $row['account_name'] }}</td>
                    <td>{{ $row['description'] }}</td>
                    <td class="num">{{ $row['debit'] > 0 ? number_format($row['debit'], 0, ',', '.') : '-' }}</td>
                    <td class="num">{{ $row['credit'] > 0 ? number_format($row['credit'], 0, ',', '.') : '-' }}</td>
                    <td class="num">{{ number_format($row['running_balance'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 12px; color: #64748B;">Tidak ada mutasi kas pada rentang tanggal yang dipilih.</td>
                </tr>
            @endforelse
            <tr style="background: #E9F3EE; font-weight: bold;">
                <td colspan="4" style="text-align: right;">JUMLAH MUTASI &amp; SALDO AKHIR PERIODE</td>
                <td class="num">{{ number_format($bku['total_receipts'], 0, ',', '.') }}</td>
                <td class="num">{{ number_format($bku['total_disbursements'], 0, ',', '.') }}</td>
                <td class="num">{{ number_format($bku['closing_balance'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                <div>Mengetahui / Menyetujui,</div>
                <div><strong>Ketua {{ $profile?->short_name ?? 'PKBM' }}</strong></div>
                <div class="seal-wrap">
                    @if ($stampDataUri)<img src="{{ $stampDataUri }}" class="stamp-img" alt="Stempel">@endif
                    @if ($signatureDataUri)<img src="{{ $signatureDataUri }}" class="sign-img" alt="TTD">@endif
                </div>
                <div><strong><u>{{ $profile?->headmaster_name ?? 'Ketua PKBM' }}</u></strong></div>
            </td>
            <td>
                <div>{{ $profile?->city ?? 'Bandung' }}, {{ $printedAtLabel }}</div>
                <div><strong>Bendahara {{ $profile?->short_name ?? 'PKBM' }}</strong></div>
                <div class="seal-wrap"></div>
                <div><strong><u>{{ $profile?->treasurer_name ?? 'Bendahara PKBM' }}</u></strong></div>
            </td>
        </tr>
    </table>
</body>
</html>
