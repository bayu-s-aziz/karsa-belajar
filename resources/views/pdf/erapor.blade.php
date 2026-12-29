<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>e-Rapor Pendidikan Kesetaraan - {{ $report->student?->full_name }}</title>
    <style>
        @page { margin: 15mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 10px; line-height: 1.45; }
        .kop { width: 100%; border-bottom: 3px double #14533D; padding-bottom: 8px; margin-bottom: 12px; }
        .kop td { vertical-align: middle; }
        .logo-cell { width: 64px; }
        .logo-img { width: 56px; height: 56px; object-fit: contain; }
        .kop-text { text-align: center; }
        .parent-title { font-size: 9.5px; text-transform: uppercase; color: #334155; }
        .inst-name { font-size: 15px; font-weight: bold; color: #14533D; text-transform: uppercase; margin: 2px 0; }
        .inst-meta { font-size: 8.5px; color: #475569; }
        .doc-title { text-align: center; margin: 10px 0 12px; }
        .doc-title h2 { margin: 0; font-size: 12px; text-transform: uppercase; letter-spacing: 0.4px; }
        .doc-sub { font-size: 9px; color: #475569; margin-top: 2px; }
        .meta-grid { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .meta-grid td { padding: 3px 6px; font-size: 9.5px; vertical-align: top; }
        .meta-label { width: 18%; color: #475569; }
        .meta-val { width: 32%; font-weight: bold; }
        .grade-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .grade-table th, .grade-table td { border: 1px solid #CBD5E1; padding: 5px 6px; vertical-align: top; }
        .grade-table th { background: #E9F3EE; color: #14533D; font-size: 9px; text-transform: uppercase; text-align: left; }
        .group-row td { background: #F8FAFC; font-weight: bold; color: #14533D; font-size: 9.5px; }
        .num { text-align: center; font-weight: bold; }
        .summary-grid { width: 100%; border-collapse: collapse; margin-top: 8px; margin-bottom: 10px; }
        .summary-grid > tr > td { width: 50%; vertical-align: top; padding-right: 8px; }
        .mini-table { width: 100%; border-collapse: collapse; }
        .mini-table th, .mini-table td { border: 1px solid #CBD5E1; padding: 4px 6px; font-size: 9px; }
        .mini-table th { background: #F1F5F9; text-align: left; }
        .notes-box { border: 1px solid #CBD5E1; background: #FAF8F5; padding: 7px 9px; margin-bottom: 12px; font-size: 9.5px; }
        .sign-table { width: 100%; margin-top: 14px; }
        .sign-table td { vertical-align: bottom; text-align: center; font-size: 9.5px; }
        .qr-cell { width: 32%; text-align: left !important; font-size: 8px; color: #475569; }
        .qr-img { width: 70px; height: 70px; border: 1px solid #E2E8F0; padding: 3px; background: #FFFFFF; }
        .seal-wrap { height: 60px; position: relative; margin: 4px auto; width: 180px; }
        .stamp-img { position: absolute; left: 10px; top: 0; width: 56px; height: 56px; opacity: 0.85; }
        .sign-img { position: absolute; left: 42px; top: 6px; width: 110px; height: 48px; object-fit: contain; }
        .footer-note { margin-top: 14px; padding-top: 6px; border-top: 1px solid #E2E8F0; font-size: 8px; color: #64748B; text-align: center; }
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
        <h2>Laporan Hasil Belajar (e-Rapor) Pendidikan Kesetaraan</h2>
        <div class="doc-sub">Nomor Dokumen: {{ $report->report_number }} &bull; {{ $report->academicYear?->name }} — {{ $report->semester?->name }}</div>
    </div>

    <table class="meta-grid">
        <tr>
            <td class="meta-label">Nama Warga Belajar</td>
            <td class="meta-val">: {{ $report->student?->full_name }}</td>
            <td class="meta-label">Program Pendidikan</td>
            <td class="meta-val">: {{ $report->student?->educationProgram?->name }}</td>
        </tr>
        <tr>
            <td class="meta-label">NIS Lokal / NISN</td>
            <td class="meta-val">: {{ $report->student?->nis_local }} / {{ $report->student?->nisn ?: '-' }}</td>
            <td class="meta-label">Tingkatan / Fase</td>
            <td class="meta-val">: {{ $report->programLevel?->name }}</td>
        </tr>
        <tr>
            <td class="meta-label">Rombongan Belajar</td>
            <td class="meta-val">: {{ $report->studyGroup?->name }}</td>
            <td class="meta-label">Status Pengesahan</td>
            <td class="meta-val">: {{ strtoupper($report->status) }}</td>
        </tr>
    </table>

    <table class="grade-table">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">No</th>
                <th style="width: 24%;">Mata Pelajaran</th>
                <th style="width: 8%; text-align: center;">SKK</th>
                <th style="width: 9%; text-align: center;">Nilai</th>
                <th style="width: 8%; text-align: center;">Pred.</th>
                <th style="width: 11%; text-align: center;">Status SKK</th>
                <th style="width: 35%;">Capaian Kompetensi</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @foreach ($groupedAssessments as $groupTitle => $items)
                @if ($items->isNotEmpty())
                    <tr class="group-row">
                        <td colspan="7">{{ $groupTitle }}</td>
                    </tr>
                    @foreach ($items as $item)
                        <tr>
                            <td class="num">{{ $no++ }}</td>
                            <td>
                                <strong>{{ $item->teachingAssignment?->subject?->name }}</strong>
                                <div style="font-size: 8px; color: #64748B;">{{ $item->teachingAssignment?->subject?->code }}</div>
                            </td>
                            <td class="num">{{ $item->teachingAssignment?->skk_weight }}</td>
                            <td class="num">{{ number_format((float) $item->final_score, 1) }}</td>
                            <td class="num">{{ $item->predicate }}</td>
                            <td class="num" style="color: {{ $item->is_skk_achieved ? '#14533D' : '#B91C1C' }};">
                                {{ $item->is_skk_achieved ? 'Tuntas' : 'Belum' }}
                            </td>
                            <td style="font-size: 8.8px;">{{ $item->competency_description ?: '-' }}</td>
                        </tr>
                    @endforeach
                @endif
            @endforeach
            @if ($no === 1)
                <tr>
                    <td colspan="7" style="text-align: center; color: #64748B; padding: 12px;">Belum ada nilai mata pelajaran tercatat pada semester ini.</td>
                </tr>
            @endif
        </tbody>
    </table>

    <table class="summary-grid">
        <tr>
            <td>
                <table class="mini-table">
                    <tr><th colspan="2">Ringkasan Ketuntasan SKK &amp; Rata-Rata</th></tr>
                    <tr><td>Rata-Rata Nilai Akhir</td><td style="text-align: right;"><strong>{{ number_format((float) $report->average_score, 2) }}</strong></td></tr>
                    <tr><td>SKK Tuntas Semester Ini</td><td style="text-align: right;"><strong>{{ $report->total_skk_earned }} / {{ $report->total_skk_load }} SKK</strong></td></tr>
                    <tr><td>Total Kumulatif SKK Tuntas</td><td style="text-align: right;"><strong>{{ $report->cumulative_skk_earned }} SKK</strong></td></tr>
                </table>
            </td>
            <td style="padding-right: 0; padding-left: 8px;">
                <table class="mini-table">
                    <tr><th colspan="2">Rekap Kehadiran Semester Ini</th></tr>
                    <tr><td>Hadir Mengikuti Pertemuan</td><td style="text-align: right;"><strong>{{ $report->present_days }} sesi</strong></td></tr>
                    <tr><td>Izin / Sakit</td><td style="text-align: right;">{{ $report->excused_days }} izin / {{ $report->sick_days }} sakit</td></tr>
                    <tr><td>Tanpa Keterangan (Alfa)</td><td style="text-align: right;">{{ $report->absent_days }} sesi</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="notes-box">
        <strong>Catatan Wali Rombel &amp; Keputusan Semester:</strong><br>
        {{ $report->homeroom_notes ?: 'Warga Belajar menunjukkan partisipasi yang baik selama kegiatan belajar.' }}
        @if ($report->promotion_decision)
            <div style="margin-top: 4px; color: #14533D;">
                <strong>Keputusan:</strong>
                {{ match($report->promotion_decision) {
                    'naik_tingkatan_fase' => 'Naik Tingkatan / Fase Berikutnya',
                    'lulus_program' => 'Memenuhi Syarat Kelulusan Program',
                    'tinggal_fase' => 'Melanjutkan Pendampingan pada Fase Saat Ini',
                    default => 'Melanjutkan ke Semester Berikutnya',
                } }}
            </div>
        @endif
    </div>

    <table class="sign-table">
        <tr>
            <td class="qr-cell">
                <img src="{{ $qrDataUri }}" class="qr-img" alt="QR Verifikasi e-Rapor">
                <div style="margin-top: 3px;"><strong>Verifikasi Keaslian e-Rapor</strong></div>
                <div>Kode: <strong>{{ $verificationCode }}</strong></div>
                <div style="word-break: break-all;">{{ $verifyUrl }}</div>
            </td>
            <td style="width: 34%;">
                <div>Wali Rombongan Belajar</div>
                <div class="seal-wrap"></div>
                <div><strong><u>{{ $report->studyGroup?->homeroomTutor?->displayName() ?: 'Wali Rombel' }}</u></strong></div>
            </td>
            <td style="width: 34%;">
                <div>{{ $profile?->city ?? 'Bandung' }}, {{ $issuedLabel }}</div>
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
                    <div style="font-size: 8.5px; color: #475569;">NUPTK/NIP: {{ $profile->headmaster_nip_nuptk }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen e-Rapor ini diterbitkan secara elektronik oleh sistem Karsa Belajar. Pindai QR Code untuk memeriksa keaslian secara daring.
    </div>
</body>
</html>
