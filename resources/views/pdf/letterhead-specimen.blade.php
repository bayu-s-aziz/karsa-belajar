<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Contoh Kop Resmi - {{ $profile->name }}</title>
    <style>
        @page { margin: 18mm 20mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 11px; line-height: 1.5; }
        .kop { width: 100%; border-bottom: 3px double #14533D; padding-bottom: 10px; margin-bottom: 18px; }
        .kop td { vertical-align: middle; }
        .logo-cell { width: 76px; }
        .logo-img { width: 64px; height: 64px; object-fit: contain; }
        .kop-text { text-align: center; }
        .parent-title { font-size: 11px; letter-spacing: 0.5px; text-transform: uppercase; color: #334155; }
        .inst-name { font-size: 17px; font-weight: bold; color: #14533D; text-transform: uppercase; margin: 2px 0; }
        .inst-meta { font-size: 9.5px; color: #475569; }
        .doc-title { text-align: center; margin: 16px 0 14px; }
        .doc-title h2 { margin: 0; font-size: 13px; text-transform: uppercase; text-decoration: underline; }
        .doc-number { font-size: 10px; color: #334155; margin-top: 3px; }
        .info-table { width: 100%; border-collapse: collapse; margin: 14px 0; }
        .info-table td { padding: 5px 8px; border: 1px solid #CBD5E1; font-size: 10.5px; }
        .info-table td.label { width: 34%; background: #F8FAFC; font-weight: bold; }
        .signature-block { width: 100%; margin-top: 28px; }
        .signature-block td { vertical-align: bottom; }
        .qr-box { width: 48%; font-size: 9px; color: #475569; }
        .qr-img { width: 82px; height: 82px; border: 1px solid #E2E8F0; padding: 4px; background: #FFFFFF; }
        .sign-box { width: 52%; text-align: center; position: relative; }
        .seal-wrap { height: 74px; position: relative; margin: 6px auto; width: 220px; }
        .stamp-img { position: absolute; left: 18px; top: 2px; width: 68px; height: 68px; opacity: 0.85; }
        .sign-img { position: absolute; left: 56px; top: 8px; width: 130px; height: 58px; object-fit: contain; }
        .footer-note { margin-top: 26px; padding-top: 8px; border-top: 1px solid #E2E8F0; font-size: 9px; color: #64748B; text-align: center; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            @if ($logoDataUri)
                <td class="logo-cell">
                    <img src="{{ $logoDataUri }}" class="logo-img" alt="Logo Lembaga">
                </td>
            @endif
            <td class="kop-text">
                @if ($profile->letterhead_institution_parent)
                    <div class="parent-title">{{ $profile->letterhead_institution_parent }}</div>
                @endif
                <div class="inst-name">{{ $profile->name }}</div>
                @if ($profile->letterhead_subtitle)
                    <div class="inst-meta">{{ $profile->letterhead_subtitle }}</div>
                @endif
                <div class="inst-meta">
                    NPSN: {{ $profile->npsn }} &bull; Akreditasi BAN-PDM: {{ $profile->accreditation_grade }}
                </div>
                <div class="inst-meta">
                    {{ $profile->address }}, {{ $profile->city }}, {{ $profile->province }} {{ $profile->postal_code }}
                    &bull; Telp: {{ $profile->phone }} &bull; Surel: {{ $profile->email }}
                </div>
            </td>
        </tr>
    </table>

    <div class="doc-title">
        <h2>Spesimen Kop Surat &amp; Pengesahan Dokumen Resmi</h2>
        <div class="doc-number">Nomor Contoh: 001/SPESIMEN-PKBM/{{ now()->format('m/Y') }}</div>
    </div>

    <p>
        Dokumen ini merupakan pratinjau resmi format kop surat, tanda tangan pejabat, stempel lembaga (dari penyimpanan privat), serta QR Code verifikasi keaslian yang akan digunakan pada penerbitan Rapor Pendidikan Kesetaraan, Surat Keterangan Lulus (SKL), Kuitansi, dan Surat Resmi melalui sistem <strong>Karsa Belajar</strong>.
    </p>

    <table class="info-table">
        <tr>
            <td class="label">Nama Satuan Pendidikan</td>
            <td>{{ $profile->name }}</td>
        </tr>
        <tr>
            <td class="label">NPSN</td>
            <td>{{ $profile->npsn }}</td>
        </tr>
        <tr>
            <td class="label">Nomor SK Pendirian</td>
            <td>{{ $profile->sk_pendirian_number ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Izin Operasional</td>
            <td>
                {{ $profile->operational_permit_number ?: '-' }}
                @if ($profile->operational_permit_valid_until)
                    (Berlaku s.d. {{ $profile->operational_permit_valid_until->translatedFormat('d F Y') }})
                @endif
            </td>
        </tr>
        <tr>
            <td class="label">Status Akreditasi BAN-PDM</td>
            <td>
                Peringkat {{ $profile->accreditation_grade }}
                @if ($profile->accreditation_sk_number)
                    — {{ $profile->accreditation_sk_number }}
                @endif
            </td>
        </tr>
    </table>

    <table class="signature-block">
        <tr>
            <td class="qr-box">
                <img src="{{ $qrDataUri }}" class="qr-img" alt="QR Verifikasi Dokumen">
                <div style="margin-top: 4px;"><strong>Verifikasi Keaslian Dokumen</strong></div>
                <div>Kode: {{ $verificationCode }}</div>
                <div>{{ $verifyUrl }}</div>
            </td>
            <td class="sign-box">
                <div>{{ $profile->city }}, {{ $printedAt }}</div>
                <div><strong>Ketua {{ $profile->short_name }}</strong></div>
                <div class="seal-wrap">
                    @if ($stampDataUri)
                        <img src="{{ $stampDataUri }}" class="stamp-img" alt="Stempel Lembaga">
                    @endif
                    @if ($signatureDataUri)
                        <img src="{{ $signatureDataUri }}" class="sign-img" alt="Tanda Tangan Ketua PKBM">
                    @endif
                </div>
                <div><strong><u>{{ $profile->headmaster_name }}</u></strong></div>
                @if ($profile->headmaster_nip_nuptk)
                    <div style="font-size: 9.5px; color: #475569;">NUPTK/NIP: {{ $profile->headmaster_nip_nuptk }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="footer-note">
        {{ $profile->letterhead_footer_text ?: 'Dokumen ini diterbitkan secara elektronik oleh sistem Karsa Belajar dan keasliannya dapat diperiksa melalui pemindaian QR Code.' }}
    </div>
</body>
</html>
