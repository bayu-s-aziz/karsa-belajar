<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap SPJ / LPJ Dana BOP Kesetaraan TA {{ $fiscalYear }}</title>
    <style>
        @page { margin: 14mm 15mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 9.2px; line-height: 1.4; }
        .kop { width: 100%; border-bottom: 3px double #14533D; padding-bottom: 6px; margin-bottom: 10px; }
        .inst-name { font-size: 14px; font-weight: bold; color: #14533D; text-transform: uppercase; }
        .title { text-align: center; margin-bottom: 10px; }
        .title h2 { margin: 0; font-size: 12px; text-transform: uppercase; }
        .section-h { font-size: 10px; font-weight: bold; color: #14533D; margin: 10px 0 5px; text-transform: uppercase; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .data-table th, .data-table td { border: 1px solid #CBD5E1; padding: 4px 6px; vertical-align: top; }
        .data-table th { background: #E9F3EE; color: #14533D; font-size: 8.5px; text-transform: uppercase; }
        .num { text-align: right; font-family: DejaVu Sans Mono, monospace; white-space: nowrap; }
        .sign-table { width: 100%; margin-top: 14px; }
        .sign-table td { width: 50%; text-align: center; vertical-align: bottom; font-size: 9.5px; }
        .seal-wrap { height: 52px; position: relative; margin: 4px auto; width: 170px; }
        .stamp-img { position: absolute; left: 8px; top: 0; width: 50px; height: 50px; opacity: 0.85; }
        .sign-img { position: absolute; left: 42px; top: 6px; width: 105px; height: 42px; object-fit: contain; }
    </style>
</head>
<body>
    @if ($profile)
    <table class="kop">
        <tr>
            @if ($logoDataUri)
                <td style="width: 56px;"><img src="{{ $logoDataUri }}" style="width: 48px; height: 48px;" alt="Logo"></td>
            @endif
            <td style="text-align: center;">
                <div class="inst-name">{{ $profile->name }}</div>
                <div style="font-size: 8.5px; color: #475569;">NPSN: {{ $profile->npsn }} &bull; {{ $profile->address }}, {{ $profile->city }}</div>
            </td>
        </tr>
    </table>
    @endif

    <div class="title">
        <h2>Rekapitulasi Realisasi RKAS &amp; Surat Pertanggungjawaban (SPJ/LPJ) Dana BOP Kesetaraan</h2>
        <div style="font-size: 9px; color: #475569;">Tahun Anggaran {{ $fiscalYear }} &bull; Total Pencairan Diterima: Rp {{ number_format($totalGrants, 0, ',', '.') }} &bull; Serapan RKAS: {{ number_format($absorptionPercent, 2) }}%</div>
    </div>

    <div class="section-h">I. Realisasi Penggunaan Dana BOP per Pos Juknis RKAS</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 10%;">Kode Pos</th>
                <th style="width: 30%;">Uraian Komponen RKAS</th>
                <th style="width: 20%;">Akun Beban ISAK 335</th>
                <th style="width: 13%; text-align: right;">Pagu RKAS (Rp)</th>
                <th style="width: 13%; text-align: right;">Realisasi (Rp)</th>
                <th style="width: 14%; text-align: right;">Sisa Pagu (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($budgetItems as $item)
                <tr>
                    <td style="font-family: monospace; font-weight: bold;">{{ $item->component_code }}</td>
                    <td>{{ $item->component_name }}</td>
                    <td>{{ $item->expenseAccount?->code }} — {{ $item->expenseAccount?->name }}</td>
                    <td class="num">{{ number_format((float) $item->allocated_amount, 0, ',', '.') }}</td>
                    <td class="num">{{ number_format((float) $item->realized_amount, 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($item->remainingBudget(), 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr style="background: #E9F3EE; font-weight: bold;">
                <td colspan="3" style="text-align: right;">TOTAL ANGGARAN &amp; REALISASI BOP TA {{ $fiscalYear }}</td>
                <td class="num">{{ number_format($totalAllocated, 0, ',', '.') }}</td>
                <td class="num">{{ number_format($totalRealized, 0, ',', '.') }}</td>
                <td class="num">{{ number_format($totalRemaining, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section-h">II. Rincian Bukti Pengeluaran Sah (SPJ BOP)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 13%;">No. Bukti SPJ</th>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 11%;">Pos RKAS</th>
                <th style="width: 18%;">Penerima / Toko</th>
                <th style="width: 34%;">Uraian Belanja</th>
                <th style="width: 14%; text-align: right;">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($expenditures as $exp)
                <tr>
                    <td style="font-family: monospace;">{{ $exp->voucher_number }}</td>
                    <td>{{ $exp->expenditure_date->toDateString() }}</td>
                    <td style="font-family: monospace;">{{ $exp->budgetItem?->component_code }}</td>
                    <td>{{ $exp->recipient_name }}</td>
                    <td>{{ $exp->description }}</td>
                    <td class="num">{{ number_format((float) $exp->amount, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 10px; color: #64748B;">Belum ada realisasi belanja BOP sah pada tahun anggaran ini.</td>
                </tr>
            @endforelse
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
