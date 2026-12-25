<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Certificate of Competency</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 14px;
            line-height: 1.6;
            color: #333;
        }

        .kop-surat {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px double #000;
            padding-bottom: 10px;
        }

        .kop-surat h2 {
            margin: 0;
            font-size: 20px;
            text-transform: uppercase;
        }

        .kop-surat p {
            margin: 5px 0 0 0;
            font-size: 12px;
        }

        .judul-surat {
            text-align: center;
            margin-bottom: 30px;
        }

        .judul-surat h3 {
            margin: 0;
            text-transform: uppercase;
            text-decoration: underline;
        }

        .content {
            margin-bottom: 30px;
            text-align: justify;
        }

        .table-data {
            margin: 20px auto;
            width: 80%;
        }

        .table-data td {
            padding: 5px;
        }

        .footer {
            margin-top: 50px;
            float: right;
            width: 250px;
            text-align: center;
        }

        .qr-section {
            margin-top: 15px;
            margin-bottom: 15px;
        }

        .clear {
            clear: both;
        }
    </style>
</head>

<body>

    <div class="kop-surat">
        <h2>EXAMPLE POLYTECHNIC</h2>
        <p>Office of Academic Certification</p>
        <p>Website: www.example.com | Email: info@example.com</p>
    </div>

    <div class="judul-surat">
        <h3>CERTIFICATE OF COMPETENCY</h3>
        <p>Certificate No. {{ $asesmen->certificate_code }}</p>
    </div>

    <div class="content">
        <p>This is to certify that:</p>

        <table class="table-data">
            <tr>
                <td width="35%">Student Name</td>
                <td width="5%">:</td>
                <td width="60%"><strong>{{ $asesmen->user->name }}</strong></td>
            </tr>
            <tr>
                <td>Student ID</td>
                <td>:</td>
                <td>{{ $asesmen->user->nim }}</td>
            </tr>
            <tr>
                <td>Study Program</td>
                <td>:</td>
                <td>{{ $asesmen->sertifikasi->prodi?->nama_prodi ?? '-' }}</td>
            </tr>
        </table>

        <p>has been declared <strong>COMPETENT</strong> in the competency assessment held on
            {{ \Carbon\Carbon::parse($asesmen->tanggal_asesmen)->translatedFormat('d F Y') }} for the following certification:
        </p>

        <table class="table-data">
            <tr>
                <td width="35%">Certification</td>
                <td width="5%">:</td>
                <td width="60%"><strong>{{ $asesmen->sertifikasi->nama_sertifikasi }}</strong></td>
            </tr>
            <tr>
                <td>Issuing Institution</td>
                <td>:</td>
                <td>{{ $asesmen->sertifikasi->lembaga }}</td>
            </tr>
            <tr>
                <td>Level</td>
                <td>:</td>
                <td>{{ ['Nasional' => 'National', 'Internasional' => 'International'][$asesmen->sertifikasi->level] ?? $asesmen->sertifikasi->level }}</td>
            </tr>
        </table>

        <p>This document is issued by the system as temporary proof until the official certificate is released by the
            issuing institution. Scan the QR code to verify it.</p>
    </div>

    <div class="footer">
        <p>Issued on {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>

        <div class="qr-section">
            <img src="data:image/svg+xml;base64,{{ $qrCode }}" alt="Verification QR code" width="120">
        </div>

        <p><strong>Certification Office</strong></p>
    </div>

    <div class="clear"></div>

</body>

</html>