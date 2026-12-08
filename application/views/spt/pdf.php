<?php
$spt = $spt ?? [];
$e = static function ($value, $fallback = '...........................') {
    $value = trim((string) $value);
    return htmlspecialchars($value !== '' ? $value : $fallback, ENT_QUOTES, 'UTF-8');
};
$formatDate = static function ($value) {
    $timestamp = strtotime((string) $value);
    return $timestamp !== false ? date('d/m/Y', $timestamp) : date('d/m/Y');
};
$formatMoney = static function ($value) {
    if ($value === null || $value === '') {
        return '..................................................';
    }

    if (is_numeric($value) && (float) $value === 0.0) {
        return 'Rp. .....................';
    }

    return 'Rp. ' . number_format((float) $value, 0, ',', '.');
};
$patientName = trim((string) ($spt['nama_pasien'] ?? ''));
$details = $spt['detail'] ?? [];
$logoWidth = 155;
$logoHeight = 45;
$logoSrc = '';
$logoPath = FCPATH . 'assets/app-assets/img/logo.png';
if (is_file($logoPath)) {
    $logoData = file_get_contents($logoPath);
    if ($logoData !== false) {
        $logoSrc = 'data:image/png;base64,' . base64_encode($logoData);
    }
}
?>
<!doctype html>
<!-- PDF layout revision: 2026-12-04 -->
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>SPT - <?= $e($patientName, 'Pasien'); ?></title>
    <style>
        @page {
            margin: 13mm 15mm 14mm 15mm;
        }

        body {
            color: #111;
            font-family: bookman, serif;
            font-size: 10pt;
            line-height: 2;
        }

        .header {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 5px;
        }

        .header td {
            vertical-align: middle;
        }

        .header .logo-cell {
            width: 36.5%;
        }

        .header .logo {
            display: block;
            width: 105px;
            height: 27px;
        }

        .header .important-box {
            width: 25%;
            border: 1px solid #000000;
            color: #000000;
            font-size: 21pt;
            font-weight: bold;
            line-height: 1.2;
            text-align: center;
            height: 27px;
            padding: 2px 6px;
            white-space: nowrap;
        }

        .header .address {
            width: 38.5%;
            text-align: right;
            font-size: 8.5pt;
            line-height: 2;
        }

        .header-rule {
            width: 100%;
            height: 4px;
            border: 0;
            background-color: black;
            margin: 8px 0 24px;
        }

        .title {
            margin: 0 0 16px;
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
        }

        .intro {
            margin: 0 0 9px;
            text-align: justify;
            line-height: 2;
        }

        .salutation {
            margin-bottom: 8px;
        }

        .patient-table,
        .detail-table {
            width: 100%;
            border-collapse: collapse;
        }

        .patient-table {
            margin: 12px 0 15px;
        }

        .patient-table td {
            padding: 2px 0;
            vertical-align: top;
        }

        .patient-table .label {
            width: 25%;
        }

        .patient-table .separator {
            width: 2%;
            text-align: center;
        }

        .patient-table .value {
            width: 73%;
        }

        .detail-table {
            margin-top: 5px;
            page-break-inside: auto;
        }

        .detail-table th,
        .detail-table td {
            padding: 5px 6px;
            vertical-align: top;
            border: 1px solid #111;
        }

        .detail-table thead th {
            border-bottom: 1px solid #111;
            text-align: left;
            font-weight: bold;
        }

        .detail-table tbody td {
            border: 1px solid #111;
        }

        .detail-table .action {
            width: 49%;
        }

        .detail-table .indication {
            width: 34%;
        }

        .detail-table .cost {
            width: 17%;
            text-align: left;
            white-space: nowrap;
        }

        .detail-table th:nth-child(1),
        .detail-table td:nth-child(1),
        .detail-table th:nth-child(2),
        .detail-table td:nth-child(2) {
            text-align: center;
        }

        .agreement {
            margin: 14px 0 18px;
            line-height: 2;
        }

        .total-cost {
            line-height: 2;
        }

        .signature {
            width: 100%;
            border-collapse: collapse;
        }

        .signature td {
            vertical-align: top;
        }

        .signature .location {
            text-align: left;
            padding-bottom: 4px;
        }

        .signature .person {
            width: 55%;
            padding-top: 0;
        }

        .signature-space {
            margin-top: 0;
        }

        .document-footer {
            position: fixed;
            right: 0;
            bottom: -8mm;
            text-align: right;
            font-size: 8.5pt;
        }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td class="logo-cell">
                <?php if ($logoSrc !== '') { ?>
                    <img class="logo" src="<?= $logoSrc; ?>" width="<?= $logoWidth; ?>" height="<?= $logoHeight; ?>" style="width: <?= $logoWidth; ?>px; height: <?= $logoHeight; ?>px;" alt="Logo">
                <?php } ?>
            </td>
            <td class="important-box">PENTING</td>
            <td class="address">
                Kaveling Komersial Galuh Mas<br>
                Jl. Arteri Galuh Mas Karawang<br>
                Telp (+62-267)
            </td>
        </tr>
    </table>
    <hr class="header-rule">

    <h1 class="title">PERSETUJUAN PEMERIKSAAN/TINDAKAN PASIEN PERUSAHAAN</h1>

    <div class="salutation">Kepada Yth,<br>Bapak/Ibu</div>

    <p class="intro">Dengan Hormat,</p>
    <p class="intro">Terimakasih atas kepercayaannya Dokter/Bapak/Ibu terhadap RS Primaya dengan memberikan kesempatan kepada kami untuk merawat pasien yang berasal dari perusahaan Dokter/Ibu/Bapak. Dengan ini kami beritahukan bahwa Karyawan atau Keluarga Karyawan tersebut dibawah ini:</p>

    <table class="patient-table">
        <tr><td class="label">Nama pasien</td><td class="separator">:</td><td class="value"><?= $e($spt['nama_pasien'] ?? '', '................'); ?></td></tr>
        <tr><td class="label">No. Rekam Medis</td><td class="separator">:</td><td class="value"><?= $e($spt['no_rekam_medis'] ?? '', '................'); ?></td></tr>
        <tr><td class="label">Nama Karyawan</td><td class="separator">:</td><td class="value"><?= $e($spt['nama_karyawan'] ?? '', '................'); ?></td></tr>
        <tr><td class="label">No. Pegawai</td><td class="separator">:</td><td class="value"><?= $e($spt['no_pegawai'] ?? '', '................'); ?></td></tr>
        <tr><td class="label">Status</td><td class="separator">:</td><td class="value"><?= $e($spt['status_karyawan'] ?? '', '................'); ?></td></tr>
        <tr><td class="label">Jaminan</td><td class="separator">:</td><td class="value"><?= $e($spt['jaminan'] ?? '', '................'); ?></td></tr>
        <tr><td class="label">Diagnosa</td><td class="separator">:</td><td class="value"><?= $e($spt['diagnosa'] ?? '', '................'); ?></td></tr>
        <tr><td class="label">DPJP</td><td class="separator">:</td><td class="value"><?= $e($spt['dpjp'] ?? '', '................'); ?></td></tr>
    </table>

    <table class="detail-table">
        <thead>
            <tr>
                <th class="action">PEMERIKSAAN/ TINDAKAN</th>
                <th class="indication">INDIKASI</th>
                <th class="cost">PERKIRAAN BIAYA*</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($details)) { ?>
                <?php foreach ($details as $detail) { ?>
                    <tr>
                        <td><?= $e($detail['pemeriksaan_tindakan'] ?? ''); ?></td>
                        <td><?= $e($detail['indikasi'] ?? ''); ?></td>
                        <td class="cost"><?= $formatMoney($detail['perkiraan_biaya'] ?? null); ?></td>
                    </tr>
                <?php } ?>
            <?php } else { ?>
                <tr>
                    <td colspan="3">Belum ada detail pemeriksaan/tindakan.</td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

    <p class="total-cost">Perkiraan biaya total : <?= $formatMoney($spt['perkiraan_biaya_total'] ?? null); ?></p>
    <p class="agreement">Dengan ini setuju dilakukan Pemeriksaan/ tindakan tersebut diatas dengan harga tercantum.</p>

    <table class="signature">
        <tr>
            <td class="person">
                <div class="location">Karawang, <?= $formatDate($spt['created_at'] ?? null); ?></div>
                Petugas RS<br><br><br><br><br><div class="signature-space">(.................................)</div>
            </td>
        </tr>
    </table>

    <div class="document-footer">FORM/PHG-PHKA/ADM-007</div>
</body>
</html>
