<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemberitahuan Jatuh Tempo Invoice - PT Utama Telekomindo</title>
    <style>
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif;
            background-color: #f1f5f9;
            color: #334155;
            margin: 0;
            padding: 24px 12px;
            line-height: 1.6;
        }
        .container {
            max-width: 620px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        .header {
            background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%);
            color: #ffffff;
            padding: 32px 28px 24px;
            text-align: left;
        }
        .header h1 {
            margin: 0 0 6px;
            font-size: 20px;
            letter-spacing: 0.5px;
            font-weight: 700;
        }
        .header p {
            margin: 0;
            font-size: 13px;
            opacity: 0.85;
        }
        .content {
            padding: 28px;
        }
        .greeting {
            font-size: 15px;
            margin-bottom: 18px;
            color: #0f172a;
        }
        .alert-box {
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 22px;
            font-size: 14px;
        }
        .alert-warning {
            background-color: #fef3c7;
            border: 1px solid #fde68a;
            color: #92400e;
        }
        .alert-danger {
            background-color: #fee2e2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .table-info {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
            font-size: 13.5px;
        }
        .table-info th, .table-info td {
            padding: 10px 14px;
            border-bottom: 1px solid #f1f5f9;
        }
        .table-info th {
            width: 38%;
            text-align: left;
            background-color: #f8fafc;
            color: #64748b;
            font-weight: 600;
        }
        .table-info td {
            color: #0f172a;
            font-weight: 500;
        }
        .amount-highlight {
            font-size: 18px;
            font-weight: 700;
            color: #0284c7;
        }
        .bank-box {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 24px;
            font-size: 13px;
        }
        .bank-item {
            margin-bottom: 10px;
        }
        .bank-item:last-child {
            margin-bottom: 0;
        }
        .footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 20px 28px;
            font-size: 12px;
            color: #64748b;
            text-align: center;
        }
        .btn-wa {
            display: inline-block;
            background-color: #25d366;
            color: #ffffff !important;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            margin-top: 8px;
        }
    </style>
</head>
<body>
    @php
        $kontrak = $invoice->kontrakSewa;
        $req = $invoice->rentalRequest;
        $pelanggan = $kontrak ? $kontrak->pelanggan : ($req ? $req->pelanggan : null);

        $namaPerusahaan = $pelanggan ? $pelanggan->nama_perusahaan : ($req ? $req->nama_klien : 'Mitra Pelanggan');
        $namaPic = $pelanggan ? ($pelanggan->pic_nama ?: 'Pimpinan / Bag. Keuangan') : 'Bapak/Ibu PIC';
        $judulProyek = $kontrak ? $kontrak->judul_proyek : ($req ? $req->judul_proyek : 'Penyewaan Perangkat Telekomunikasi');
        $lokasiSite = $kontrak ? ($kontrak->lokasi_site ?: 'Site Operasional') : 'Site Lapangan';
        $isOverdue = str_contains($statusTempoText, 'Lewat');
    @endphp

    <div class="container">
        <!-- Header -->
        <div class="header">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; opacity: 0.9; margin-bottom: 4px;">
                PT UTAMA TELEKOMINDO &bull; TERA SYSTEM
            </div>
            <h1>Pemberitahuan Tagihan &amp; Jatuh Tempo</h1>
            <p>Telecommunication Equipment Rental &amp; Asset Management</p>
        </div>

        <!-- Body Content -->
        <div class="content">
            @if($recipientType === 'Admin')
                <div style="background: #e0f2fe; border: 1px solid #bae6fd; color: #0369a1; padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; font-weight: 600;">
                    [INTERNAL NOTIFIKASI ADMIN] Tembusan tagihan jatuh tempo mitra untuk pemantauan divisi Finance &amp; Administrasi.
                </div>
            @endif

            <div class="greeting">
                Yth. <strong>{{ $namaPic }}</strong><br>
                <strong>{{ $namaPerusahaan }}</strong>
            </div>

            <!-- Alert Banner -->
            <div class="alert-box {{ $isOverdue ? 'alert-danger' : 'alert-warning' }}">
                @if($isOverdue)
                    <strong>PERHATIAN:</strong> Tagihan invoice berikut telah melewati batas waktu pembayaran (<strong>{{ $statusTempoText }}</strong>). Mohon untuk segera melakukan penyelesaian pembayaran demi kelancaran operasional perangkat telekomunikasi di site Anda.
                @else
                    <strong>PENGINGAT PEMBAYARAN:</strong> Kami menginformasikan bahwa tagihan invoice berikut akan segera jatuh tempo (<strong>{{ $statusTempoText }}</strong>). Mohon mempersiapkan proses pembayaran sebelum batas waktu yang ditentukan.
                @endif
            </div>

            <!-- Detail Invoice Table -->
            <table class="table-info">
                <tr>
                    <th>Nomor Invoice</th>
                    <td><strong style="color: #0284c7; font-family: monospace; font-size: 14px;">{{ $invoice->nomor_invoice }}</strong></td>
                </tr>
                <tr>
                    <th>Jenis Transaksi</th>
                    <td>{{ $invoice->tipe }} ({{ $kontrak ? $kontrak->tipe_transaksi : 'Sewa' }})</td>
                </tr>
                <tr>
                    <th>Judul Proyek</th>
                    <td>{{ $judulProyek }}</td>
                </tr>
                <tr>
                    <th>Lokasi Site</th>
                    <td>{{ $lokasiSite }}</td>
                </tr>
                <tr>
                    <th>Periode Tagihan</th>
                    <td>{{ $invoice->periode_tagihan ?: 'Periode Berjalan' }}</td>
                </tr>
                <tr>
                    <th>Tanggal Jatuh Tempo</th>
                    <td>
                        <span style="color: {{ $isOverdue ? '#dc2626' : '#d97706' }}; font-weight: 700;">
                            {{ $invoice->tgl_jatuh_tempo ? $invoice->tgl_jatuh_tempo->format('d F Y') : '—' }}
                        </span>
                        ({{ $statusTempoText }})
                    </td>
                </tr>
                <tr>
                    <th>Total Tagihan</th>
                    <td>Rp {{ number_format($invoice->total_tagihan, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <th>Sudah Terbayar</th>
                    <td style="color: #16a34a;">Rp {{ number_format($invoice->total_terbayar, 0, ',', '.') }}</td>
                </tr>
                <tr style="background: #f8fafc;">
                    <th style="color: #0f172a; font-weight: 700;">Sisa Pembayaran</th>
                    <td><span class="amount-highlight">Rp {{ number_format($invoice->sisa_tagihan, 0, ',', '.') }}</span></td>
                </tr>
            </table>

            @if(!empty($customNote))
                <div style="background: #f1f5f9; padding: 12px 16px; border-radius: 6px; font-size: 13px; margin-bottom: 20px;">
                    <strong>Catatan:</strong> {{ $customNote }}
                </div>
            @endif

            <!-- Rekening Pembayaran -->
            <div class="bank-box">
                <div style="font-weight: 700; color: #1e293b; margin-bottom: 8px;">
                    Rekening Resmi Pembayaran PT Utama Telekomindo:
                </div>
                <div class="bank-item">
                    <strong>Bank Mandiri</strong>: <span style="font-family: monospace; font-weight: 700; font-size: 14px;">123-00-0987654-1</span><br>
                    Atas Nama: <strong>PT Utama Telekomindo</strong>
                </div>
                <div class="bank-item">
                    <strong>Bank BCA</strong>: <span style="font-family: monospace; font-weight: 700; font-size: 14px;">789-0123-456</span><br>
                    Atas Nama: <strong>PT Utama Telekomindo</strong>
                </div>
            </div>

            <p style="font-size: 13px; color: #475569; margin-bottom: 8px;">
                Setelah melakukan pembayaran, mohon konfirmasi melalui balasan email ini atau kirimkan bukti transfer melalui WhatsApp Finance kami:
            </p>

            @php
                $mailHotline = config('tera.company_phone', '+62 815-9507-569');
                $mailWaDigits = \App\Services\WhatsAppNotificationService::formatPhoneNumber(config('tera.admin_wa_number', '+62 815-9507-569'));
                $mailEmailPrimary = config('tera.company_email', 'pt.utama@ymail.com');
                $mailEmailAlt = config('tera.company_email_alt', 'info@utel.co.id');
            @endphp
            <div style="text-align: center; margin: 20px 0;">
                <a href="https://wa.me/{{ $mailWaDigits }}?text=Halo%20Finance%20PT%20Utama%20Telekomindo,%20kami%20telah%20melakukan%20pembayaran%20untuk%20Invoice%20{{ urlencode($invoice->nomor_invoice) }}" class="btn-wa" target="_blank">
                    Konfirmasi Pembayaran via WhatsApp ({{ $mailHotline }})
                </a>
            </div>

            <p style="font-size: 12px; color: #94a3b8; font-style: italic; margin-top: 16px;">
                *Apabila Bapak/Ibu telah melakukan pembayaran sebelum email pemberitahuan ini sampai, mohon abaikan email ini.
            </p>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div style="font-weight: 600; color: #334155; margin-bottom: 4px;">PT UTAMA TELEKOMINDO</div>
            <div>Griya Asri 1 Blok A9 No. 16, Bekasi 17510, Indonesia</div>
            <div>Hotline / WhatsApp: {{ $mailHotline }} &bull; Email: {{ $mailEmailPrimary }} / {{ $mailEmailAlt }}</div>
            <div style="margin-top: 10px; font-size: 11px; color: #94a3b8;">
                Email dibuat secara otomatis oleh TERA (Telecommunication Equipment Rental &amp; Asset Management) System.
            </div>
        </div>
    </div>
</body>
</html>

