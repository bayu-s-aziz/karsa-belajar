<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi Pembayaran Resmi — {{ $receiptNumber }}</title>
    <style>
        @page { margin: 16mm 18mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 10.5px; line-height: 1.5; }
        .kop { width: 100%; border-bottom: 3px double #14533D; padding-bottom: 8px; margin-bottom: 14px; }
        .kop td { vertical-align: middle; }
        .logo-cell { width: 64px; }
        .logo-img { width: 54px; height: 54px; object-fit: contain; }
        .kop-text { text-align: center; }
        .inst-name { font-size: 15px; font-weight: bold; color: #14533D; text-transform: uppercase; }
        .inst-meta { font-size: 8.5px; color: #475569; }
        .doc-banner { background: #E9F3EE; border: 1px solid #14533D; padding: 8px 12px; margin-bottom: 14px; }
        .doc-banner table { width: 100%; }
        .doc-banner h2 { margin: 0; font-size: 13px; color: #14533D; text-transform: uppercase; }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .info-table td { padding: 4px 6px; vertical-align: top; }
        .label { width: 28%; color: #475569; }
        .val { font-weight: bold; }
        .amount-box { border: 1.5px solid #14533D; background: #FAF8F5; padding: 10px 14px; margin: 14px 0; }
        .amount-num { font-size: 16px; font-weight: bold; color: #14533D; }
        .detail-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .detail-table th, .detail-table td { border: 1px solid #CBD5E1; padding: 6px 8px; }
        .detail-table th { background: #F1F5F9; text-align: left; font-size: 9.5px; }
        .num { text-align: right; }
        .sign-table { width: 100%; margin-top: 18px; }
        .sign-table td { vertical-align: bottom; font-size: 9.5px; }
        .qr-img { width: 76px; height: 76px; border: 1px solid #E2E8F0; padding: 3px; background: #FFF; }
        .seal-wrap { height: 56px; position: relative; margin: 4px auto; width: 170px; }
        .stamp-img { position: absolute; left: 10px; top: 0; width: 52px; height: 52px; opacity: 0.85; }
        .footer { margin-top: 16px; border-top: 1px solid #E2E8F0; padding-top: 6px; font-size: 8.5px; color: #64748B; text-align: center; }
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
                <div class="inst-meta">NPSN: {{ $profile->npsn }} &bull; {{ $profile->address }}, {{ $profile->city }}</div>
                <div class="inst-meta">Telp: {{ $profile->phone }} &bull; Email: {{ $profile->email }}</div>
            </td>
        </tr>
    </table>
    @endif

    <div class="doc-banner">
        <table>
            <tr>
                <td>
                    <h2>Kuitansi Pembayaran Resmi</h2>
                    <div style="font-size: 9px; color: #334155;">Bukti penerimaan biaya pendidikan tercatat pada pembukuan PKBM</div>
                </td>
                <td style="text-align: right; font-family: monospace; font-weight: bold; font-size: 11px; color: #14533D;">
                    No: {{ $receiptNumber }}<br>
                    <span style="font-size: 9px; color: #475569;">Tanggal: {{ $paymentDateLabel }}</span>
                </td>
            </tr>
        </table>
    </div>

    <table class="info-table">
        <tr>
            <td class="label">Telah Diterima Dari</td>
            <td class="val">: {{ $payment->student?->full_name }} (NIS {{ $payment->student?->nis_local }})</td>
        </tr>
        <tr>
            <td class="label">Program / Rombel</td>
            <td class="val">: {{ $payment->student?->educationProgram?->name }} {{ $payment->student?->currentStudyGroup ? '— '.$payment->student->currentStudyGroup->name : '' }}</td>
        </tr>
        <tr>
            <td class="label">Untuk Pembayaran</td>
            <td class="val">: {{ $payment->invoice?->title }} ({{ $payment->invoice?->invoice_number }})</td>
        </tr>
        <tr>
            <td class="label">Metode &amp; Akun Kas</td>
            <td class="val">: {{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }} {{ $payment->cashAccount ? '— '.$payment->cashAccount->name : '' }} {{ $payment->reference_number ? '(Ref: '.$payment->reference_number.')' : '' }}</td>
        </tr>
    </table>

    <table class="detail-table">
        <thead>
            <tr>
                <th>Rincian Komponen Tagihan</th>
                <th class="num" style="width: 28%;">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Tagihan Bruto — {{ $payment->invoice?->title }}</td>
                <td class="num">Rp {{ number_format((float) ($payment->invoice?->gross_amount ?? 0), 0, ',', '.') }}</td>
            </tr>
            @if ((float) ($payment->invoice?->discount_amount ?? 0) > 0)
            <tr>
                <td>{{ $payment->invoice?->scholarship_public_label ?: 'Beasiswa / Subsidi Pendidikan PKBM' }}</td>
                <td class="num" style="color: #14533D;">- Rp {{ number_format((float) $payment->invoice->discount_amount, 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr>
                <td><strong>Tagihan Bersih Setelah Keringanan</strong></td>
                <td class="num"><strong>Rp {{ number_format((float) ($payment->invoice?->net_amount ?? 0), 0, ',', '.') }}</strong></td>
            </tr>
            <tr style="background: #E9F3EE;">
                <td><strong>Nominal Dibayarkan pada Kuitansi Ini</strong></td>
                <td class="num" style="color: #14533D;"><strong>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td>Sisa Tagihan Belum Dibayar</td>
                <td class="num">Rp {{ number_format($remainingAfterPayment, 0, ',', '.') }} ({{ $remainingAfterPayment <= 0 ? 'LUNAS' : 'SEBAGIAN' }})</td>
            </tr>
        </tbody>
    </table>

    <div class="amount-box">
        <div style="font-size: 9px; color: #475569; text-transform: uppercase;">Jumlah Diterima Sah:</div>
        <div class="amount-num">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }},00</div>
    </div>

    <table class="sign-table">
        <tr>
            <td style="width: 55%;">
                <img src="{{ $qrDataUri }}" class="qr-img" alt="QR Verifikasi Kuitansi">
                <div style="font-size: 8.5px; color: #475569; margin-top: 3px;">
                    <strong>Verifikasi Keaslian Kuitansi</strong><br>
                    Kode QR: <strong>{{ $verificationCode }}</strong><br>
                    {{ $verifyUrl }}
                </div>
            </td>
            <td style="width: 45%; text-align: center;">
                <div>{{ $profile?->city ?? 'Bandung' }}, {{ $paymentDateLabel }}</div>
                <div><strong>Bendahara {{ $profile?->short_name ?? 'PKBM' }}</strong></div>
                <div class="seal-wrap">
                    @if ($stampDataUri)
                        <img src="{{ $stampDataUri }}" class="stamp-img" alt="Stempel">
                    @endif
                </div>
                <div><strong><u>{{ $profile?->treasurer_name ?: ($payment->receiver?->name ?? 'Bendahara PKBM') }}</u></strong></div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Kuitansi elektronik sah diterbitkan melalui sistem Karsa Belajar. Simpan dokumen ini sebagai bukti pembayaran resmi.
    </div>
</body>
</html>
