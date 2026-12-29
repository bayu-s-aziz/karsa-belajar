<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $typeHeading }} — {{ $letter->letter_number }}</title>
    <style>
        @page { margin: 18mm 20mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 10.5px; line-height: 1.55; }
        .kop { width: 100%; border-bottom: 3px double #14533D; padding-bottom: 8px; margin-bottom: 16px; }
        .kop td { vertical-align: middle; }
        .logo-cell { width: 64px; }
        .logo-img { width: 56px; height: 56px; object-fit: contain; }
        .kop-text { text-align: center; }
        .inst-name { font-size: 15px; font-weight: bold; color: #14533D; text-transform: uppercase; }
        .inst-meta { font-size: 8.5px; color: #475569; }
        .letter-title { text-align: center; margin: 10px 0 16px; }
        .letter-title h2 { margin: 0; font-size: 13px; text-decoration: underline; text-transform: uppercase; letter-spacing: 0.4px; }
        .letter-num { margin-top: 3px; font-family: DejaVu Sans Mono, monospace; font-size: 10px; color: #14533D; font-weight: bold; }
        .bio-table { width: 100%; border-collapse: collapse; margin: 10px 0 14px 12px; }
        .bio-table td { padding: 3px 5px; vertical-align: top; }
        .bio-label { width: 32%; color: #334155; }
        .bio-val { font-weight: bold; }
        .paragraph { text-align: justify; margin-bottom: 10px; }
        .sign-table { width: 100%; margin-top: 24px; }
        .sign-table td { vertical-align: bottom; font-size: 10px; }
        .qr-img { width: 74px; height: 74px; border: 1px solid #E2E8F0; padding: 3px; background: #FFF; }
        .seal-wrap { height: 60px; position: relative; margin: 4px auto; width: 180px; }
        .stamp-img { position: absolute; left: 12px; top: 0; width: 56px; height: 56px; opacity: 0.85; }
        .sign-img { position: absolute; left: 44px; top: 6px; width: 110px; height: 48px; object-fit: contain; }
        .footer { margin-top: 18px; border-top: 1px solid #E2E8F0; padding-top: 6px; font-size: 8.5px; color: #64748B; text-align: center; }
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
                    <div style="font-size: 9px; text-transform: uppercase; color: #334155;">{{ $profile->letterhead_institution_parent }}</div>
                @endif
                <div class="inst-name">{{ $profile->name }}</div>
                <div class="inst-meta">NPSN: {{ $profile->npsn }} &bull; Akreditasi BAN-PDM: {{ $profile->accreditation_grade }}</div>
                <div class="inst-meta">{{ $profile->address }}, {{ $profile->city }}, {{ $profile->province }} &bull; Telp: {{ $profile->phone }}</div>
            </td>
        </tr>
    </table>
    @endif

    <div class="letter-title">
        <h2>{{ $typeHeading }}</h2>
        <div class="letter-num">Nomor: {{ $letter->letter_number }}</div>
    </div>

    @if ($letter->letter_type === 'undangan_resmi')
        <p class="paragraph">Kepada Yth.<br><strong>{{ $letter->recipient_name }}</strong><br>@if ($letter->destination_institution) {{ $letter->destination_institution }}<br>@endif di Tempat</p>
        <p class="paragraph">Dengan hormat,<br>Sehubungan dengan agenda <strong>{{ $letter->subject }}</strong>, kami mengundang Bapak/Ibu/Saudara untuk berkenan hadir pada kegiatan yang akan dilaksanakan pada:</p>
        <table class="bio-table">
            <tr><td class="bio-label">Hari / Tanggal</td><td class="bio-val">: {{ $eventDateLabel ?: $issuedDateLabel }}</td></tr>
            <tr><td class="bio-label">Waktu</td><td class="bio-val">: {{ $letter->event_time_or_duration ?: '09.00 WIB s.d. Selesai' }}</td></tr>
            <tr><td class="bio-label">Tempat</td><td class="bio-val">: {{ $letter->event_location ?: ($profile?->name ?? 'Sekretariat PKBM') }}</td></tr>
            <tr><td class="bio-label">Agenda</td><td class="bio-val">: {{ $letter->purpose ?: $letter->subject }}</td></tr>
        </table>
        @if ($letter->body_notes)
            <p class="paragraph">{{ $letter->body_notes }}</p>
        @endif
        <p class="paragraph">Demikian surat undangan resmi ini kami sampaikan. Atas perhatian dan kehadiran Bapak/Ibu/Saudara, kami ucapkan terima kasih.</p>
    @elseif ($letter->letter_type === 'tugas_tutor')
        <p class="paragraph">Yang bertanda tangan di bawah ini, Ketua <strong>{{ $profile?->name ?? 'PKBM Karsa Belajar' }}</strong>, dengan ini memberikan tugas kedinasan kepada Pendidik / Tutor berikut:</p>
        <table class="bio-table">
            <tr><td class="bio-label">Nama Lengkap</td><td class="bio-val">: {{ $letter->recipientTutor?->displayName() ?: $letter->recipient_name }}</td></tr>
            <tr><td class="bio-label">No. Pegawai / NUPTK</td><td class="bio-val">: {{ $letter->recipientTutor?->employee_number ?: '-' }} / {{ $letter->recipientTutor?->nuptk ?: '-' }}</td></tr>
            <tr><td class="bio-label">Bidang Ampu</td><td class="bio-val">: {{ $letter->recipientTutor?->specialization ?: 'Pendidik Pendidikan Kesetaraan' }}</td></tr>
            <tr><td class="bio-label">Uraian Tugas</td><td class="bio-val">: {{ $letter->subject }}</td></tr>
            @if ($eventDateLabel)
                <tr><td class="bio-label">Tanggal Pelaksanaan</td><td class="bio-val">: {{ $eventDateLabel }} {{ $letter->event_time_or_duration ? '('.$letter->event_time_or_duration.')' : '' }}</td></tr>
            @endif
            @if ($letter->event_location || $letter->destination_institution)
                <tr><td class="bio-label">Lokasi Penugasan</td><td class="bio-val">: {{ $letter->event_location ?: $letter->destination_institution }}</td></tr>
            @endif
        </table>
        @if ($letter->body_notes)
            <p class="paragraph">{{ $letter->body_notes }}</p>
        @endif
        <p class="paragraph">Demikian Surat Tugas ini diberikan agar dilaksanakan dengan penuh tanggung jawab serta melaporkan hasil pelaksanaannya kepada Pimpinan PKBM.</p>
    @else
        <p class="paragraph">Yang bertanda tangan di bawah ini, Ketua <strong>{{ $profile?->name ?? 'PKBM Karsa Belajar' }}</strong> (NPSN {{ $profile?->npsn ?? '-' }}), menerangkan dengan sebenarnya bahwa:</p>
        <table class="bio-table">
            <tr><td class="bio-label">Nama Warga Belajar</td><td class="bio-val">: {{ $letter->recipientStudent?->full_name ?: $letter->recipient_name }}</td></tr>
            <tr><td class="bio-label">NIS Lokal / NISN</td><td class="bio-val">: {{ $letter->recipientStudent?->nis_local ?: '-' }} / {{ $letter->recipientStudent?->nisn ?: '-' }}</td></tr>
            <tr><td class="bio-label">Program Pendidikan</td><td class="bio-val">: {{ $letter->recipientStudent?->educationProgram?->name ?: '-' }}</td></tr>
            <tr><td class="bio-label">Tingkatan / Fase</td><td class="bio-val">: {{ $letter->recipientStudent?->currentProgramLevel?->name ?: '-' }}</td></tr>
            @if ($letter->recipientStudent?->currentStudyGroup)
                <tr><td class="bio-label">Rombongan Belajar</td><td class="bio-val">: {{ $letter->recipientStudent->currentStudyGroup->name }}</td></tr>
            @endif
            @if ($letter->destination_institution)
                <tr><td class="bio-label">Lembaga Tujuan</td><td class="bio-val">: {{ $letter->destination_institution }}</td></tr>
            @endif
        </table>
        <p class="paragraph">
            @if ($letter->letter_type === 'mutasi_pindah')
                Nama tersebut di atas benar merupakan Warga Belajar pada {{ $profile?->name ?? 'PKBM' }} yang mengajukan permohonan pindah / mutasi belajar menuju <strong>{{ $letter->destination_institution ?: 'satuan pendidikan tujuan' }}</strong>.
            @elseif ($letter->letter_type === 'keterangan_lulus')
                Nama tersebut di atas benar telah menyelesaikan seluruh program pembelajaran Pendidikan Kesetaraan pada {{ $profile?->name ?? 'PKBM' }} dan dinyatakan <strong>LULUS</strong>.
            @else
                Nama tersebut di atas benar tercatat sebagai <strong>Warga Belajar Aktif</strong> pada {{ $profile?->name ?? 'PKBM' }} pada {{ $letter->academicYear?->name ?? 'Tahun Ajaran Aktif' }}.
            @endif
            @if ($letter->purpose)
                Surat keterangan ini diterbitkan untuk keperluan: <strong>{{ $letter->purpose }}</strong>.
            @endif
        </p>
        @if ($letter->body_notes)
            <p class="paragraph">{{ $letter->body_notes }}</p>
        @endif
        <p class="paragraph">Demikian surat keterangan resmi ini dibuat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.</p>
    @endif

    <table class="sign-table">
        <tr>
            <td style="width: 52%;">
                <img src="{{ $qrDataUri }}" class="qr-img" alt="QR Verifikasi Surat Resmi">
                <div style="font-size: 8.5px; color: #475569; margin-top: 3px;">
                    <strong>Verifikasi Keaslian Surat Resmi</strong><br>
                    Kode: <strong>{{ $verificationCode }}</strong><br>
                    {{ $verifyUrl }}
                </div>
            </td>
            <td style="width: 48%; text-align: center;">
                <div>{{ $profile?->city ?? 'Bandung' }}, {{ $issuedDateLabel }}</div>
                <div><strong>Ketua {{ $profile?->short_name ?? 'PKBM' }}</strong></div>
                <div class="seal-wrap">
                    @if ($stampDataUri)<img src="{{ $stampDataUri }}" class="stamp-img" alt="Stempel">@endif
                    @if ($signatureDataUri)<img src="{{ $signatureDataUri }}" class="sign-img" alt="Tanda Tangan">@endif
                </div>
                <div><strong><u>{{ $profile?->headmaster_name ?? 'Ketua PKBM' }}</u></strong></div>
                @if ($profile?->headmaster_nip_nuptk)
                    <div style="font-size: 8.5px; color: #475569;">NUPTK/NIP: {{ $profile->headmaster_nip_nuptk }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="footer">
        Dokumen surat resmi ini diterbitkan secara elektronik oleh sistem Karsa Belajar dan keasliannya dapat dipindai melalui QR Code.
    </div>
</body>
</html>
