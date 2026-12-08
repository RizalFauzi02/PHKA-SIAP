<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?> - SIAP</title>
    <link rel="stylesheet" href="<?= base_url('assets/app-assets/Bootstrap 4/Template/layout_1/LTR/default/full/assets/css/bootstrap.min.css'); ?>">
    <style>body { background: #f5f6fa; } .document-card { max-width: 900px; margin: 3rem auto; }</style>
</head>
<body>
    <div class="container px-3">
        <div class="card document-card shadow-sm border-0">
            <div class="card-header bg-success text-white">
                <h1 class="h5 mb-0">Dokumen SPT</h1>
            </div>
            <div class="card-body">
                <p class="mb-1"><strong>Nama Pasien:</strong> <?= htmlspecialchars($spt['nama_pasien'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="text-muted small">Link berlaku sampai <?= htmlspecialchars($expiresAt, ENT_QUOTES, 'UTF-8'); ?>.</p>
                <?php if (!empty($documents)) { ?>
                    <div class="list-group">
                        <?php foreach ($documents as $document) { ?>
                            <a class="list-group-item list-group-item-action" href="<?= htmlspecialchars(base_url('spt-public/document-file?token=' . rawurlencode($token) . '&id_dokumen=' . (int) ($document['id_dokumen'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">
                                <?= htmlspecialchars($document['file_name'] ?? 'Dokumen', ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        <?php } ?>
                    </div>
                <?php } else { ?>
                    <div class="alert alert-warning mb-0">Dokumen tidak tersedia.</div>
                <?php } ?>
            </div>
        </div>
    </div>
</body>
</html>
