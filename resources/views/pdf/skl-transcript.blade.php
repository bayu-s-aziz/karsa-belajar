<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>SKL &amp; Transkrip Nilai - {{ $record->student?->full_name }}</title>
    <style>
        @page { margin: 16mm 18mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 10.5px; line-height: 1.5; }
        .kop { width: 100%; border-bottom: 3px double #14533D; padding-bottom: 8px; margin-bottom: 14px; }
        .kop td { vertical-align: middle; }
        .logo-cell { width: 68px; }
        .logo-img { width: 60px; height: 60px; object-fit: contain; }
        .kop-text { text-align: center; }
        .parent-title { font-size: 10px; text-transform: uppercase; color: #334155; }
        .inst-name { font-size: 16px; font-weight: bold; color: #14533D; text-transform: uppercase; margin: 2px 0; }
        .inst-meta { font-size: 8.8px; color: #475569; }
        .doc-title { text-align: center; margin: 12px 0 14px; }
        .doc-title h2 { margin: 0; font-size: 13px; text-transform: uppercase; text-decoration: underline; }
        .doc-number { font-size: 10px; color: #334155; margin-top: 3px; }
        .identity { width: 100%; border-collapse: collapse; margin: 10px 0 14px; }
        .identity td { padding: 3px 6px; font-size: 10px; }
        .identity td.lbl { width: 32%; color: #475569; }
        .decision-banner { text-align: center; border: 2px solid #14533D; background: #E9F3EE; color: #14533D; padding: 8px; font-size: 13px; font-weight: bold; letter-spacing: 1px; margin: 12px 0; }
        .trans-table { width: 100%; border-collapse: collapse; margin: 10px 0 14px; }
        .trans-table th, .trans-table td { border: 1px solid #CBD5E1; padding: 5px 7px; font-size: 9.5px; }
        .trans-table th { background: #14533D; color: #FFFFFF; text-align: left; font-size: 9px; text-transform: uppercase; }
        .num { text-align: center; font-weight: bold; }
        .sign-table { width: 100%; margin-top: 18px; }
        .sign-table td { vertical-align: bottom; }
        .qr-cell { width: 46%; font-size: 8.5px; color: #475569; }
        .qr-img { width: 78px; height: 78px; border: 1px solid #E2E8F0; padding: 3px; background: #FFFFFF; }
        .sign-cell { width: 54%; text-align: center; font-size: 10px; }
        .seal-wrap { height: 68px; position: relative; margin: 4px auto; width: 200px; }
        .stamp-img { position: absolute; left: 16px; top: 2px; width: 62px; height: 62px; opacity: 0.85; }
        .sign-img { position: absolute; left: 52px; top: 8px; width: 120px; height: 52px; object-fit: contain; }
        .footer-note { margin-top: 16px; padding-top: 6px; border-top: 1px solid #E2E8F0; font-size: 8.2px; color: #64748B; text-align: center; }
    </style>
</head>
<body>
    @if ($profile)
    <table class="kop">
        <tr>
            @if ($logoDataUri)
                <td class="logo-cell"><img src="{{ $logoDataUri }}" class="logo-img" alt="Logo"></td>
            @endif
            <td class="kop-text">
                @if ($profile->letterhead_institution_parent)
                    <div class="parent-title">{{ $profile->letterhead_institution_parent }}</div>
                @endif
                <div class="inst-name">{{ $profile->name }}</div>
                <div class="inst-meta">NPSN: {{ $profile->npsn }} &bull; Akreditasi BAN-PDM: {{ $profile->accreditation_grade }}</div>
                <div class="inst-meta">{{ $profile->address }}, {{ $profile->city }}, {{ $profile->province }} &bull; Telp: {{ $profile->phone }}</div>
            </td>
        </tr>
    </table>
    @endif

    <div class="doc-title">
        <h2>Surat Keterangan Lulus (SKL) &amp; Transkrip Nilai</h2>
        <div class="doc-number">Nomor: {{ $record->skl_number }}</div>
    </div>

    <p>
        Ketua {{ $profile?->name ?? 'PKBM Karsa Belajar Nusantara' }} (NPSN {{ $profile?->npsn ?? '-' }}) berdasarkan hasil Rapat Pleno Dewan Pendidik/Tutor tanggal <strong>{{ $plenaryDateLabel }}</strong> serta pemenuhan ketuntasan Satuan Kredit Kompetensi (SKK) dan hasil Ujian Pendidikan Kesetaraan (UPK) {{ $record->academicYear?->name }}, menerangkan bahwa:
    </p>

    <table class="identity">
        <tr>
            <td class="lbl">Nama Lengkap Warga Belajar</td>
            <td>: <strong>{{ $record->student?->full_name }}</strong></td>
        </tr>
        <tr>
            <td class="lbl">Tempat, Tanggal Lahir</td>
            <td>: {{ $record->student?->birth_place }}, {{ $record->student?->birth_date?->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <td class="lbl">NIS Lokal / NISN</td>
            <td>: {{ $record->student?->nis_local }} / {{ $record->student?->nisn ?: '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Nomor Peserta UPK</td>
            <td>: {{ $record->exam_participant_number ?: '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Program Pendidikan</td>
            <td>: <strong>{{ $record->educationProgram?->name }} ({{ $record->educationProgram?->equivalency_label }})</strong></td>
        </tr>
        @if ($record->diploma_serial_number)
        <tr>
            <td class="lbl">Nomor Seri Ijazah Nasional</td>
            <td>: <strong>{{ $record->diploma_serial_number }}</strong></td>
        </tr>
        @endif
    </table>

    <div class="decision-banner">
        DINYATAKAN: {{ $record->decision === 'lulus' ? 'LULUS' : 'BELUM LULUS' }}
    </div>

    <table class="trans-table">
        <thead>
            <tr>
                <th style="width: 6%; text-align: center;">No</th>
                <th style="width: 44%;">Mata Pelajaran</th>
                <th style="width: 12%; text-align: center;">Nilai Rapor</th>
                <th style="width: 12%; text-align: center;">Nilai UPK</th>
                <th style="width: 14%; text-align: center;">Nilai Akhir</th>
                <th style="width: 12%; text-align: center;">SKK</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transcriptRows as $idx => $row)
                <tr>
                    <td class="num">{{ $idx + 1 }}</td>
                    <td><strong>{{ $row['name'] }}</strong> <span style="font-size: 8.5px; color: #64748B;">({{ $row['code'] }})</span></td>
                    <td class="num">{{ $row['report_score'] !== null ? number_format($row['report_score'], 2) : '-' }}</td>
                    <td class="num">{{ $row['upk_score'] !== null ? number_format($row['upk_score'], 2) : '-' }}</td>
                    <td class="num">{{ number_format($row['final_score'], 2) }}</td>
                    <td class="num">{{ $row['skk_weight'] }}</td>
                </tr>
            @endforeach
            <tr style="background: #F8FAFC;">
                <td colspan="2" style="font-weight: bold;">Rata-Rata Nilai &amp; Total SKK Tuntas</td>
                <td class="num">{{ number_format((float) $record->report_average_score, 2) }}</td>
                <td class="num">{{ number_format((float) $record->upk_average_score, 2) }}</td>
                <td class="num" style="color: #14533D;">{{ number_format((float) $record->final_graduation_score, 2) }}</td>
                <td class="num" style="color: #14533D;">{{ $record->total_skk_earned }} SKK</td>
            </tr>
        </tbody>
    </table>

    <p style="font-size: 9.5px;">
        Surat Keterangan Lulus ini berlaku untuk keperluan pendaftaran pendidikan lanjutan maupun dunia kerja hingga Ijazah asli diterima oleh yang bersangkutan.
    </p>

    <table class="sign-table">
        <tr>
            <td class="qr-cell">
                <img src="{{ $qrDataUri }}" class="qr-img" alt="QR Verifikasi SKL">
                <div style="margin-top: 3px;"><strong>Verifikasi Keaslian SKL / Transkrip</strong></div>
                <div>Kode: <strong>{{ $verificationCode }}</strong></div>
                <div style="word-break: break-all;">{{ $verifyUrl }}</div>
            </td>
            <td class="sign-cell">
                <div>{{ $profile?->city ?? 'Bandung' }}, {{ $graduationDateLabel }}</div>
                <div><strong>Ketua {{ $profile?->short_name ?? 'PKBM' }}</strong></div>
                <div class="seal-wrap">
                    @if ($stampDataUri)
                        <img src="{{ $stampDataUri }}" class="stamp-img" alt="Stempel">
                    @endif
                    @if ($signatureDataUri)
                        <img src="{{ $signatureDataUri }}" class="sign-img" alt="Tanda Tangan">
                    @endif
                </div>
                <div><strong><u>{{ $profile?->headmaster_name ?? 'Ketua PKBM' }}</u></strong></div>
                @if ($profile?->headmaster_nip_nuptk)
                    <div style="font-size: 9px; color: #475569;">NUPTK/NIP: {{ $profile->headmaster_nip_nuptk }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Keaslian dokumen SKL &amp; Transkrip Nilai ini dapat diverifikasi secara publik melalui pemindaian QR Code pada portal resmi Karsa Belajar.
    </div>
</body>
</html>
