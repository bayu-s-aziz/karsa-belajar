<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Pendaftaran PPDB - {{ $application->registration_number }}</title>
    <style>
        @page { margin: 16mm 18mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 10.5px; line-height: 1.48; }
        .kop { width: 100%; border-bottom: 3px double #14533D; padding-bottom: 8px; margin-bottom: 14px; }
        .kop td { vertical-align: middle; }
        .logo-cell { width: 68px; }
        .logo-img { width: 58px; height: 58px; object-fit: contain; }
        .kop-text { text-align: center; }
        .parent-title { font-size: 10px; text-transform: uppercase; color: #475569; }
        .inst-name { font-size: 15px; font-weight: bold; color: #14533D; text-transform: uppercase; margin: 2px 0; }
        .inst-meta { font-size: 9px; color: #475569; }
        .title-box { text-align: center; margin-bottom: 14px; }
        .title-box h1 { margin: 0; font-size: 13px; text-transform: uppercase; color: #0F172A; }
        .reg-badge { display: inline-block; margin-top: 6px; padding: 4px 12px; background: #E9F3EE; border: 1px solid #14533D; color: #14533D; font-weight: bold; font-size: 12px; }
        .section-title { font-size: 10.5px; font-weight: bold; color: #14533D; text-transform: uppercase; border-bottom: 1px solid #CBD5E1; padding-bottom: 3px; margin: 12px 0 6px; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table td { padding: 4px 6px; border: 1px solid #E2E8F0; vertical-align: top; }
        .data-table td.label { width: 32%; background: #F8FAFC; font-weight: bold; color: #334155; }
        .footer-grid { width: 100%; margin-top: 18px; }
        .footer-grid td { vertical-align: top; }
        .qr-img { width: 84px; height: 84px; border: 1px solid #CBD5E1; padding: 3px; }
        .note-box { margin-top: 14px; padding: 8px 10px; background: #FAF8F5; border: 1px solid #E5E2DC; font-size: 9.5px; color: #334155; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            @if ($logoDataUri)
                <td class="logo-cell"><img src="{{ $logoDataUri }}" class="logo-img" alt="Logo"></td>
            @endif
            <td class="kop-text">
                @if ($profile?->letterhead_institution_parent)
                    <div class="parent-title">{{ $profile->letterhead_institution_parent }}</div>
                @endif
                <div class="inst-name">{{ $profile?->name ?? 'PKBM Karsa Belajar Nusantara' }}</div>
                <div class="inst-meta">
                    NPSN: {{ $profile?->npsn ?? '-' }} &bull; Akreditasi BAN-PDM: {{ $profile?->accreditation_grade ?? '-' }}
                </div>
                <div class="inst-meta">
                    {{ $profile?->address }}, {{ $profile?->city }}, {{ $profile?->province }} &bull; Telp: {{ $profile?->phone }}
                </div>
            </td>
        </tr>
    </table>

    <div class="title-box">
        <h1>Bukti Pendaftaran Warga Belajar Baru (PPDB)</h1>
        <div class="reg-badge">NO. REGISTRASI: {{ $application->registration_number }}</div>
    </div>

    <div class="section-title">1. Informasi Pendaftaran &amp; Program</div>
    <table class="data-table">
        <tr>
            <td class="label">Gelombang / Tahun Ajaran</td>
            <td>{{ $application->wave?->name }} ({{ $application->wave?->academicYear?->name }})</td>
        </tr>
        <tr>
            <td class="label">Program Pendidikan</td>
            <td><strong>{{ $application->educationProgram?->name }}</strong> ({{ $application->educationProgram?->equivalency_label }})</td>
        </tr>
        <tr>
            <td class="label">Jenis Pendaftar / Modus</td>
            <td>{{ ucfirst(str_replace('_', ' ', $application->applicant_type)) }} &bull; Modus {{ ucfirst(str_replace('_', ' ', $application->preferred_learning_mode)) }}</td>
        </tr>
        <tr>
            <td class="label">Status Verifikasi</td>
            <td><strong>{{ strtoupper(str_replace('_', ' ', $application->status)) }}</strong></td>
        </tr>
        @if ($application->assignedStudyGroup)
            <tr>
                <td class="label">Penempatan Rombel</td>
                <td>{{ $application->assignedStudyGroup->name }} ({{ $application->assignedProgramLevel?->name }})</td>
            </tr>
        @endif
    </table>

    <div class="section-title">2. Identitas Calon Warga Belajar</div>
    <table class="data-table">
        <tr>
            <td class="label">Nama Lengkap</td>
            <td><strong>{{ $application->full_name }}</strong></td>
        </tr>
        <tr>
            <td class="label">NIK (Tersamarkan) / NISN</td>
            <td>{{ $maskedNik }} / {{ $application->nisn ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Tempat, Tanggal Lahir</td>
            <td>{{ $application->birth_place }}, {{ $application->birth_date->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <td class="label">Jenis Kelamin / Agama</td>
            <td>{{ $application->gender === 'L' ? 'Laki-laki' : 'Perempuan' }} / {{ $application->religion }}</td>
        </tr>
        <tr>
            <td class="label">Kontak &amp; Alamat</td>
            <td>{{ $application->phone }} &bull; {{ $application->address }}, {{ $application->city }}, {{ $application->province }}</td>
        </tr>
        <tr>
            <td class="label">Orang Tua / Wali</td>
            <td>{{ $application->guardian_name }} ({{ ucfirst(str_replace('_', ' ', $application->guardian_relationship)) }}) &bull; Telp: {{ $application->guardian_phone }}</td>
        </tr>
    </table>

    <div class="section-title">3. Kelengkapan Berkas Terunggah (Penyimpanan Privat)</div>
    <table class="data-table">
        <tr>
            <td class="label" style="width: 45%;">Kategori Dokumen</td>
            <td class="label" style="width: 35%;">Nama Berkas</td>
            <td class="label" style="width: 20%;">Status</td>
        </tr>
        @forelse ($documents as $doc)
            <tr>
                <td>{{ strtoupper(str_replace('_', ' ', $doc->category)) }}</td>
                <td>{{ $doc->original_name }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $doc->verification_status)) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="3">Belum ada berkas digital yang diunggah (verifikasi berkas fisik dilakukan di sekretariat).</td>
            </tr>
        @endforelse
    </table>

    <table class="footer-grid">
        <tr>
            <td style="width: 55%; font-size: 9px; color: #475569;">
                <img src="{{ $qrDataUri }}" class="qr-img" alt="QR Verifikasi"><br>
                <strong>Verifikasi Keaslian Bukti Pendaftaran</strong><br>
                Kode: {{ $verificationCode }}<br>
                Cek status secara berkala di <strong>{{ url('/ppdb/cek-status') }}</strong><br>
                menggunakan Nomor Registrasi dan Tanggal Lahir Anda.
            </td>
            <td style="width: 45%; text-align: center;">
                <div>{{ $profile?->city ?? 'Bandung' }}, {{ $application->created_at?->translatedFormat('d F Y') }}</div>
                <div style="margin-top: 2px;"><strong>Panitia PPDB {{ $profile?->short_name ?? 'Karsa Belajar' }}</strong></div>
                <div style="margin-top: 48px;"><strong><u>{{ $profile?->operator_name ?: ($profile?->headmaster_name ?? 'Operator PPDB') }}</u></strong></div>
                <div style="font-size: 9px; color: #64748B;">Dicetak elektronik: {{ $printedAt }} WIB</div>
            </td>
        </tr>
    </table>

    <div class="note-box">
        Simpan bukti pendaftaran ini dengan baik. Apabila terdapat catatan revisi berkas dari tim verifikator, Anda dapat mengunggah ulang berkas perbaikan langsung melalui halaman <strong>Cek Status Pendaftaran</strong> tanpa perlu mendaftar ulang.
    </div>
</body>
</html>
