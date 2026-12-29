<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Nominasi Peserta UPK — {{ $academicYearName }}</title>
    <style>
        @page { margin: 14mm 15mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 9px; line-height: 1.4; }
        .kop { width: 100%; border-bottom: 3px double #14533D; padding-bottom: 6px; margin-bottom: 10px; }
        .inst-name { font-size: 14px; font-weight: bold; color: #14533D; text-transform: uppercase; }
        .title { text-align: center; margin-bottom: 10px; }
        .title h2 { margin: 0; font-size: 12px; text-transform: uppercase; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .data-table th, .data-table td { border: 1px solid #CBD5E1; padding: 4px 6px; }
        .data-table th { background: #E9F3EE; color: #14533D; font-size: 8.5px; text-transform: uppercase; }
        .num { text-align: center; font-family: DejaVu Sans Mono, monospace; }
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
            @if ($logoDataUri)<td style="width: 56px;"><img src="{{ $logoDataUri }}" style="width: 48px; height: 48px;" alt="Logo"></td>@endif
            <td style="text-align: center;">
                <div class="inst-name">{{ $profile->name }}</div>
                <div style="font-size: 8.5px; color: #475569;">NPSN: {{ $profile->npsn }} &bull; {{ $profile->address }}, {{ $profile->city }}</div>
            </td>
        </tr>
    </table>
    @endif

    <div class="title">
        <h2>Daftar Nominasi &amp; Rekapitulasi Nilai Peserta Ujian Pendidikan Kesetaraan (UPK)</h2>
        <div style="font-size: 9px; color: #475569;">{{ $academicYearName }} &bull; Total Peserta Terdaftar: {{ count($rows) }} Warga Belajar</div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>No</th>
                <th>No. Peserta UPK</th>
                <th>NIS / NISN</th>
                <th>Nama Warga Belajar</th>
                <th>Program</th>
                <th>Mapel</th>
                <th>Rata Rapor</th>
                <th>Rata UPK</th>
                <th>SKK</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $idx => $row)
                <tr>
                    <td class="num">{{ $idx + 1 }}</td>
                    <td class="num">{{ $row['exam_number'] }}</td>
                    <td class="num">{{ $row['nis_local'] }} / {{ $row['nisn'] }}</td>
                    <td><strong>{{ $row['full_name'] }}</strong><br><span style="font-size: 8px; color: #64748B;">{{ $row['birth_info'] }}</span></td>
                    <td>{{ $row['program_name'] }}</td>
                    <td class="num">{{ $row['passed_subjects'] }}/{{ $row['subjects_count'] }}</td>
                    <td class="num">{{ number_format((float) $row['report_avg'], 2) }}</td>
                    <td class="num"><strong>{{ number_format((float) $row['upk_avg'], 2) }}</strong></td>
                    <td class="num">{{ $row['skk_earned'] }}</td>
                    <td>{{ $row['graduation_status'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align: center; padding: 12px; color: #64748B;">Belum ada peserta UPK tercatat pada tahun ajaran ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td></td>
            <td>
                <div>{{ $profile?->city ?? 'Bandung' }}, {{ $printedAtLabel }}</div>
                <div><strong>Ketua {{ $profile?->short_name ?? 'PKBM' }}</strong></div>
                <div class="seal-wrap">
                    @if ($stampDataUri)<img src="{{ $stampDataUri }}" class="stamp-img" alt="Stempel">@endif
                    @if ($signatureDataUri)<img src="{{ $signatureDataUri }}" class="sign-img" alt="TTD">@endif
                </div>
                <div><strong><u>{{ $profile?->headmaster_name ?? 'Ketua PKBM' }}</u></strong></div>
            </td>
        </tr>
    </table>
</body>
</html>
