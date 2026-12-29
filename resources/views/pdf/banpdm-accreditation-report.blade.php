<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi Data Akreditasi BAN-PDM PKBM TA {{ $summary['fiscal_year'] }}</title>
    <style>
        @page { margin: 16mm 18mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 9.5px; line-height: 1.45; }
        .kop { width: 100%; border-bottom: 3px double #14533D; padding-bottom: 8px; margin-bottom: 12px; }
        .inst-name { font-size: 14px; font-weight: bold; color: #14533D; text-transform: uppercase; }
        .title { text-align: center; margin-bottom: 12px; }
        .title h2 { margin: 0; font-size: 12px; text-transform: uppercase; }
        .section-h { font-size: 10px; font-weight: bold; color: #14533D; margin: 12px 0 6px; text-transform: uppercase; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .data-table th, .data-table td { border: 1px solid #CBD5E1; padding: 5px 7px; vertical-align: top; }
        .data-table th { background: #E9F3EE; color: #14533D; font-size: 8.8px; text-transform: uppercase; text-align: left; }
        .num { text-align: center; font-family: DejaVu Sans Mono, monospace; }
        .sign-table { width: 100%; margin-top: 18px; }
        .sign-table td { width: 50%; text-align: center; vertical-align: bottom; font-size: 9.5px; }
        .seal-wrap { height: 54px; position: relative; margin: 4px auto; width: 170px; }
        .stamp-img { position: absolute; left: 8px; top: 0; width: 52px; height: 52px; opacity: 0.85; }
        .sign-img { position: absolute; left: 42px; top: 6px; width: 105px; height: 44px; object-fit: contain; }
    </style>
</head>
<body>
    @if ($profile)
    <table class="kop">
        <tr>
            @if ($logoDataUri)<td style="width: 56px;"><img src="{{ $logoDataUri }}" style="width: 48px; height: 48px;" alt="Logo"></td>@endif
            <td style="text-align: center;">
                <div class="inst-name">{{ $profile->name }}</div>
                <div style="font-size: 8.5px; color: #475569;">NPSN: {{ $profile->npsn }} &bull; Akreditasi BAN-PDM: {{ $profile->accreditation_grade }} &bull; {{ $profile->city }}</div>
            </td>
        </tr>
    </table>
    @endif

    <div class="title">
        <h2>Laporan Eksekutif Rekapitulasi Data Instrumen Akreditasi BAN-PDM PKBM</h2>
        <div style="font-size: 9px; color: #475569;">Tahun Anggaran {{ $summary['fiscal_year'] }} &bull; Dihasilkan dari Basis Data Operasional Riil Karsa Belajar</div>
    </div>

    <div class="section-h">I. Ringkasan 8 Komponen Standar Nasional Pendidikan Nonformal</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 28%;">Komponen Standar</th>
                <th style="width: 28%;">Indikator Utama</th>
                <th style="width: 44%;">Data Riil Lembaga</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>1. Legalitas &amp; Tata Kelola</td><td>NPSN, Izin Ops. &amp; Akreditasi</td><td>NPSN {{ $profile?->npsn ?? '-' }} &bull; Izin {{ $profile?->operational_permit_number ?? '-' }} &bull; Peringkat {{ $profile?->accreditation_grade ?? '-' }}</td></tr>
            <tr><td>2. Warga Belajar &amp; Alumni</td><td>Peserta Aktif &amp; Lulusan</td><td><strong>{{ $summary['total_active_wb'] }}</strong> WB aktif &amp; <strong>{{ $summary['total_alumni'] }}</strong> alumni lulusan</td></tr>
            <tr><td>3. Pendidik &amp; Tutor</td><td>Kualifikasi S1/S2 &amp; Sertifikasi</td><td><strong>{{ $summary['s1_plus_tutors'] }}/{{ $summary['total_tutors'] }}</strong> berkualifikasi S1/S2; <strong>{{ $summary['certified_tutors'] }}</strong> bersertifikasi</td></tr>
            <tr><td>4. Proses Pembelajaran 3 Modus</td><td>Pemetaan SKK &amp; Presensi</td><td><strong>{{ $summary['active_assignments'] }}</strong> kelas mapel SKK; <strong>{{ $summary['journals_total'] }}</strong> sesi jurnal; rata-rata kehadiran <strong>{{ $summary['attendance_rate'] }}%</strong></td></tr>
            <tr><td>5. Penilaian &amp; Kelulusan</td><td>e-Rapor QR &amp; SKL Resmi</td><td><strong>{{ $summary['published_reports'] }}</strong> e-Rapor terbit resmi; <strong>{{ $summary['graduation_count'] }}</strong> SKL terverifikasi QR</td></tr>
            <tr><td>6. Sarana Prasarana &amp; TBM</td><td>Kelayakan Aset &amp; Literasi</td><td><strong>{{ $summary['facilities_good'] }}/{{ $summary['facilities_total'] }}</strong> aset kondisi baik; TBM <strong>{{ $summary['tbm_titles'] }}</strong> judul ({{ $summary['tbm_stock'] }} eks.)</td></tr>
            <tr><td>7. Akuntabilitas Dana BOP</td><td>Serapan RKAS TA {{ $summary['fiscal_year'] }}</td><td>Realisasi <strong>Rp {{ number_format($summary['bop_realized'], 0, ',', '.') }}</strong> dari pagu Rp {{ number_format($summary['bop_allocated'], 0, ',', '.') }} (<strong>{{ $summary['bop_absorption_pct'] }}%</strong>)</td></tr>
            <tr><td>8. Dampak Lulusan</td><td>Tracer Study Alumni</td><td><strong>{{ $summary['tracer_total'] }}</strong> alumni terlacak (lanjut studi, bekerja &amp; wirausaha)</td></tr>
        </tbody>
    </table>

    <div class="section-h">II. Sebaran Program Pendidikan Kesetaraan &amp; Keterampilan</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Program Pendidikan</th>
                <th class="num" style="width: 16%;">Rombel Aktif</th>
                <th class="num" style="width: 16%;">WB Aktif</th>
                <th class="num" style="width: 16%;">Alumni</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($summary['programs'] as $prog)
                <tr>
                    <td><strong>{{ $prog->name }}</strong> ({{ $prog->equivalency_label }})</td>
                    <td class="num">{{ $prog->active_groups_count }}</td>
                    <td class="num">{{ $prog->active_students_count }}</td>
                    <td class="num">{{ $prog->alumni_count }}</td>
                </tr>
            @endforeach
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
