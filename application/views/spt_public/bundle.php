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
        .bundle-page { min-height: 100vh; padding: 2rem 0 3rem; }
        .bundle-card { border: 0; box-shadow: 0 .25rem 1rem rgba(0, 0, 0, .08); }
        .bundle-expiry-card { border-left: 4px solid #ffc107; box-shadow: 0 .2rem .75rem rgba(0, 0, 0, .05); }
        .bundle-expiry-card .icon { color: #d39e00; }
        .bundle-expiry-label { font-size: .72rem; letter-spacing: .04em; text-transform: uppercase; color: #856404; font-weight: 700; }
        .bundle-expiry-value { color: #533f03; font-weight: 600; }
        .bundle-dt-toolbar,
        .bundle-dt-footer { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
        .bundle-dt-toolbar { margin-bottom: 1rem; }
        .bundle-dt-footer { padding-top: 1rem; }
        .bundle-dt-toolbar .dataTables_length,
        .bundle-dt-toolbar .dataTables_filter,
        .bundle-dt-footer .dataTables_info,
        .bundle-dt-footer .dataTables_paginate { float: none; margin: 0; }
        .bundle-dt-toolbar .dataTables_filter label { display: flex; align-items: center; margin: 0; }
        .bundle-dt-toolbar .dataTables_filter input { width: 240px; margin-left: .5rem; }
        .bundle-dt-container { width: 100%; overflow-x: auto; }
        .bundle-dt-toolbar select,
        .bundle-dt-toolbar input { min-height: 36px; }
        .bundle-dt-footer .dataTables_paginate { white-space: nowrap; }
        .bundle-dt-footer .paginate_button { margin-left: .2rem; }
        .bundle-table { min-width: 720px; }
        .bundle-page > .container-fluid > .d-flex:first-child > div:first-child p { display: none; }
        .bundle-table th { white-space: nowrap; }
        .bundle-table td { vertical-align: middle; }
        .bundle-document { display: block; max-width: 320px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .bundle-document + .bundle-document { margin-top: .35rem; }
        @media (max-width: 767.98px) {
            .bundle-page { padding-top: 1.25rem; }
            .bundle-dt-toolbar,
            .bundle-dt-footer { align-items: stretch; flex-direction: column; }
            .bundle-dt-toolbar .dataTables_filter input { width: 100%; }
            .bundle-dt-toolbar .dataTables_filter label { justify-content: space-between; }
            .bundle-dt-footer .dataTables_paginate { text-align: left; }
        }
    </style>
</head>
<body>
    <main class="bundle-page">
        <div class="container-fluid px-3 px-md-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
                <div>
                    <div class="small text-uppercase text-success font-weight-bold">SIAP</div>
                    <h1 class="h3 mb-1">Dokumen SPT</h1>
                    <p class="text-muted mb-0">Daftar dokumen sesuai range export · berlaku sampai <?= htmlspecialchars($expiresAt, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <a class="btn btn-success mt-3 mt-md-0" href="<?= htmlspecialchars(base_url('spt-public/bundle-download?token=' . rawurlencode($token)), ENT_QUOTES, 'UTF-8'); ?>">
                    <i class="icon-download mr-1"></i> Download Semua Dokumen (ZIP)
                </a>
            </div>

            <div class="card bundle-expiry-card mb-4">
                <div class="card-body py-3">
                    <div class="d-flex align-items-start">
                        <i class="icon-alarm mr-3 mt-1" aria-hidden="true"></i>
                        <div>
                            <div class="bundle-expiry-label">Informasi akses link</div>
                            <div class="bundle-expiry-value">Link ini aktif selama <?= htmlspecialchars($expiryDuration ?? '10 menit', ENT_QUOTES, 'UTF-8'); ?> sejak file Excel dibuat.</div>
                            <div class="small text-muted mt-1">
                                Dibuat pada: <strong><?= htmlspecialchars($generatedAt ?? '-', ENT_QUOTES, 'UTF-8'); ?> WIB</strong>
                                <span class="mx-1">|</span>
                                Berlaku sampai: <strong><?= htmlspecialchars($expiresAt ?? '-', ENT_QUOTES, 'UTF-8'); ?> WIB</strong>
                            </div>
                            <div class="small text-muted">Data pada halaman ini mengikuti range tanggal yang digunakan saat export Excel.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card bundle-card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                    <h5 class="card-title mb-0">Daftar Pasien dan Dokumen SPT</h5>
                    <span class="text-muted small">Total: <?= count($rows ?? []); ?> pasien</span>
                </div>
                <div class="card-body">
                    <div class="bundle-dt-container">
                        <table id="bundle-spt-table" class="table table-bordered table-striped table-hover bundle-table w-100">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Pasien</th>
                                    <th>Tanggal Lahir</th>
                                    <th>Dokumen SPT</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (($rows ?? []) as $index => $row) { ?>
                                    <?php
                                    $tanggalLahirRaw = (string) ($row['tanggal_lahir'] ?? '');
                                    $tanggalLahir = '-';
                                    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalLahirRaw) && strtotime($tanggalLahirRaw) !== false) {
                                        $tanggalLahir = date('d-m-Y', strtotime($tanggalLahirRaw));
                                    }
                                    ?>
                                    <tr>
                                        <td><?= $index + 1; ?></td>
                                        <td><?= htmlspecialchars($row['nama_pasien'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?= htmlspecialchars($tanggalLahir, ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <?php if (!empty($row['dokumen'])) { ?>
                                                <?php foreach ($row['dokumen'] as $document) { ?>
                                                    <?php
                                                    $documentId = (int) ($document['id_dokumen'] ?? 0);
                                                    $idSpt = (int) ($row['id_spt'] ?? 0);
                                                    $documentUrl = base_url('spt-public/bundle-file?token=' . rawurlencode($token) . '&id_dokumen=' . $documentId . '&id_spt=' . $idSpt);
                                                    $extension = strtolower((string) ($document['file_extension'] ?? pathinfo($document['file_name'] ?? '', PATHINFO_EXTENSION)));
                                                    ?>
                                                    <?php if ($extension === 'pdf') { ?>
                                                        <button type="button" class="btn btn-sm btn-outline-danger bundle-document bundle-document-preview" data-document-url="<?= htmlspecialchars($documentUrl, ENT_QUOTES, 'UTF-8'); ?>" data-document-name="<?= htmlspecialchars($document['file_name'] ?? 'Dokumen PDF', ENT_QUOTES, 'UTF-8'); ?>">
                                                            <i class="icon-file-pdf mr-1"></i> Preview <?= htmlspecialchars($document['file_name'] ?? 'Dokumen PDF', ENT_QUOTES, 'UTF-8'); ?>
                                                        </button>
                                                    <?php } else { ?>
                                                        <a class="btn btn-sm btn-outline-secondary bundle-document" href="<?= htmlspecialchars($documentUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">
                                                            <i class="icon-file-download mr-1"></i> <?= htmlspecialchars($document['file_name'] ?? 'Dokumen', ENT_QUOTES, 'UTF-8'); ?>
                                                        </a>
                                                    <?php } ?>
                                                <?php } ?>
                                            <?php } else { ?>
                                                <span class="text-muted">Belum ada dokumen</span>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="bundlePdfModal" tabindex="-1" role="dialog" aria-labelledby="bundlePdfModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title text-truncate" id="bundlePdfModalLabel">Preview Dokumen PDF</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body p-0">
                    <iframe id="bundlePdfFrame" title="Preview dokumen PDF" src="" style="display:block;width:100%;height:78vh;border:0"></iframe>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template/global_assets/js/main/jquery.min.js'); ?>"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template/global_assets/js/main/bootstrap.bundle.min.js'); ?>"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template/global_assets/js/plugins/tables/datatables/datatables.min.js'); ?>"></script>
    <script>
        $(function() {
            $('#bundle-spt-table').DataTable({
                responsive: true,
                autoWidth: false,
                pageLength: 10,
                dom: '<"bundle-dt-toolbar"<"bundle-dt-length"l><"bundle-dt-search"f>>rt<"bundle-dt-footer"<"bundle-dt-info"i><"bundle-dt-pagination"p>>',
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                }
            });

            $('#bundle-spt-table_length select').addClass('form-control form-control-sm d-inline-block w-auto mx-1');
            $('#bundle-spt-table_filter input').addClass('form-control form-control-sm');

            $('#bundle-spt-table').on('click', '.bundle-document-preview', function() {
                $('#bundlePdfModalLabel').text($(this).data('document-name') || 'Preview Dokumen PDF');
                $('#bundlePdfFrame').attr('src', $(this).data('document-url'));
                $('#bundlePdfModal').modal('show');
            });

            $('#bundlePdfModal').on('hidden.bs.modal', function() {
                $('#bundlePdfFrame').attr('src', '');
                $('#bundlePdfModalLabel').text('Preview Dokumen PDF');
            });
        });
    </script>
</body>
</html>
