<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?> - SIAP</title>
    <link rel="shortcut icon" href="<?= base_url('assets/app-assets/img/logo.png'); ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app-assets/Bootstrap 4/Template/global_assets/css/icons/icomoon/styles.min.css'); ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app-assets/Bootstrap 4/Template/layout_1/LTR/default/full/assets/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app-assets/Bootstrap 4/Template/layout_1/LTR/default/full/assets/css/components.min.css'); ?>">
    <style>
        body { background: #f5f6fa; }
        .public-spt-page { min-height: 100vh; padding: 2rem 0; }
        .public-spt-brand { color: #198754; font-weight: 700; letter-spacing: .02em; }
        .public-spt-card { border: 0; box-shadow: 0 .25rem 1rem rgba(0, 0, 0, .08); }
        .public-spt-table th { white-space: nowrap; }
        .public-spt-table td { vertical-align: middle; }
        .public-spt-document { display: block; max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    </style>
</head>
<body>
    <main class="public-spt-page">
        <div class="container-fluid px-3 px-md-4">
            <div class="mb-4">
                <div class="small text-uppercase public-spt-brand">SIAP</div>
                <h1 class="h3 mb-1">Data Surat Persetujuan Tindakan/Pemeriksaan</h1>
                <p class="text-muted mb-0">Tampilan publik data SPT · read-only</p>
            </div>

            <div class="card public-spt-card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                    <h5 class="card-title mb-0">Daftar SPT</h5>
                    <span class="text-muted small">Total: <?= count($spt ?? []); ?> data</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="public-spt-table" class="table table-bordered table-striped table-hover public-spt-table w-100">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Pasien</th>
                                    <th>Tanggal Lahir</th>
                                    <th>Jaminan</th>
                                    <th>Dokumen SPT</th>
                                    <th>Status Follow Up</th>
                                    <th>Status ACC</th>
                                    <th>Tanggal Dibuat</th>
                                    <th>Dibuat Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (($spt ?? []) as $index => $row) { ?>
                                    <?php
                                    $tanggalLahirRaw = (string) ($row['tanggal_lahir'] ?? '');
                                    $tanggalLahir = '-';
                                    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalLahirRaw) && strtotime($tanggalLahirRaw) !== false) {
                                        $tanggalLahir = date('d-m-Y', strtotime($tanggalLahirRaw));
                                    }
                                    $followUpAt = !empty($row['follow_up_at']) && strtotime($row['follow_up_at']) !== false
                                        ? date('d-m-Y H:i', strtotime($row['follow_up_at'])) : '';
                                    $accAt = !empty($row['acc_at']) && strtotime($row['acc_at']) !== false
                                        ? date('d-m-Y H:i', strtotime($row['acc_at'])) : '';
                                    $namaPembuat = trim((string) ($row['nama_pembuat'] ?? ''));
                                    $userLogin = trim((string) ($row['dibuat_oleh'] ?? ''));
                                    $dibuatOleh = $namaPembuat !== '' && $userLogin !== ''
                                        ? $namaPembuat . ' - ' . $userLogin
                                        : ($namaPembuat !== '' ? $namaPembuat : ($userLogin !== '' ? $userLogin : '-'));
                                    ?>
                                    <tr>
                                        <td><?= $index + 1; ?></td>
                                        <td><?= htmlspecialchars($row['nama_pasien'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?= htmlspecialchars($tanggalLahir, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?= htmlspecialchars(trim((string) ($row['jaminan'] ?? '')) !== '' ? $row['jaminan'] : '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <?php if (!empty($row['dokumen'])) { ?>
                                                <?php foreach ($row['dokumen'] as $document) { ?>
                                                    <span class="public-spt-document" title="<?= htmlspecialchars($document['file_name'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>">
                                                        <i class="icon-file-text2 mr-1"></i><?= htmlspecialchars($document['file_name'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                                                    </span>
                                                <?php } ?>
                                            <?php } else { ?>
                                                <span class="text-muted">Belum ada dokumen</span>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <?php if ((int) ($row['status_follow_up'] ?? 0) === 1) { ?>
                                                <span class="badge badge-success">Sudah Follow Up<?= $followUpAt !== '' ? ' - ' . htmlspecialchars($followUpAt, ENT_QUOTES, 'UTF-8') : ''; ?></span>
                                            <?php } else { ?>
                                                <span class="badge badge-warning">Belum Follow Up</span>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <?php if ((int) ($row['status_acc'] ?? 0) === 1) { ?>
                                                <span class="badge badge-success">Sudah ACC<?= $accAt !== '' ? ' - ' . htmlspecialchars($accAt, ENT_QUOTES, 'UTF-8') : ''; ?></span>
                                            <?php } else { ?>
                                                <span class="badge badge-warning">Belum ACC</span>
                                            <?php } ?>
                                        </td>
                                        <td><?= htmlspecialchars($row['created_at'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?= htmlspecialchars($dibuatOleh, ENT_QUOTES, 'UTF-8'); ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template/global_assets/js/main/jquery.min.js'); ?>"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template/global_assets/js/main/bootstrap.bundle.min.js'); ?>"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template/global_assets/js/plugins/tables/datatables/datatables.min.js'); ?>"></script>
    <script>
        $(function() {
            $('#public-spt-table').DataTable({
                responsive: true,
                autoWidth: false,
                pageLength: 10,
                order: [[7, 'desc']],
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        first: 'Awal',
                        last: 'Akhir',
                        next: 'Berikutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });
        });
    </script>
</body>
</html>
