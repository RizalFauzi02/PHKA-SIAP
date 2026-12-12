<?php $isRole = (int) ($_SESSION['is_role'] ?? 0); ?>
<?php $showEditHistory = !empty($showEditHistory); ?>
<?php $isHistoryViewer = in_array($isRole, [1, 2, 3, 5], true); ?>
<?php $showActionColumn = $isRole === 1 || $isRole === 2 || $isRole === 3 || $isRole === 4 || $isRole === 5 || ($showEditHistory && $isHistoryViewer); ?>
<?php $actionColumnVisible = $showActionColumn; ?>

<style>
    .spt-swal-icon {
        width: 4.5rem !important;
        height: 4.5rem !important;
        margin: .75rem auto !important;
        font-size: 1rem !important;
    }

    .spt-swal-icon .swal2-icon-content {
        font-size: 2.5rem !important;
    }

    .spt-pending-icon {
        width: 6rem !important;
        height: 6rem !important;
        margin: .75rem auto !important;
        font-size: .8rem !important;
    }

    .spt-pending-icon .swal2-icon-content {
        font-size: 4rem !important;
    }

    .spt-document-cell {
        overflow: hidden;
    }

    .spt-patient-revision-placeholder {
        color: transparent;
    }

    .spt-patient-revision-document-cell {
        position: relative;
        overflow: visible !important;
        background-color: #fff3f3 !important;
        border-right-color: transparent !important;
        border-top-color: #dc3545 !important;
        border-bottom-color: #dc3545 !important;
    }

    .spt-patient-revision-placeholder {
        background-color: #fff3f3 !important;
        border-left-color: transparent !important;
        border-right-color: transparent !important;
        border-top-color: #dc3545 !important;
        border-bottom-color: #dc3545 !important;
    }

    .spt-patient-revision-last-placeholder {
        border-right-color: #dc3545 !important;
    }

    .spt-patient-revision-text {
        position: absolute;
        top: 50%;
        left: 0;
        z-index: 2;
        display: block;
        width: 100%;
        font-weight: 700;
        font-size: 1rem !important;
        white-space: normal;
        overflow-wrap: anywhere;
        line-height: 1.35;
        text-align: center;
        transform: translateY(-50%);
    }

    .spt-cost-notice-document-cell {
        position: relative;
        overflow: visible !important;
        background-color: #fff3f3 !important;
        border-right-color: transparent !important;
        border-top-color: #dc3545 !important;
        border-bottom-color: #dc3545 !important;
    }

    .spt-cancel-notice-document-cell {
        position: relative;
        overflow: visible !important;
        background-color: #fff3f3 !important;
        border-right-color: #dc3545 !important;
        border-top-color: #dc3545 !important;
        border-bottom-color: #dc3545 !important;
    }

    .spt-cost-notice-placeholder {
        color: transparent;
        background-color: #fff3f3 !important;
        border-left-color: transparent !important;
        border-right-color: transparent !important;
        border-top-color: #dc3545 !important;
        border-bottom-color: #dc3545 !important;
    }

    .spt-cancel-notice-placeholder {
        color: transparent;
        background-color: #fff3f3 !important;
        border-left-color: transparent !important;
        border-right-color: transparent !important;
        border-top-color: #dc3545 !important;
        border-bottom-color: #dc3545 !important;
    }

    .spt-cost-notice-last-placeholder {
        border-right-color: #dc3545 !important;
    }

    .spt-cost-notice-text {
        position: absolute;
        top: 50%;
        left: 0;
        z-index: 2;
        display: block;
        width: 100%;
        font-weight: 700;
        font-size: 1rem !important;
        white-space: normal;
        overflow-wrap: anywhere;
        line-height: 1.35;
        text-align: center;
        transform: translateY(-50%);
    }

    .spt-cancel-info-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2rem;
        height: 2rem;
        padding: 0;
        border: 0;
        border-radius: 50%;
        background-color: #dc3545;
        color: #fff;
        cursor: pointer;
    }

    .spt-cancel-info-button:hover,
    .spt-cancel-info-button:focus {
        background-color: #bd2130;
        color: #fff;
        outline: none;
    }

    @media (max-width: 767.98px) {
        .spt-patient-revision-text,
        .spt-cost-notice-text {
            font-size: .10rem !important;
        }

    }

    .spt-document-link {
        display: block;
        max-width: 300px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .spt-action-buttons {
        gap: .35rem;
    }

    .spt-history-label-button {
        display: inline-flex;
        align-items: center;
        white-space: nowrap;
    }

    .spt-admin-actions {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
    }

    .spt-detail-table th,
    .spt-detail-table td {
        vertical-align: middle;
    }

    .spt-admin-cost-table {
        width: 100%;
        table-layout: fixed;
    }

    .spt-admin-cost-table th,
    .spt-admin-cost-table td {
        overflow-wrap: anywhere;
        word-break: break-word;
        white-space: normal;
    }

    .spt-admin-cost-table th:first-child,
    .spt-admin-cost-table td:first-child {
        width: 7%;
    }

    .spt-admin-cost-table th:nth-child(2),
    .spt-admin-cost-table td:nth-child(2) {
        width: 20%;
    }

    .spt-admin-cost-table th:nth-child(3),
    .spt-admin-cost-table td:nth-child(3) {
        width: 20%;
    }

    .spt-admin-cost-table th:last-child,
    .spt-admin-cost-table td:last-child {
        width: 20%;
    }

    .spt-admin-cost-table .spt-cost-cell,
    .spt-admin-cost-table .spt-cost-cell input,
    .spt-admin-cost-table .spt-cost-total {
        white-space: nowrap;
    }

    .spt-admin-cost-table .spt-cost-cell input {
        width: 100%;
        min-width: 0;
    }

    .spt-detail-table .spt-detail-number {
        width: 45px;
        text-align: center;
    }

    .spt-detail-table .spt-detail-action {
        width: 70px;
    }

    .spt-detail-input {
        min-height: 38px;
        resize: none;
        overflow: hidden;
        line-height: 1.5;
    }

    .spt-table-filter {
        width: auto;
        min-width: 170px;
        margin-right: .5rem;
        margin-bottom: .25rem;
    }

    .spt-length-search {
        display: inline-flex;
        align-items: center;
        margin: 0 0 0 .75rem;
        white-space: nowrap;
    }

    .spt-length-search input {
        width: 180px;
        margin-left: .5rem;
        margin-bottom: 0;
    }

    .spt-history-toggle {
        position: relative;
        display: inline-flex;
        align-items: center;
        gap: .65rem;
        min-height: 38px;
        margin-bottom: 0;
        padding: .35rem .7rem .35rem .45rem;
        border: 1px solid #dfe3e8;
        border-radius: 999px;
        background: #f8f9fa;
        color: #495057;
        cursor: pointer;
        user-select: none;
        transition: border-color .2s ease, background-color .2s ease, box-shadow .2s ease;
    }

    .spt-history-toggle:hover {
        border-color: #20a060;
        background: #f1fbf5;
    }

    .spt-history-toggle:focus-within {
        border-color: #20a060;
        box-shadow: 0 0 0 .2rem rgba(32, 160, 96, .2);
    }

    .spt-history-toggle input {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    .spt-history-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
        width: 42px;
        height: 24px;
        flex: 0 0 42px;
        border-radius: 999px;
        background: #adb5bd;
        transition: background-color .2s ease;
    }

    .spt-history-switch-thumb {
        position: absolute;
        top: 3px;
        left: 3px;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: #fff;
        color: #6c757d;
        font-size: 10px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .25);
        transition: transform .2s ease, color .2s ease;
    }

    .spt-history-toggle input:checked ~ .spt-history-switch {
        background: #198754;
    }

    .spt-history-toggle input:checked ~ .spt-history-switch .spt-history-switch-thumb {
        color: #198754;
        transform: translateX(18px);
    }

    .spt-history-toggle-copy {
        display: flex;
        flex-direction: column;
        line-height: 1.15;
    }

    .spt-history-toggle-title {
        font-weight: 600;
        font-size: .85rem;
    }

    .spt-history-toggle-state {
        margin-top: .15rem;
        color: #6c757d;
        font-size: .7rem;
    }

    .spt-history-state-history {
        display: none;
    }

    .spt-history-toggle input:checked ~ .spt-history-toggle-copy .spt-history-state-active {
        display: none;
    }

    .spt-history-toggle input:checked ~ .spt-history-toggle-copy .spt-history-state-history {
        display: inline;
        color: #198754;
        font-weight: 600;
    }

    @media (max-width: 767.98px) {
        .spt-history-toggle {
            margin-top: .75rem;
            margin-left: 0 !important;
        }
    }

    .spt-edit-history-row > td {
        background-color: #f8f9fa !important;
        color: #6c757d;
    }

    @keyframes spt-notification-blink {
        0%, 100% { background-color: rgba(220, 53, 69, .12); }
        50% { background-color: rgba(220, 53, 69, .65); }
    }

    #table-spt tbody tr.spt-notification-highlight > td {
        animation: spt-notification-blink .8s ease-in-out infinite;
        border-top-color: #dc3545 !important;
        border-bottom-color: #dc3545 !important;
    }

    .spt-pending-cost-badge {
        display: inline-block;
        margin-left: .5rem;
        padding: .25rem .55rem;
        background-color: #dc3545;
        color: #fff;
        font-size: .95rem;
        font-weight: 700;
        line-height: 1.25;
        vertical-align: middle;
        animation: spt-pending-cost-blink 1s ease-in-out infinite;
    }

    .spt-pending-cost-badge[hidden] {
        display: none !important;
    }

    @keyframes spt-pending-cost-blink {
        0%, 100% { opacity: 1; }
        50% { opacity: .35; }
    }

    @media (max-width: 767.98px) {
        .spt-pending-cost-badge {
            display: block;
            width: fit-content;
            margin-left: 0;
            margin-top: .35rem;
        }
    }

</style>

<!-- Page header -->
<div class="page-header page-header-light">
    <div class="page-header-content header-elements-md-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-file-text2 mr-2"></i> <span class="font-weight-semibold"><?= $title; ?></span></h4>
            <a href="#" class="header-elements-toggle text-default d-md-none"><i class="icon-more"></i></a>
        </div>
    </div>
</div>
<!-- /page header -->

<!-- Content area -->
<div class="content">
    <div class="card">
        <div class="card-header header-elements-inline">
            <h5 class="card-title mb-0">
                Data Surat Persetujuan Tindakan/Pemeriksaan (SPT)
                <?php if (in_array($isRole, [1, 2, 5], true)) { ?>
                    <span id="sptPendingCostBadge" class="spt-pending-cost-badge" hidden></span>
                <?php } ?>
            </h5>
            <div class="ml-auto d-flex align-items-center">
                <?php if ($isRole === 1 || $isRole === 2) { ?>
                    <button type="button" class="btn btn-success mr-2" data-toggle="modal" data-target="#modalDownloadExcel">
                        <i class="icon-file-excel mr-1"></i> Download Excel
                    </button>
                <?php } ?>
                <?php if ($isRole === 1 || $isRole === 3) { ?>
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modalTambahSpt">
                        <i class="icon-plus3 mr-1"></i> Tambah SPT
                    </button>
                <?php } ?>
                <label class="spt-history-toggle ml-3" for="sptShowEditHistory" title="Tampilkan atau sembunyikan histori data edit">
                    <input type="checkbox" id="sptShowEditHistory"<?= $showEditHistory ? ' checked' : ''; ?> aria-controls="table-spt">
                    <span class="spt-history-switch" aria-hidden="true">
                        <span class="spt-history-switch-thumb"><i class="icon-file-text2"></i></span>
                    </span>
                    <span class="spt-history-toggle-copy">
                        <span class="spt-history-toggle-title">Tampilkan Data Edit</span>
                        <span class="spt-history-toggle-state">
                            <span class="spt-history-state-active">Data aktif</span>
                            <span class="spt-history-state-history">Histori edit</span>
                        </span>
                    </span>
                </label>
            </div>
        </div>

        <div class="card-body">
            <?php if ($this->session->flashdata('spt_success')) { ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($this->session->flashdata('spt_success'), ENT_QUOTES, 'UTF-8'); ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
            <?php } ?>
            <?php if ($this->session->flashdata('spt_error')) { ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($this->session->flashdata('spt_error'), ENT_QUOTES, 'UTF-8'); ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
            <?php } ?>
            <div class="table-responsive">
                <table id="table-spt" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Pasien</th>
                            <th>Tanggal Lahir</th>
                            <th>Jaminan</th>
                            <th>Dokumen SPT</th>
                            <?php if (!$showEditHistory) { ?>
                                <th>Status Pengajuan</th>
                                <th>Status Follow Up</th>
                                <th>Status ACC</th>
                                <th>Tanggal Dibuat</th>
                                <th>Dibuat Oleh</th>
                            <?php } ?>
                            <?php if ($showActionColumn) { ?>
                                <th class="spt-action-column<?= $actionColumnVisible ? '' : ' d-none'; ?>">Aksi</th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($spt ?? []) as $index => $row) { ?>
                            <?php $isEditHistory = !empty($row['is_edit_history']); ?>
                            <?php $isOwnSuperadminDraft = $isRole === 1
                                && (int) ($row['created_by'] ?? 0) === (int) ($_SESSION['id_user'] ?? 0)
                                && ($row['status_spt'] ?? '') === 'Draft'; ?>
                            <?php $showPatientRevisionNotice = in_array($isRole, [1, 2, 3, 5], true)
                                && !$showEditHistory
                                && !empty($row['edit_access_active'])
                                && ($row['edit_access_type'] ?? '') === 'data_pasien'; ?>
                            <?php $showSharedPendingPatientRevisionNotice = $isRole === 3
                                && !$showEditHistory
                                && !empty($row['view_access_active'])
                                && !empty($row['is_pending_edit'])
                                && ($row['edit_type'] ?? '') === 'data_pasien'
                                && (int) ($row['created_by'] ?? 0) !== (int) ($_SESSION['id_user'] ?? 0); ?>
                            <?php $showPatientRevisionCostNotice = $isRole === 3
                                && !$showEditHistory
                                && ($row['edit_type'] ?? '') === 'data_pasien'
                                && ($row['edit_status'] ?? '') === 'completed'
                                && ($row['status_spt'] ?? '') === 'Menunggu'
                                && ($row['status_biaya'] ?? '') !== 'Selesai'; ?>
                            <?php $perkiraanBiayaTotal = $row['perkiraan_biaya_total'] ?? null; ?>
                            <?php $showCostNotice = in_array($isRole, [1, 2, 5], true)
                                && !$showEditHistory
                                && ($perkiraanBiayaTotal === null
                                    || $perkiraanBiayaTotal === ''
                                    || (is_numeric($perkiraanBiayaTotal) && (float) $perkiraanBiayaTotal <= 0)); ?>
                            <tr class="<?= $isEditHistory ? 'spt-edit-history-row' : ''; ?>">
                                <td><?= $index + 1; ?></td>
                                <td>
                                    <?php $jumlahCatatan = count(array_filter($row['catatan'] ?? [], static function ($catatan) {
                                        return ($catatan['NA'] ?? 'N') === 'N';
                                    })); ?>
                                    <?php if (!$isEditHistory && $jumlahCatatan > 0) { ?>
                                        <span class="badge badge-danger rounded-circle mr-1 spt-note-count-badge" title="<?= $jumlahCatatan; ?> catatan aktif"><?= $jumlahCatatan; ?></span>
                                    <?php } ?>
                                    <?php if (!$isEditHistory) { ?>
                                    <a href="#" class="spt-patient-toggle font-weight-semibold" data-id-spt="<?= (int) $row['id_spt']; ?>" data-patient="<?= htmlspecialchars($row['nama_pasien'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>" data-status-spt="<?= htmlspecialchars($row['status_spt'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                        <?= htmlspecialchars($row['nama_pasien'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                                    </a>
                                    <?php } else { ?>
                                        <span class="font-weight-semibold">
                                            <?= htmlspecialchars($row['nama_pasien'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                                            <span class="badge badge-warning ml-1">Revisi terbaru</span>
                                            <span class="badge badge-info ml-1"><?php if (($row['edit_type'] ?? 'dokumen') === 'biaya') { ?>Revisi Biaya<?php } elseif (($row['edit_type'] ?? '') === 'data_pasien') { ?>Revisi Data Pasien<?php } else { ?>Revisi Dokumen<?php } ?></span>
                                        </span>
                                        <?php
                                        $revisionBy = trim((string) ($row['edited_by_username'] ?? ''));
                                        $revisionAt = !empty($row['edited_at']) && strtotime($row['edited_at']) !== false
                                            ? date('d-m-Y H:i', strtotime($row['edited_at']))
                                            : '';
                                        ?>
                                        <small class="d-block text-muted mt-1">
                                            Revisi <?= (int) ($row['revision_count'] ?? 1); ?>x
                                            <?php if ($revisionBy !== '') { ?> oleh <?= htmlspecialchars($revisionBy, ENT_QUOTES, 'UTF-8'); ?><?php } ?>
                                            <?= $revisionAt !== '' ? ' - ' . htmlspecialchars($revisionAt, ENT_QUOTES, 'UTF-8') : ''; ?>
                                            <?php if ((int) ($row['cost_revision_count'] ?? 0) > 0) { ?>
                                                <button type="button" class="btn btn-sm btn-link text-primary p-0 ml-1 spt-history-label-button spt-view-cost-revisions" data-id-spt="<?= (int) $row['id_spt']; ?>" title="Lihat histori revisi biaya" aria-label="Lihat histori revisi biaya">
                                                    <i class="icon-eye mr-1"></i><span>Revisi Biaya</span>
                                                </button>
                                            <?php } ?>
                                        </small>
                                    <?php } ?>
                                </td>
                                <?php
                                $tanggalLahirRaw = (string) ($row['tanggal_lahir'] ?? '');
                                $tanggalLahir = '-';
                                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalLahirRaw) && strtotime($tanggalLahirRaw) !== false) {
                                    $tanggalLahir = date('d-m-Y', strtotime($tanggalLahirRaw));
                                }
                                ?>
                                <td><?= htmlspecialchars($tanggalLahir, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?= htmlspecialchars(trim((string) ($row['jaminan'] ?? '')) !== '' ? $row['jaminan'] : '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                <?php if (($row['status_spt'] ?? '') === 'Dibatalkan') { ?>
                                <?php
                                $dibatalkanAt = !empty($row['dibatalkan_at']) && strtotime($row['dibatalkan_at']) !== false
                                    ? date('d-m-Y H:i', strtotime($row['dibatalkan_at']))
                                    : '-';
                                $alasanPembatalan = trim((string) ($row['alasan_pembatalan'] ?? ''));
                                $namaPjPembatalan = trim((string) ($row['nama_pj_pembatalan'] ?? ''));
                                ?>
                                <td class="spt-document-cell spt-cancel-notice-document-cell text-center">
                                    <button type="button" class="spt-cancel-info-button" data-alasan-pembatalan="<?= htmlspecialchars($alasanPembatalan !== '' ? $alasanPembatalan : '-', ENT_QUOTES, 'UTF-8'); ?>" data-nama-pj-pembatalan="<?= htmlspecialchars($namaPjPembatalan !== '' ? $namaPjPembatalan : '-', ENT_QUOTES, 'UTF-8'); ?>" data-dibatalkan-at="<?= htmlspecialchars($dibatalkanAt, ENT_QUOTES, 'UTF-8'); ?>" title="Lihat informasi pembatalan SPT" aria-label="Lihat informasi pembatalan SPT">
                                        <span aria-hidden="true">!</span>
                                    </button>
                                </td>
                                <?php } elseif ($showPatientRevisionNotice) { ?>
                                <td class="spt-document-cell spt-patient-revision-document-cell">
                                    <span class="font-weight-bold spt-patient-revision-text">Silahkan segera lakukan perubahaan data pasien.</span>
                                </td>
                                <?php } elseif ($showSharedPendingPatientRevisionNotice) { ?>
                                <td class="spt-document-cell spt-patient-revision-document-cell">
                                    <?php
                                    $sharedPendingNamaPembuat = trim((string) ($row['nama_pembuat'] ?? ''));
                                    $sharedPendingUserLogin = trim((string) ($row['dibuat_oleh'] ?? ''));
                                    $sharedPendingDibuatOleh = $sharedPendingNamaPembuat !== '' && $sharedPendingUserLogin !== ''
                                        ? $sharedPendingNamaPembuat . ' - ' . $sharedPendingUserLogin
                                        : ($sharedPendingNamaPembuat !== '' ? $sharedPendingNamaPembuat : ($sharedPendingUserLogin !== '' ? $sharedPendingUserLogin : '-'));
                                    $sharedPendingUsername = $sharedPendingUserLogin !== '' ? $sharedPendingUserLogin : $sharedPendingDibuatOleh;
                                    ?>
                                    <span class="text-muted">Dokumen belum diperbarui oleh <?= htmlspecialchars($sharedPendingDibuatOleh, ENT_QUOTES, 'UTF-8'); ?>. Silahkan tunggu sampai <?= htmlspecialchars($sharedPendingUsername, ENT_QUOTES, 'UTF-8'); ?> selesai memperbarui data.</span>
                                </td>
                                <?php } elseif ($showPatientRevisionCostNotice) { ?>
                                <td class="spt-document-cell">
                                    <span class="font-weight-bold">Menunggu Biaya Di Update oleh Admin.</span>
                                </td>
                                <?php } elseif ($showCostNotice) { ?>
                                <td class="spt-document-cell spt-cost-notice-document-cell">
                                    <span class="font-weight-bold spt-cost-notice-text">Belum ada Perkiraan Biaya.</span>
                                </td>
                                <?php } else { ?>
                                <td class="spt-document-cell">
                                    <?php if (!empty($row['is_pending_edit'])) { ?>
                                        <?php
                                        $pendingNamaPembuat = trim((string) ($row['nama_pembuat'] ?? ''));
                                        $pendingUserLogin = trim((string) ($row['dibuat_oleh'] ?? ''));
                                        $pendingDibuatOleh = $pendingNamaPembuat !== '' && $pendingUserLogin !== ''
                                            ? $pendingNamaPembuat . ' - ' . $pendingUserLogin
                                            : ($pendingNamaPembuat !== '' ? $pendingNamaPembuat : ($pendingUserLogin !== '' ? $pendingUserLogin : '-'));
                                        ?>
                                        <span class="text-muted">Dokumen belum diperbarui oleh <?= htmlspecialchars($pendingDibuatOleh, ENT_QUOTES, 'UTF-8'); ?>.</span>
                                    <?php } elseif (!empty($row['dokumen'])) { ?>
                                        <?php if ($isEditHistory) { ?>
                                            <span class="badge badge-warning d-block mb-1">PDF Versi Sebelum Revisi</span>
                                        <?php } ?>
                                        <?php foreach ($row['dokumen'] as $document) { ?>
                                            <?php $documentId = (int) ($document['id_dokumen'] ?? 0); ?>
                                            <?php $documentSptId = (int) ($document['id_spt'] ?? $row['id_spt']); ?>
                                            <?php $documentUrl = base_url('spt/document_file') . '?id_dokumen=' . $documentId . '&id_spt=' . $documentSptId; ?>
                                            <?php $documentExtension = strtolower(ltrim((string) ($document['file_extension'] ?? pathinfo($document['file_name'], PATHINFO_EXTENSION)), '.')); ?>
                                            <?php if ($documentExtension === 'pdf') { ?>
                                                    <a href="#" class="spt-document-link spt-document-preview mb-1" data-id-dokumen="<?= $documentId; ?>" data-document-url="<?= htmlspecialchars($documentUrl, ENT_QUOTES, 'UTF-8'); ?>" data-document-name="<?= htmlspecialchars($document['file_name'], ENT_QUOTES, 'UTF-8'); ?>" title="<?= htmlspecialchars($document['file_name'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <i class="icon-file-download mr-1"></i><?= htmlspecialchars($document['file_name'], ENT_QUOTES, 'UTF-8'); ?>
                                                </a>
                                            <?php } else { ?>
                                                <a href="<?= htmlspecialchars($documentUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="spt-document-link mb-1" data-id-dokumen="<?= $documentId; ?>" data-document-name="<?= htmlspecialchars($document['file_name'], ENT_QUOTES, 'UTF-8'); ?>" title="<?= htmlspecialchars($document['file_name'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <i class="icon-file-download mr-1"></i><?= htmlspecialchars($document['file_name'], ENT_QUOTES, 'UTF-8'); ?>
                                                </a>
                                            <?php } ?>
                                        <?php } ?>
                                    <?php } else { ?>
                                        <span class="text-muted">
                                            <?= $isEditHistory ? 'PDF versi sebelum revisi tidak tersedia' : 'Belum ada dokumen'; ?>
                                        </span>
                                    <?php } ?>
                                </td>
                                <?php } ?>
                                <?php
                                $statusSpt = trim((string) ($row['status_spt'] ?? ''));
                                $statusBiaya = trim((string) ($row['status_biaya'] ?? ''));
                                $adminActionsReady = $statusSpt !== 'Menunggu'
                                    || ($statusBiaya === 'Selesai' && !empty($row['dokumen']));
                                $canTransferPatient = $statusBiaya === 'Selesai' && !empty($row['dokumen']);
                                 if ($statusSpt === 'Dibatalkan') {
                                     $statusPengajuan = 'Dibatalkan';
                                     $statusPengajuanClass = 'badge-danger';
                                 } elseif ($statusBiaya === 'Selesai') {
                                     $statusPengajuan = 'Selesai';
                                     $statusPengajuanClass = 'badge-success';
                                 } elseif ($statusSpt === 'Draft') {
                                     $statusPengajuan = 'Draft';
                                     $statusPengajuanClass = 'badge-primary';
                                } elseif ($statusSpt === 'Menunggu') {
                                    $statusPengajuan = 'Menunggu';
                                    $statusPengajuanClass = 'badge-warning';
                                } else {
                                    $statusPengajuan = '-';
                                    $statusPengajuanClass = 'badge-secondary';
                                 }
                                 ?>
                                 <?php if (!$showEditHistory) { ?>
                                 <?php if ($statusSpt !== 'Dibatalkan' && $showPatientRevisionNotice) { ?>
                                 <td class="spt-patient-revision-placeholder" aria-label="Status Pengajuan"></td>
                                 <td class="spt-patient-revision-placeholder" aria-label="Status Follow Up"></td>
                                 <td class="spt-patient-revision-placeholder spt-patient-revision-last-placeholder" aria-label="Status ACC"></td>
                                 <?php } elseif ($statusSpt !== 'Dibatalkan' && $showCostNotice) { ?>
                                 <td class="spt-cost-notice-placeholder" aria-label="Status Pengajuan"></td>
                                 <td class="spt-cost-notice-placeholder" aria-label="Status Follow Up"></td>
                                 <td class="spt-cost-notice-placeholder spt-cost-notice-last-placeholder" aria-label="Status ACC"></td>
                                 <?php } else { ?>
                                 <td><span class="badge <?= $statusPengajuanClass; ?>"><?= htmlspecialchars($statusPengajuan, ENT_QUOTES, 'UTF-8'); ?></span></td>
                                 <td>
                                    <?php if ((int) $row['status_follow_up'] === 1) { ?>
                                        <?php $followUpAt = !empty($row['follow_up_at']) ? date('d-m-Y H:i', strtotime($row['follow_up_at'])) : ''; ?>
                                        <span class="badge badge-success spt-follow-up-status">Sudah Follow Up<?= $followUpAt !== '' ? ' - ' . htmlspecialchars($followUpAt, ENT_QUOTES, 'UTF-8') : ''; ?></span>
                                        <?php if (trim((string) ($row['nama_follow_up'] ?? '')) !== '') { ?>
                                            <span class="badge badge-primary d-block mt-1 spt-follow-up-name">Oleh: <?= htmlspecialchars($row['nama_follow_up'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php } ?>
                                    <?php } else { ?>
                                        <span class="badge badge-warning spt-follow-up-status">Belum Follow Up</span>
                                    <?php } ?>
                                </td>
                                <td>
                                    <?php if ((int) $row['status_acc'] === 1) { ?>
                                        <?php $accAt = !empty($row['acc_at']) ? date('d-m-Y H:i', strtotime($row['acc_at'])) : ''; ?>
                                        <span class="badge badge-success spt-acc-status">Sudah ACC<?= $accAt !== '' ? ' - ' . htmlspecialchars($accAt, ENT_QUOTES, 'UTF-8') : ''; ?></span>
                                        <?php if (trim((string) ($row['nama_acc'] ?? '')) !== '') { ?>
                                            <span class="badge badge-primary d-block mt-1 spt-acc-name">Oleh: <?= htmlspecialchars($row['nama_acc'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php } ?>
                                     <?php } elseif ((int) $row['status_acc'] === 2) { ?>
                                         <?php $accAt = !empty($row['acc_at']) ? date('d-m-Y H:i', strtotime($row['acc_at'])) : ''; ?>
                                         <span class="badge badge-danger spt-acc-status">Tidak di ACC<?= $accAt !== '' ? ' - ' . htmlspecialchars($accAt, ENT_QUOTES, 'UTF-8') : ''; ?></span>
                                         <?php if (trim((string) ($row['nama_acc'] ?? '')) !== '') { ?>
                                             <span class="badge badge-danger d-block mt-1 spt-acc-name">Oleh: <?= htmlspecialchars($row['nama_acc'], ENT_QUOTES, 'UTF-8'); ?></span>
                                         <?php } ?>
                                     <?php } else { ?>
                                         <span class="badge badge-warning spt-acc-status">Belum ACC</span>
                                   <?php } ?>
                                 </td>
                                 <?php } ?>
                                 <?php } ?>
                                <?php if (!$showEditHistory) { ?>
                                <td><?= htmlspecialchars($row['created_at'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                <?php
                                $namaPembuat = trim((string) ($row['nama_pembuat'] ?? ''));
                                $userLogin = trim((string) ($row['dibuat_oleh'] ?? ''));
                                $dibuatOleh = $namaPembuat !== '' && $userLogin !== ''
                                    ? $namaPembuat . ' - ' . $userLogin
                                    : ($namaPembuat !== '' ? $namaPembuat : ($userLogin !== '' ? $userLogin : '-'));
                                ?>
                                <td><?= htmlspecialchars($dibuatOleh, ENT_QUOTES, 'UTF-8'); ?></td>
                                <?php } ?>
                                <?php if ($showEditHistory && $isHistoryViewer) { ?>
                                    <td class="spt-action-column spt-action-cell">
                                        <div class="d-flex align-items-center spt-action-buttons">
                                            <?php if ((int) ($row['patient_revision_count'] ?? 0) > 0) { ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary spt-history-label-button spt-view-patient-revision" data-id-spt="<?= (int) $row['id_spt']; ?>" title="Lihat perbandingan revisi data pasien" aria-label="Lihat perbandingan revisi data pasien">
                                                    <i class="icon-eye mr-1"></i><span>Revisi Data Pasien</span>
                                                </button>
                                            <?php } ?>
                                            <?php if ((int) ($row['patient_revision_count'] ?? 0) < 1) { ?>
                                                <span class="text-muted">-</span>
                                            <?php } ?>
                                        </div>
                                    </td>
                                <?php } elseif (in_array($isRole, [1, 2, 5], true)) { ?>
                                    <td class="spt-action-column">
                                        <?php if ($isOwnSuperadminDraft && !$showEditHistory) { ?>
                                            <div class="d-flex align-items-center spt-action-buttons">
                                                <button type="button" class="btn btn-sm btn-outline-warning spt-edit-draft" data-id-spt="<?= (int) $row['id_spt']; ?>" title="Edit Draft SPT" aria-label="Edit Draft SPT">
                                                    <i class="icon-pencil7"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-success spt-submit-draft" data-id-spt="<?= (int) $row['id_spt']; ?>" title="Ajukan SPT" aria-label="Ajukan SPT">
                                                    <i class="icon-paperplane"></i>
                                                </button>
                                            </div>
                                        <?php } elseif ($isEditHistory) { ?>
                                            <span class="text-muted">-</span>
                                        <?php } elseif (!empty($row['is_pending_edit_source'])) { ?>
                                            <?php if (!empty($row['edit_access_active']) && ($row['edit_access_type'] ?? '') === 'data_pasien') { ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary spt-edit-patient-data" data-id-spt="<?= (int) $row['id_spt']; ?>" title="Revisi data pasien" aria-label="Revisi data pasien">
                                                    <i class="icon-pencil7"></i>
                                                </button>
                                            <?php } else { ?>
                                                <span class="text-muted">-</span>
                                            <?php } ?>
                                        <?php } elseif (!empty($row['is_pending_edit'])) { ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" disabled aria-disabled="true" title="Menunggu dokumen diperbarui">
                                                <i class="icon-lock2 mr-1"></i> Aksi
                                            </button>
                                        <?php } else { ?>
                                        <div class="spt-admin-actions">
                                            <?php if ($statusPengajuan === 'Menunggu') { ?>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled aria-disabled="true" title="Detail belum tersedia saat status Menunggu" aria-label="Detail belum tersedia saat status Menunggu">
                                                    <i class="icon-eye"></i>
                                                </button>
                                            <?php } else { ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary spt-view-detail" data-id-spt="<?= (int) $row['id_spt']; ?>" title="Lihat Detail SPT" aria-label="Lihat Detail SPT">
                                                    <i class="icon-eye"></i>
                                                </button>
                                            <?php } ?>
                                            <?php if ($statusPengajuan === 'Menunggu' || $statusBiaya === 'Selesai') { ?>
                                                <button type="button" class="btn btn-sm btn-outline-warning spt-admin-edit-cost" data-id-spt="<?= (int) $row['id_spt']; ?>" title="Edit Perkiraan Biaya" aria-label="Edit Perkiraan Biaya">
                                                    <i class="icon-pencil7"></i>
                                                </button>
                                            <?php } ?>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle<?= $statusSpt === 'Dibatalkan' ? ' disabled' : ''; ?>" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"<?= $statusSpt === 'Dibatalkan' ? ' disabled aria-disabled="true" tabindex="-1" title="Aksi tidak tersedia karena SPT dibatalkan."' : ''; ?>>
                                                    <i class="icon-menu7 mr-1"></i> Aksi
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right">
                                                    <button type="button" class="dropdown-item spt-confirm-action<?= (int) $row['status_follow_up'] === 1 || !$adminActionsReady ? ' disabled' : ''; ?>" data-id-spt="<?= (int) $row['id_spt']; ?>" data-action="follow-up"<?= (int) $row['status_follow_up'] === 1 || !$adminActionsReady ? ' disabled aria-disabled="true"' : ''; ?>>
                                                        <i class="icon-checkmark3 text-success mr-2"></i> Sudah di Follow Up
                                                    </button>
                                                    <button type="button" class="dropdown-item spt-confirm-action<?= in_array((int) $row['status_acc'], [1, 2], true) || !$adminActionsReady ? ' disabled' : ''; ?>" data-id-spt="<?= (int) $row['id_spt']; ?>" data-action="acc"<?= in_array((int) $row['status_acc'], [1, 2], true) || !$adminActionsReady ? ' disabled aria-disabled="true"' : ''; ?>>
                                                        <i class="icon-checkmark-circle text-primary mr-2"></i> Sudah di ACC
                                                    </button>
                                                    <?php if ($isRole === 2) { ?>
                                                    <button type="button" class="dropdown-item spt-no-acc spt-confirm-action<?= (int) $row['status_acc'] === 2 || !$adminActionsReady ? ' disabled' : ''; ?>" data-id-spt="<?= (int) $row['id_spt']; ?>" data-action="not-acc"<?= (int) $row['status_acc'] === 2 || !$adminActionsReady ? ' disabled aria-disabled="true"' : ''; ?>>
                                                        <i class="icon-cross text-danger mr-2"></i> Tidak ACC
                                                    </button>
                                                    <?php } ?>
                                                    <button type="button" class="dropdown-item spt-grant-patient-access" data-id-spt="<?= (int) $row['id_spt']; ?>">
                                                        <i class="icon-user-check text-primary mr-2"></i> Berikan Akses Revisi Data
                                                    </button>
                                                    <?php if ($isRole === 2) { ?>
                                                    <button type="button" class="dropdown-item spt-open-patient-transfer<?= $canTransferPatient ? '' : ' disabled'; ?>" data-id-spt="<?= (int) $row['id_spt']; ?>" data-patient="<?= htmlspecialchars($row['nama_pasien'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>" data-created-by="<?= htmlspecialchars($row['dibuat_oleh'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"<?= $canTransferPatient ? '' : ' disabled aria-disabled="true" title="Perkiraan biaya dan dokumen SPT harus tersedia terlebih dahulu."'; ?>>
                                                        <i class="icon-transmission text-warning mr-2"></i> Perpindahan Pasien
                                                    </button>
                                                    <?php if (($row['status_spt'] ?? '') !== 'Dibatalkan') { ?>
                                                    <button type="button" class="dropdown-item spt-open-cancel" data-id-spt="<?= (int) $row['id_spt']; ?>">
                                                        <i class="icon-blocked text-danger mr-2"></i> Batalkan SPT
                                                    </button>
                                                    <?php } ?>
                                                    <?php } ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php } ?>
                                    </td>
                                <?php } elseif ($isRole === 3) { ?>
                                    <td class="spt-action-column spt-action-cell<?= $actionColumnVisible ? '' : ' d-none'; ?>">
                                        <div class="d-flex align-items-center spt-action-buttons">
                                            <?php if ($showPatientRevisionNotice || $showSharedPendingPatientRevisionNotice) { ?>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled aria-disabled="true" title="Dokumen belum diperbarui oleh pembuat SPT" aria-label="Detail SPT dinonaktifkan sampai pembuat SPT selesai memperbarui data">
                                                    <i class="icon-eye"></i>
                                                </button>
                                            <?php } else { ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary spt-view-detail" data-id-spt="<?= (int) $row['id_spt']; ?>" title="Lihat Detail SPT" aria-label="Lihat Detail SPT">
                                                    <i class="icon-eye"></i>
                                                </button>
                                            <?php } ?>
                                            <?php if (!$isEditHistory && empty($row['view_access_active']) && ($row['status_spt'] ?? '') === 'Draft') { ?>
                                                <button type="button" class="btn btn-sm btn-outline-warning spt-edit-draft" data-id-spt="<?= (int) $row['id_spt']; ?>" title="Edit Draft SPT" aria-label="Edit Draft SPT">
                                                    <i class="icon-pencil7"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-success spt-submit-draft" data-id-spt="<?= (int) $row['id_spt']; ?>" title="Ajukan ke Admin" aria-label="Ajukan ke Admin">
                                                    <i class="icon-paperplane"></i>
                                                </button>
                                            <?php } ?>
                                            <?php if (!$isEditHistory && !empty($row['edit_access_active'])) { ?>
                                            <?php if (($row['edit_access_type'] ?? '') === 'data_pasien') { ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary spt-edit-patient-data" data-id-spt="<?= (int) $row['id_spt']; ?>" title="Revisi data pasien" aria-label="Revisi data pasien">
                                                    <i class="icon-pencil7"></i>
                                                </button>
                                                <?php } ?>
                                            <?php } ?>
                                        </div>
                                    </td>
                                <?php } elseif ($isRole === 4 && !empty($row['view_access_active'])) { ?>
                                    <td class="spt-action-column spt-action-cell">
                                        <div class="d-flex align-items-center spt-action-buttons">
                                            <?php if ($showPatientRevisionNotice || $statusPengajuan === 'Menunggu') { ?>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled aria-disabled="true" title="Detail belum tersedia" aria-label="Detail SPT belum tersedia">
                                                    <i class="icon-eye"></i>
                                                </button>
                                            <?php } else { ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary spt-view-detail" data-id-spt="<?= (int) $row['id_spt']; ?>" title="Lihat Detail SPT" aria-label="Lihat Detail SPT">
                                                    <i class="icon-eye"></i>
                                                </button>
                                            <?php } ?>
                                        </div>
                                    </td>
                                <?php } ?>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal histori revisi biaya -->
<div class="modal fade" id="modalCostRevisionHistory" tabindex="-1" role="dialog" aria-labelledby="modalCostRevisionHistoryLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalCostRevisionHistoryLabel">Histori Revisi Biaya</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="costRevisionHistoryContent">
                <div class="text-center text-muted py-4"><i class="icon-spinner2 spinner mr-1"></i> Memuat histori revisi...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<!-- /content area -->

<?php if ($isRole === 1 || $isRole === 2 || $isRole === 5) { ?>
<!-- Modal download Excel -->
<div class="modal fade" id="modalDownloadExcel" tabindex="-1" role="dialog" aria-labelledby="modalDownloadExcelLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="modalDownloadExcelLabel">Download Excel</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="downloadExcelTanggalDari">Dari</label>
                            <input type="date" id="downloadExcelTanggalDari" name="tanggal_dari" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="downloadExcelTanggalSampai">Sampai</label>
                            <input type="date" id="downloadExcelTanggalSampai" name="tanggal_sampai" class="form-control" required>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
                <button type="button" id="btnDownloadExcel" class="btn btn-success">
                    <i class="icon-file-excel mr-1"></i> Download Excel
                </button>
            </div>
        </div>
    </div>
</div>
<?php } ?>

<!-- Modal tambah SPT -->
<div class="modal fade" id="modalTambahSpt" tabindex="-1" role="dialog" aria-labelledby="modalTambahSptLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTambahSptLabel">Tambah SPT</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formTambahSpt" method="post" action="<?= base_url('spt/simpan'); ?>">
                <input type="hidden" name="id_spt" id="sptEditId" value="">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="icon-info22 mr-1"></i>
                        Isi data SPT terlebih dahulu. Perkiraan biaya akan dilengkapi oleh admin.
                    </div>

                    <h6 class="font-weight-semibold border-bottom pb-2">Data Pasien</h6>
                    <small class="form-text text-muted"><span class="text-danger">*</span> Wajib Di isi.</small><br>
                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label for="sptPasien">Nama Pasien <span class="text-danger">*</span></label>
                            <select id="sptPasien" name="id_pasien" class="form-control select-search" data-placeholder="-- Pilih Nama Pasien --" required>
                                <option value="">-- Pilih Nama Pasien --</option>
                                <?php foreach (($pasien ?? []) as $p) { ?>
                                    <?php
                                    $namaPasien = (string) ($p['nama_pasien'] ?? '');
                                    $tanggalLahirRaw = (string) ($p['tanggal_lahir'] ?? '');
                                    $tanggalLahirDisplay = '';
                                    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalLahirRaw) && strtotime($tanggalLahirRaw) !== false) {
                                        $tanggalLahirDisplay = date('d-m-Y', strtotime($tanggalLahirRaw));
                                    }
                                    $labelPasien = $namaPasien;
                                    if ($tanggalLahirDisplay !== '') {
                                        $labelPasien .= ' (' . $tanggalLahirDisplay . ')';
                                    }
                                    ?>
                                    <option value="<?= (int) ($p['id_pasien'] ?? 0); ?>" data-tanggal-lahir="<?= htmlspecialchars($tanggalLahirRaw, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?= htmlspecialchars($labelPasien, ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="sptNoRekamMedis">No. Rekam Medis <span class="text-danger">*</span></label>
                            <input type="text" id="sptNoRekamMedis" name="no_rekam_medis" class="form-control" inputmode="numeric" pattern="[0-9]{1,8}" maxlength="8" autocomplete="off" required>
                            <small class="form-text text-muted">Silahkan copy dari HIS.</small>
                        </div>
                    </div>

                    <h6 class="font-weight-semibold border-bottom pb-2 mt-3">Data Karyawan</h6>
                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label for="sptNamaKaryawan">Nama Karyawan</label>
                            <input type="text" id="sptNamaKaryawan" name="nama_karyawan" class="form-control" maxlength="150">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="sptNoPegawai">No. Pegawai</label>
                            <input type="text" id="sptNoPegawai" name="no_pegawai" class="form-control" maxlength="100">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="sptStatusKaryawan">Status</label>
                            <select id="sptStatusKaryawan" name="status_karyawan" class="form-control">
                                <option value="">-- Pilih --</option>
                                <option value="Karyawan">Karyawan</option>
                                <option value="Istri">Istri</option>
                                <option value="Suami">Suami</option>
                                <option value="Anak">Anak</option>
                            </select>
                        </div>
                    </div>

                    <h6 class="font-weight-semibold border-bottom pb-2 mt-3">Informasi Medis</h6>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="sptJaminan">Jaminan <span class="text-danger">*</span></label>
                            <input type="text" id="sptJaminan" name="jaminan" class="form-control" maxlength="100" required>
                            <small class="form-text text-muted">Silahkan copy dari HIS.</small>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="sptDpjp">DPJP <span class="text-danger">*</span></label>
                            <input type="text" id="sptDpjp" name="dpjp" class="form-control" maxlength="150" required>
                            <small class="form-text text-muted">Silahkan copy dari HIS.</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="sptDiagnosa">Diagnosa <span class="text-danger">*</span></label>
                        <textarea id="sptDiagnosa" name="diagnosa" class="form-control" rows="2" maxlength="1000" required></textarea>
                        <small class="form-text text-muted">Silahkan copy dari HIS.</small>
                    </div>
                    <div class="form-group">
                        <label for="sptNamaPembuat">Nama Pembuat SPT <span class="text-danger">*</span></label>
                        <input type="text" id="sptNamaPembuat" name="nama_pembuat" class="form-control" maxlength="100" required>
                    </div>

                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mt-3 mb-2">
                        <h6 class="font-weight-semibold mb-0">Pemeriksaan / Tindakan</h6>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnTambahSptDetail">
                            <i class="icon-plus2 mr-1"></i>Tambah Baris
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered spt-detail-table mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="spt-detail-number">No.</th>
                                    <th>Pemeriksaan / Tindakan <span class="text-danger">*</span></th>
                                    <th>Indikasi <span class="text-danger">*</span></th>
                                    <th class="spt-detail-action">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="sptDetailRows"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-outline-secondary spt-draft-action" data-spt-action="draft"><i class="icon-file-plus2 mr-1"></i> Simpan Draft</button>
                    <button type="button" class="btn btn-primary spt-draft-action" data-spt-action="submit"><i class="icon-paperplane mr-1"></i> Ajukan ke Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal detail SPT -->
<div class="modal fade" id="modalDetailSpt" tabindex="-1" role="dialog" aria-labelledby="modalDetailSptLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalDetailSptLabel">Detail SPT</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="detailSptContent">
                <div class="text-center text-muted py-4">
                    <i class="icon-spinner2 spinner mr-1"></i> Memuat detail SPT...
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
                <?php if ($isRole === 1 || $isRole === 3) { ?>
                    <button type="button" id="btnEditDetailSpt" class="btn btn-warning d-none" data-id-spt="">
                        <i class="icon-pencil7 mr-1"></i> Edit
                    </button>
                <?php } ?>
                <?php if ($isRole === 1 || $isRole === 3) { ?>
                    <button type="button" id="btnSubmitDetailSpt" class="btn btn-primary d-none" data-id-spt="">
                        <i class="icon-paperplane mr-1"></i> Ajukan ke Admin
                    </button>
                <?php } ?>
                <?php if ($isRole === 1 || $isRole === 2 || $isRole === 5) { ?>
                    <button type="button" id="btnSaveSptCost" class="btn btn-primary d-none" data-id-spt="">
                        <i class="icon-floppy-disk mr-1"></i> Simpan
                    </button>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal preview PDF -->
<div class="modal fade" id="modalPreviewPdf" tabindex="-1" role="dialog" aria-labelledby="modalPreviewPdfLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title text-truncate" id="modalPreviewPdfLabel">Preview Dokumen PDF</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0" style="position: relative; min-height: 75vh;">
                <div id="sptPdfLoading" class="text-center text-muted py-4" style="position: absolute; top: 50%; left: 0; right: 0; transform: translateY(-50%); z-index: 1;">
                    <i class="icon-spinner2 spinner mr-1"></i> Memuat PDF...
                </div>
                <iframe id="sptPdfViewer" src="" title="Preview dokumen PDF" style="display: block; width: 100%; height: 75vh; border: 0; visibility: hidden;"></iframe>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPatientRevision" tabindex="-1" role="dialog" aria-labelledby="modalPatientRevisionLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalPatientRevisionLabel">Revisi Data Pasien</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <form id="formPatientRevision">
                <input type="hidden" name="id_spt" id="patientRevisionSptId">
                <div class="modal-body">
                    <div class="alert alert-info">Nama pasien tidak dapat diubah. Perubahan akan disimpan sebagai versi baru dan data lama tetap menjadi histori.</div>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Nama Pasien</label><input type="text" id="patientRevisionName" class="form-control" readonly></div>
                        <div class="form-group col-md-6"><label>Tanggal Lahir</label><input type="date" id="patientRevisionBirth" class="form-control" readonly aria-readonly="true"></div>
                        <div class="form-group col-md-6"><label>No. Rekam Medis</label><input type="text" name="no_rekam_medis" id="patientRevisionMedicalNo" class="form-control"></div>
                        <div class="form-group col-md-6"><label>Nama Karyawan</label><input type="text" name="nama_karyawan" id="patientRevisionEmployeeName" class="form-control"></div>
                        <div class="form-group col-md-6"><label>No. Pegawai</label><input type="text" name="no_pegawai" id="patientRevisionEmployeeNo" class="form-control"></div>
                        <div class="form-group col-md-6">
                            <label for="patientRevisionEmployeeStatus">Status Karyawan</label>
                            <select name="status_karyawan" id="patientRevisionEmployeeStatus" class="form-control">
                                <option value="">-- Pilih --</option>
                                <option value="Karyawan">Karyawan</option>
                                <option value="Istri">Istri</option>
                                <option value="Suami">Suami</option>
                                <option value="Anak">Anak</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6"><label>Jaminan</label><input type="text" name="jaminan" id="patientRevisionJaminan" class="form-control" required></div>
                        <div class="form-group col-md-6"><label>DPJP</label><input type="text" name="dpjp" id="patientRevisionDpjp" class="form-control" required></div>
                    </div>
                    <div class="form-group"><label>Diagnosa</label><textarea name="diagnosa" id="patientRevisionDiagnosa" class="form-control" rows="2" required></textarea></div>
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mt-3 mb-2">
                        <h6 class="font-weight-semibold mb-0">Pemeriksaan / Tindakan</h6>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="patientRevisionAddDetail"><i class="icon-plus2 mr-1"></i>Tambah Baris</button>
                    </div>
                    <div class="table-responsive"><table class="table table-bordered table-sm"><thead class="bg-light"><tr><th>No.</th><th>Pemeriksaan / Tindakan</th><th>Indikasi</th><th>Aksi</th></tr></thead><tbody id="patientRevisionDetailRows"></tbody></table></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="icon-floppy-disk mr-1"></i>Simpan Revisi</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPatientRevisionHistory" tabindex="-1" role="dialog" aria-labelledby="modalPatientRevisionHistoryLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white"><h5 class="modal-title" id="modalPatientRevisionHistoryLabel">Perbandingan Revisi Data Pasien</h5><button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body" id="patientRevisionHistoryContent"><div class="text-center text-muted py-4"><i class="icon-spinner2 spinner mr-1"></i> Memuat perbandingan...</div></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>

<?php if ($isRole === 2) { ?>
<div class="modal fade" id="modalPerpindahanPasien" tabindex="-1" role="dialog" aria-labelledby="modalPerpindahanPasienLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalPerpindahanPasienLabel">Perpindahan Pasien</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="perpindahanPasienSptId" value="">
                <input type="hidden" id="perpindahanPasienCreatedBy" value="">
                <div class="alert alert-info">
                    <i class="icon-info22 mr-1"></i>
                    Atur akses user untuk pasien: <strong id="perpindahanPasienName">-</strong>
                </div>
                <div class="form-row align-items-end mb-3">
                    <div class="col-md-5">
                        <label for="perpindahanPasienRoleFilter">Role Akun</label>
                        <select class="form-control" id="perpindahanPasienRoleFilter">
                            <option value="">Semua Role</option>
                            <option value="1">Superadmin</option>
                            <option value="3">Perawat</option>
                            <option value="4">Farmasi</option>
                            <option value="5">Manajemen</option>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label for="perpindahanPasienSearch">Cari Username</label>
                        <input type="search" class="form-control" id="perpindahanPasienSearch" placeholder="Cari username..." autocomplete="off">
                    </div>
                </div>
                <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover mb-0" id="tablePerpindahanPasien">
                        <thead class="bg-light">
                            <tr>
                                <th class="text-center" style="width: 70px;">No</th>
                                <th>Username</th>
                                <th class="text-center" style="width: 150px;">Akses Views SPT</th>
                            </tr>
                        </thead>
                        <tbody id="perpindahanPasienUsersBody">
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">
                                     <i class="icon-spinner2 spinner mr-1"></i> Memuat user...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3" id="perpindahanPasienPagination" style="display: none !important;">
                    <small class="text-muted" id="perpindahanPasienPaginationInfo"></small>
                    <nav aria-label="Pagination user perpindahan pasien">
                        <ul class="pagination pagination-sm mb-0" id="perpindahanPasienPaginationLinks"></ul>
                    </nav>
                </div>
                <small class="form-text text-muted mt-2">Gunakan filter role atau pencarian untuk menemukan user yang akan diberi akses.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-primary" id="btnSavePerpindahanPasien" title="Simpan akses user">
                    <i class="icon-floppy-disk mr-1"></i> Simpan Akses
                </button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="modalBatalkanSpt" tabindex="-1" role="dialog" aria-labelledby="modalBatalkanSptLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="modalBatalkanSptLabel">Batalkan SPT</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <form id="formBatalkanSpt">
                <input type="hidden" id="batalkanSptId" name="id_spt" value="">
                <div class="modal-body">
                    <div class="form-group mb-0">
                        <label for="namaPjPembatalan">Nama PJ Pembatalan</label>
                        <input type="text" class="form-control mb-3" id="namaPjPembatalan" name="nama_pj_pembatalan" required>
                        <label for="alasanPembatalan">Alasan Pembatalan</label>
                        <input type="text" class="form-control" id="alasanPembatalan" name="alasan_pembatalan" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger" id="btnSimpanPembatalan">Simpan Pembatalan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php } ?>

<div class="modal fade" id="modalInfoSptDibatalkan" tabindex="-1" role="dialog" aria-labelledby="modalInfoSptDibatalkanLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="modalInfoSptDibatalkanLabel">Informasi SPT Dibatalkan</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-3">SPT DiBatalkan dikarenakan: <span id="infoSptDibatalkanAlasan"></span>.</p>
                <p class="mb-0">Oleh: <span id="infoSptDibatalkanPj"></span> - <span id="infoSptDibatalkanAt"></span></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php
$catatanJs = [];
foreach (($spt ?? []) as $sptRow) {
    foreach (($sptRow['catatan'] ?? []) as $note) {
        $catatanJs[(string) $sptRow['id_spt']][] = [
            'id'     => (int) $note['id_catatan'],
            'userId' => (int) $note['created_by'],
            'user'   => $note['username'] ?? 'User',
            'name'   => $note['nama_catatan'] ?? '',
            'text'   => $note['catatan'],
            'createdAt' => $note['created_at'] ?? null,
            'date'   => !empty($note['updated_at'])
                ? date('d-m-Y H:i', strtotime($note['updated_at']))
                : (!empty($note['created_at']) ? date('d-m-Y H:i', strtotime($note['created_at'])) : '-'),
            'edited' => !empty($note['updated_at'])
                && (string) $note['updated_at'] !== (string) ($note['created_at'] ?? ''),
            'deleted' => ($note['NA'] ?? 'N') === 'Y'
        ];
    }
}
?>

<script>
    $(document).ready(function() {
        var table = $('#table-spt').DataTable({
            responsive: true,
            autoWidth: false,
            pageLength: 10,
            order: <?= $showEditHistory ? "[[0, 'asc']]" : "[[8, 'desc']]"; ?>,
            initComplete: function() {
                var api = this.api();
                var filterContainer = $('#table-spt_filter');

                filterContainer.addClass('d-flex align-items-center flex-wrap');
                <?php if (!$showEditHistory) { ?>
                filterContainer.prepend(
                    '<select id="sptFilterFollowUp" class="form-control form-control-sm spt-table-filter" aria-label="Filter Status Follow Up">' +
                        '<option value="all">Semua Follow Up</option>' +
                        '<option value="done">Sudah Di Follow Up</option>' +
                        '<option value="pending">Belum Follow Up</option>' +
                    '</select>' +
                    '<select id="sptFilterAcc" class="form-control form-control-sm spt-table-filter" aria-label="Filter Status ACC">' +
                        '<option value="all">Semua ACC</option>' +
                        '<option value="done">Sudah Di ACC</option>' +
                        '<option value="pending">Belum ACC</option>' +
                        '<option value="not-acc">Tidak di ACC</option>' +
                    '</select>' +
                    '<select id="sptFilterStatusPengajuan" class="form-control form-control-sm spt-table-filter" aria-label="Filter Status Pengajuan">' +
                        '<option value="all">Semua Pengajuan</option>' +
                         '<option value="draft">Draft</option>' +
                         '<option value="pending">Menunggu</option>' +
                         '<option value="done">Selesai</option>' +
                         '<option value="cancelled">Dibatalkan</option>' +
                    '</select>'
                );

                $('#sptFilterFollowUp').on('change', function() {
                    var value = $(this).val();
                    var search = value === 'done'
                        ? '^Sudah Follow Up'
                        : (value === 'pending' ? '^Belum Follow Up' : '');

                    api.column(6).search(search, search !== '', false).draw();
                });

                $('#sptFilterAcc').on('change', function() {
                    var value = $(this).val();
                    var search = value === 'done'
                        ? '^Sudah ACC'
                        : (value === 'pending'
                            ? '^Belum ACC'
                            : (value === 'not-acc' ? '^Tidak di ACC' : ''));

                    api.column(7).search(search, search !== '', false).draw();
                });

                $('#sptFilterStatusPengajuan').on('change', function() {
                    var value = $(this).val();
                    var search = value === 'draft'
                        ? '^Draft$'
                        : (value === 'pending'
                            ? '^Menunggu$'
                            : (value === 'done'
                                ? '^Selesai$'
                                : (value === 'cancelled' ? '^Dibatalkan$' : '')));

                    api.column(5).search(search, search !== '', false).draw();
                });
                <?php } ?>

                var searchControl = filterContainer.find('label');
                if (searchControl.length) {
                    var lengthContainer = $('#table-spt_length');
                    lengthContainer.addClass('d-flex align-items-center flex-wrap');
                    searchControl.addClass('spt-length-search');
                    searchControl.find('input').addClass('form-control form-control-sm');
                    lengthContainer.append(searchControl);
                }
                filterContainer.toggleClass('d-none', filterContainer.children().length === 0);
            },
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

        function resizePatientRevisionNotices() {
            $('#table-spt tbody tr').each(function() {
                var row = $(this);
                var notice = row.find('.spt-patient-revision-text, .spt-cost-notice-text');
                var firstCell = row.children('td').eq(4);
                var lastCell = row.children('td').eq(7);

                if (!notice.length || !firstCell.length || !lastCell.length) {
                    return;
                }

                var firstRect = firstCell[0].getBoundingClientRect();
                var lastRect = lastCell[0].getBoundingClientRect();
                var mergedWidth = Math.max(0, lastRect.right - firstRect.left);
                if (mergedWidth < firstRect.width) {
                    mergedWidth = firstRect.width;
                }

                notice.css('width', mergedWidth + 'px');
            });
        }

        table.on('draw.dt responsive-resize.dt column-sizing.dt', resizePatientRevisionNotices);
        $(window).on('resize.sptPatientRevision', resizePatientRevisionNotices);
        resizePatientRevisionNotices();

        $('#sptShowEditHistory').on('change', function() {
            var url = new URL(window.location.href);
            if (this.checked) {
                url.searchParams.set('show_edit_history', '1');
            } else {
                url.searchParams.delete('show_edit_history');
            }
            window.location.href = url.toString();
        });

        $('#table-spt').on('click', '.spt-view-cost-revisions', function() {
            var idSpt = $(this).data('id-spt');
            var content = $('#costRevisionHistoryContent');
            content.html('<div class="text-center text-muted py-4"><i class="icon-spinner2 spinner mr-1"></i> Memuat histori revisi...</div>');
            $('#modalCostRevisionHistory').modal('show');

            $.ajax({
                url: '<?= base_url('spt/cost_revision_history'); ?>',
                type: 'GET',
                dataType: 'json',
                cache: false,
                data: { id_spt: idSpt }
            }).done(function(response) {
                var rows = response.data || [];
                if (!response.success || !rows.length) {
                    content.html('<div class="alert alert-info mb-0">Belum ada histori revisi biaya.</div>');
                    return;
                }

                var tableRows = '';
                rows.forEach(function(row, index) {
                    var date = row.created_at ? formatSptDate(row.created_at) : '-';
                    var biayaSebelum = formatSptCurrency(row.biaya_sebelum_revisi || 0);
                    var biayaSesudah = formatSptCurrency(row.biaya_sesudah_revisi || 0);
                    var activeBadge = index === 0 ? ' <span class="badge badge-info ml-1">Data Aktif</span>' : '';
                    tableRows += '<tr><td class="text-center">' + (index + 1) + '</td><td>' + escapeHtml(row.nama_revisi_biaya || '-') + '</td><td class="text-nowrap">' + escapeHtml(date) + '</td><td class="text-right text-nowrap">' + escapeHtml(biayaSebelum) + '</td><td class="text-right text-nowrap">' + escapeHtml(biayaSesudah) + activeBadge + '</td></tr>';
                });
                content.html('<div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead class="bg-light"><tr><th>No.</th><th>Nama Perevisi Biaya</th><th>Date</th><th>Biaya Sebelum Revisi</th><th>Biaya Sesudah Revisi</th></tr></thead><tbody>' + tableRows + '</tbody></table></div>');
            }).fail(function(xhr) {
                var response = xhr.responseJSON || {};
                content.html('<div class="alert alert-danger mb-0">' + escapeHtml(response.message || 'Histori revisi biaya tidak dapat dimuat.') + '</div>');
            });
        });

        $('#table-spt').on('click', '.spt-view-patient-revision', function() {
            var content = $('#patientRevisionHistoryContent');
            content.html('<div class="text-center text-muted py-4"><i class="icon-spinner2 spinner mr-1"></i> Memuat perbandingan...</div>');
            $('#modalPatientRevisionHistory').modal('show');
            $.ajax({ url: '<?= base_url('spt/patient_revision_detail'); ?>', type: 'GET', dataType: 'json', data: { id_spt: $(this).data('id-spt') } }).done(function(response) {
                if (!response.success || !response.data) {
                    content.html('<div class="alert alert-info mb-0">Perbandingan revisi tidak tersedia.</div>');
                    return;
                }
                var rowsHtml = '';
                (response.data.changes || []).forEach(function(change) {
                    rowsHtml += '<tr><th>' + escapeHtml(change.label || '-') + '</th><td>' + escapeHtml(change.before || '-') + '</td><td>' + escapeHtml(change.after || '-') + '</td></tr>';
                });
                var editor = response.data.edited_by_username || 'Perawat';
                if (!rowsHtml) {
                    content.html('<div class="alert alert-info mb-0">Tidak ada perubahan data yang ditemukan.</div>');
                    return;
                }
                content.html('<div class="small text-muted mb-2">Direvisi oleh: ' + escapeHtml(editor) + (response.data.edited_at ? ' - ' + escapeHtml(formatSptDate(response.data.edited_at)) : '') + '</div><div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead class="bg-light"><tr><th>Field</th><th>Sebelum Revisi</th><th>Sesudah Revisi</th></tr></thead><tbody>' + rowsHtml + '</tbody></table></div>');
            }).fail(function(xhr) {
                var response = xhr.responseJSON || {};
                content.html('<div class="alert alert-danger mb-0">' + escapeHtml(response.message || 'Perbandingan revisi tidak dapat dimuat.') + '</div>');
            });
        });

        $('#sptPasien').select2({
            placeholder: '-- Pilih Nama Pasien --',
            allowClear: true,
            width: '100%',
            dropdownParent: $('#modalTambahSpt')
        });

        var sptComments = <?= json_encode($catatanJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

        var currentUser = <?= json_encode($_SESSION['username'] ?? 'Admin'); ?>;
        var currentUserId = <?= (int) ($_SESSION['id_user'] ?? 0); ?>;
        var sptEditMode = false;
        var activeNoteRow = null;
        var activeNotePatient = null;
        var activeNoteSptId = null;

        function triggerSptCleanup() {
            $.ajax({
                url: '<?= base_url('spt/cleanup_old_spt'); ?>',
                type: 'POST',
                dataType: 'json',
                cache: false
            }).done(function(response) {
                if (!response || !response.success) {
                    return;
                }

                if (response.has_more) {
                    window.setTimeout(triggerSptCleanup, 250);
                    return;
                }

                if (Number(response.deleted_count || 0) > 0) {
                    window.location.reload();
                }
            });
        }

        window.setTimeout(triggerSptCleanup, 100);

        <?php if ($isRole === 1 || $isRole === 2) { ?>
        var pendingSptAlertInterval = 15 * 60 * 1000;
        var pendingSptLastAlertAt = 0;

        function pollPendingSptAlert() {
            $.ajax({
                url: '<?= base_url('spt/pending_status'); ?>',
                type: 'GET',
                dataType: 'json',
                cache: false
            }).done(function(response) {
                var totalSpt = Number(response.total_spt || 0);
                if (!response.success || totalSpt < 1) {
                    pendingSptLastAlertAt = 0;
                    return;
                }

                var now = Date.now();
                if (Swal.isVisible() || (pendingSptLastAlertAt > 0 && now - pendingSptLastAlertAt < pendingSptAlertInterval)) {
                    return;
                }

                pendingSptLastAlertAt = now;

                Swal.fire({
                    icon: 'warning',
                    title: 'Perhatian',
                    text: 'Ada ' + totalSpt + ' SPT yang sudah lebih dari 1 jam dan belum di follow up serta di acc. Tolong proses segera.',
                    confirmButtonText: 'Tutup',
                    timer: 8000,
                    timerProgressBar: true,
                    customClass: {
                        icon: 'spt-pending-icon'
                    }
                });
            });
        }

        pollPendingSptAlert();
        window.setInterval(pollPendingSptAlert, 60000);
        <?php } ?>

        <?php if (in_array($isRole, [1, 2, 5], true)) { ?>
        function updatePendingCostBadge(totalSpt) {
            var badge = document.getElementById('sptPendingCostBadge');
            if (!badge) {
                return;
            }

            totalSpt = Number(totalSpt || 0);
            if (!isFinite(totalSpt) || totalSpt < 1) {
                badge.hidden = true;
                badge.textContent = '';
                return;
            }

            badge.textContent = 'Ada ' + Math.floor(totalSpt) + ' SPT yang belum ada Biaya lebih dari 2jam. Proses Segera.';
            badge.hidden = false;
        }

        function pollPendingCostBadge() {
            $.ajax({
                url: '<?= base_url('spt/pending_cost_status'); ?>',
                type: 'GET',
                dataType: 'json',
                cache: false
            }).done(function(response) {
                updatePendingCostBadge(response.success ? response.total_spt : 0);
            }).fail(function() {
                updatePendingCostBadge(0);
            });
        }

        pollPendingCostBadge();
        window.setInterval(pollPendingCostBadge, 60000);
        <?php } ?>

        $('#table-spt').on('click', '.spt-confirm-action', function() {
            if ($(this).prop('disabled')) {
                return;
            }

            var action = $(this).data('action');
            var idSpt = $(this).data('id-spt');
            var actionLabel = action === 'follow-up'
                ? 'Follow Up'
                : (action === 'not-acc' ? 'Tidak ACC' : 'ACC');

            Swal.fire({
                icon: 'info',
                title: 'Nama Petugas ' + actionLabel,
                input: 'text',
                inputLabel: 'Nama',
                inputPlaceholder: 'Masukkan nama',
                inputAttributes: {
                    maxlength: 255,
                    autocapitalize: 'off',
                    autocorrect: 'off'
                },
                inputValidator: function(value) {
                    return !String(value || '').trim() ? 'Nama wajib diisi.' : undefined;
                },
                showCancelButton: true,
                confirmButtonText: 'Simpan',
                cancelButtonText: 'Tutup',
                reverseButtons: true,
                customClass: {
                    icon: 'spt-swal-icon'
                }
            }).then(function(result) {
                if (result.isConfirmed) {
                    var nama = String(result.value || '').trim();
                    $.ajax({
                        url: '<?= base_url('spt/update_status'); ?>',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            id_spt: idSpt,
                            action: action,
                            nama: nama
                        }
                    }).done(function(response) {
                        if (!response.success) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: response.message || 'Status SPT gagal diperbarui.',
                                confirmButtonText: 'Tutup',
                                customClass: {
                                    icon: 'spt-swal-icon'
                                }
                            });
                            return;
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            showConfirmButton: false,
                            timer: 2000,
                            timerProgressBar: true,
                            customClass: {
                                icon: 'spt-swal-icon'
                            }
                        }).then(function() {
                            window.location.reload();
                        });
                    }).fail(function(xhr) {
                        var response = xhr.responseJSON || {};
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: response.message || 'Status SPT gagal diperbarui.',
                            confirmButtonText: 'Tutup',
                            customClass: {
                                icon: 'spt-swal-icon'
                            }
                        });
                    });
                }
            });
        });

        $('#table-spt').on('click', '.spt-grant-patient-access', function() {
            var button = $(this);
            Swal.fire({
                icon: 'warning',
                title: 'Berikan Akses Revisi Data?',
                text: 'Perawat dapat memperbarui data SPT tanpa mengubah nama pasien.',
                showCancelButton: true,
                confirmButtonText: 'Ya, berikan akses',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { icon: 'spt-swal-icon' }
            }).then(function(result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: '<?= base_url('spt/grant_patient_revision_access'); ?>',
                    type: 'POST',
                    dataType: 'json',
                    data: { id_spt: button.data('id-spt') }
                }).done(function(response) {
                    Swal.fire({ icon: response.success ? 'success' : 'error', title: response.success ? 'Berhasil' : 'Gagal', text: response.message, confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } }).then(function() { if (response.success) window.location.reload(); });
                }).fail(function(xhr) {
                    var response = xhr.responseJSON || {};
                    Swal.fire({ icon: 'error', title: 'Gagal', text: response.message || 'Akses revisi gagal diberikan.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
                });
            });
        });

        function addPatientRevisionDetailRow(detail) {
            detail = detail || {};
            var row = $('<tr></tr>');
            row.append('<td class="text-center patient-revision-number"></td>');
            row.append($('<td></td>').append($('<input>', { type: 'text', name: 'pemeriksaan_tindakan[]', class: 'form-control form-control-sm', required: true, value: detail.pemeriksaan_tindakan || '' })));
            row.append($('<td></td>').append($('<input>', { type: 'text', name: 'indikasi[]', class: 'form-control form-control-sm', required: true, value: detail.indikasi || '' })));
            row.append('<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger patient-revision-remove-detail"><i class="icon-trash"></i></button></td>');
            $('#patientRevisionDetailRows').append(row);
            $('#patientRevisionDetailRows tr').each(function(index) { $(this).find('.patient-revision-number').text(index + 1); });
        }

        $('#patientRevisionAddDetail').on('click', function() { addPatientRevisionDetailRow(); });
        $('#patientRevisionDetailRows').on('click', '.patient-revision-remove-detail', function() {
            if ($('#patientRevisionDetailRows tr').length > 1) $(this).closest('tr').remove();
            $('#patientRevisionDetailRows tr').each(function(index) { $(this).find('.patient-revision-number').text(index + 1); });
        });

        $('#table-spt').on('click', '.spt-edit-patient-data', function() {
            var idSpt = $(this).data('id-spt');
            $.ajax({ url: '<?= base_url('spt/detail'); ?>', type: 'GET', dataType: 'json', data: { id_spt: idSpt } }).done(function(response) {
                if (!response.success || !response.data) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: 'Data revisi tidak dapat dimuat.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
                    return;
                }
                var data = response.data;
                $('#patientRevisionSptId').val(idSpt);
                $('#patientRevisionName').val(data.nama_pasien || '');
                $('#patientRevisionBirth').val(data.tanggal_lahir || '');
                $('#patientRevisionMedicalNo').val(data.no_rekam_medis || '');
                $('#patientRevisionEmployeeName').val(data.nama_karyawan || '');
                $('#patientRevisionEmployeeNo').val(data.no_pegawai || '');
                $('#patientRevisionEmployeeStatus').val(data.status_karyawan || '');
                $('#patientRevisionJaminan').val(data.jaminan || '');
                $('#patientRevisionDpjp').val(data.dpjp || '');
                $('#patientRevisionDiagnosa').val(data.diagnosa || '');
                $('#patientRevisionDetailRows').empty();
                (data.detail || []).forEach(function(detail) { addPatientRevisionDetailRow(detail); });
                if (!$('#patientRevisionDetailRows tr').length) addPatientRevisionDetailRow();
                $('#modalPatientRevision').modal('show');
            }).fail(function(xhr) {
                var response = xhr.responseJSON || {};
                Swal.fire({ icon: 'error', title: 'Gagal', text: response.message || 'Data revisi tidak dapat dimuat.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
            });
        });

        $('#formPatientRevision').on('submit', function(e) {
            e.preventDefault();
            var form = this;
            var submitButton = $(form).find('button[type="submit"]');
            var originalButtonHtml = submitButton.html();
            submitButton.prop('disabled', true).html('<i class="icon-spinner2 spinner mr-1"></i> Menyiapkan PDF....');
            $.ajax({ url: '<?= base_url('spt/save_patient_revision'); ?>', type: 'POST', data: $(form).serialize(), dataType: 'json' }).done(function(response) {
                if (!response.success) {
                    submitButton.prop('disabled', false).html(originalButtonHtml);
                    Swal.fire({ icon: 'error', title: 'Gagal', text: response.message || 'Revisi gagal disimpan.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
                    return;
                }
                $('#modalPatientRevision').modal('hide');
                Swal.fire({ icon: 'success', title: 'Berhasil', text: response.message, showConfirmButton: false, timer: 1500, customClass: { icon: 'spt-swal-icon' } }).then(function() { window.location.reload(); });
            }).fail(function(xhr) {
                var response = xhr.responseJSON || {};
                submitButton.prop('disabled', false).html(originalButtonHtml);
                Swal.fire({ icon: 'error', title: 'Gagal', text: response.message || 'Revisi gagal disimpan.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
            });
        });

        function openSptPdfPreview(link) {
            var viewer = $('#sptPdfViewer');
            var loading = $('#sptPdfLoading');
            var documentUrl = link.data('document-url');

            $('#modalPreviewPdfLabel').text(link.data('document-name'));
            loading.removeClass('d-none');
            viewer.css('visibility', 'hidden').off('load.sptPdf').one('load.sptPdf', function() {
                loading.addClass('d-none');
                viewer.css('visibility', 'visible');
            });
            viewer.attr('src', documentUrl);
            $('#modalPreviewPdf').modal('show');
        }

        $('#table-spt').on('click', '.spt-document-preview', function(e) {
            e.preventDefault();
            openSptPdfPreview($(this));
        });

        $('#detailSptContent').on('click', '.spt-generated-pdf-preview', function(e) {
            e.preventDefault();
            openSptPdfPreview($(this));
        });

        $('#modalPreviewPdf').on('hidden.bs.modal', function() {
            $('#sptPdfViewer').attr('src', '');
            $('#sptPdfViewer').css('visibility', 'hidden');
            $('#sptPdfLoading').removeClass('d-none');
            $('#modalPreviewPdfLabel').text('Preview Dokumen PDF');
        });

        $('#sptPasien').on('change', function() {
            var tanggalLahir = $(this).find('option:selected').data('tanggal-lahir') || '';
            $('#sptPasien').attr('data-tanggal-lahir', tanggalLahir);
        });

        $('#sptNoRekamMedis').on('input', function() {
            this.value = this.value.replace(/\D/g, '').slice(0, 8);
        });

        function renumberSptDetailRows() {
            $('#sptDetailRows tr').each(function(index) {
                $(this).find('.spt-detail-number').text(index + 1);
                $(this).find('.spt-detail-remove').prop('disabled', $('#sptDetailRows tr').length === 1);
            });
        }

        function addSptDetailRow(pemeriksaan, indikasi) {
            var row = $('<tr></tr>');
            row.append('<td class="spt-detail-number text-center"></td>');
            row.append($('<td></td>').append($('<textarea>', { name: 'pemeriksaan[]', class: 'form-control spt-detail-input', maxlength: 255, required: true, rows: 1 }).val(pemeriksaan || '')));
            row.append($('<td></td>').append($('<textarea>', { name: 'indikasi[]', class: 'form-control spt-detail-input', maxlength: 500, required: true, rows: 1 }).val(indikasi || '')));
            row.append('<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger spt-detail-remove" title="Hapus baris"><i class="icon-trash"></i></button></td>');
            $('#sptDetailRows').append(row);
            row.find('.spt-detail-input').each(function() {
                autoGrowSptDetailInput(this);
            });
            renumberSptDetailRows();
        }

        function autoGrowSptDetailInput(input) {
            input.style.height = 'auto';
            input.style.height = input.scrollHeight + 'px';
        }

        $('#sptDetailRows').on('input', '.spt-detail-input', function() {
            autoGrowSptDetailInput(this);
        });

        $('#btnTambahSptDetail').on('click', function() {
            addSptDetailRow();
        });

        $('#sptDetailRows').on('click', '.spt-detail-remove', function() {
            if ($('#sptDetailRows tr').length > 1) {
                $(this).closest('tr').remove();
                renumberSptDetailRows();
            }
        });

        function validateSptForm() {
            var form = $('#formTambahSpt')[0];
            if (!form || !form.checkValidity()) {
                if (form) {
                    form.classList.add('was-validated');
                    form.reportValidity();
                }
                return false;
            }

            return $('#sptDetailRows .spt-detail-input').length > 0;
        }

        $('.spt-draft-action').on('click', function() {
            if (!validateSptForm()) {
                return;
            }

            var button = $(this);
            var form = $('#formTambahSpt')[0];
            var action = button.data('spt-action') === 'draft' ? 'draft' : 'submit';
            var originalHtml = button.html();
            var formData = new FormData(form);
            formData.append('spt_action', action);

            var saveSpt = function() {
                $('.spt-draft-action').prop('disabled', true);
                button.html('<i class="icon-spinner2 spinner mr-1"></i> Menyimpan...');

                $.ajax({
                    url: sptEditMode ? '<?= base_url('spt/update_draft'); ?>' : $('#formTambahSpt').attr('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json'
                }).done(function(response) {
                    if (!response || !response.success) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: response && response.message ? response.message : 'Data SPT gagal disimpan.',
                            confirmButtonText: 'Tutup',
                            customClass: { icon: 'spt-swal-icon' }
                        });
                        return;
                    }

                    $('#modalTambahSpt').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        confirmButtonText: 'Tutup',
                        customClass: { icon: 'spt-swal-icon' }
                    }).then(function() {
                        window.location.reload();
                    });
                }).fail(function(xhr) {
                    var message = 'Data SPT gagal disimpan.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: message,
                        confirmButtonText: 'Tutup',
                        customClass: { icon: 'spt-swal-icon' }
                    });
                }).always(function() {
                    $('.spt-draft-action').prop('disabled', false);
                    button.html(originalHtml);
                });
            };

            if (action === 'submit') {
                Swal.fire({
                    icon: 'question',
                    title: 'Konfirmasi Pengajuan',
                    text: 'Apakah data SPT sudah sesuai? Jika sudah diajukan ke admin, data pasien tidak dapat diubah kembali.',
                    showCancelButton: true,
                    confirmButtonText: 'Ya',
                    cancelButtonText: 'Tutup',
                    reverseButtons: true,
                    customClass: { icon: 'spt-swal-icon' }
                }).then(function(result) {
                    if (result.isConfirmed) {
                        saveSpt();
                    }
                });
                return;
            }

            saveSpt();
        });

        $('#btnDownloadExcel').on('click', function() {
            var tanggalDari = $('#downloadExcelTanggalDari').val();
            var tanggalSampai = $('#downloadExcelTanggalSampai').val();

            if (!tanggalDari || !tanggalSampai) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Range tanggal belum lengkap',
                    text: 'Tanggal dari dan tanggal sampai wajib diisi.',
                    confirmButtonText: 'Tutup',
                    customClass: { icon: 'spt-swal-icon' }
                });
                return false;
            }

            if (tanggalDari && tanggalSampai && tanggalSampai < tanggalDari) {
                Swal.fire({
                    icon: 'error',
                    title: 'Range tanggal salah',
                    text: 'Tanggal sampai tidak boleh lebih kecil dari tanggal dari.',
                    confirmButtonText: 'Tutup',
                    customClass: { icon: 'spt-swal-icon' }
                });
                return false;
            }

            window.location.href = '<?= base_url('spt/export_excel'); ?>?tanggal_dari=' + encodeURIComponent(tanggalDari) + '&tanggal_sampai=' + encodeURIComponent(tanggalSampai);
        });

        $('#modalTambahSpt').on('hidden.bs.modal', function() {
            var form = $('#formTambahSpt')[0];

            if (form) {
                form.reset();
            }

            $('#sptPasien').val('').trigger('change');
            $('#sptEditId').val('');
            $('#sptNamaPembuat').val('');
            $('#sptDetailRows').empty();
            addSptDetailRow();
            setSptEditMode(false);
            $('#formTambahSpt').removeClass('was-validated');
            $('#formTambahSpt .is-invalid').removeClass('is-invalid');
        });

        addSptDetailRow();

        function escapeHtml(value) {
            return $('<div>').text(value).html();
        }

        function formatSptDate(value) {
            if (!value) {
                return '-';
            }
            var parts = String(value).split(' ');
            var dateParts = (parts[0] || '').split('-');
            if (dateParts.length !== 3) {
                return escapeHtml(value);
            }
            return escapeHtml(dateParts[2] + '-' + dateParts[1] + '-' + dateParts[0] + (parts[1] ? ' ' + parts[1].substring(0, 5) : ''));
        }

        function formatSptCurrency(value) {
            var amount = Number(value);
            if (!Number.isFinite(amount)) {
                return '-';
            }
            return 'Rp. ' + amount.toLocaleString('id-ID');
        }

        function setSptEditMode(enabled) {
            sptEditMode = !!enabled;
            $('#modalTambahSptLabel').text(sptEditMode ? 'Edit SPT Draft' : 'Tambah SPT');
            $('.spt-draft-action[data-spt-action="draft"]').html(sptEditMode
                ? '<i class="icon-floppy-disk mr-1"></i> Simpan Perubahan'
                : '<i class="icon-file-plus2 mr-1"></i> Simpan Draft');
            $('.spt-draft-action[data-spt-action="submit"]').toggleClass('d-none', sptEditMode);
        }

        function fillSptEditForm(data) {
            setSptEditMode(true);
            $('#sptEditId').val(data.id_spt || '');
            $('#sptPasien').val(String(data.id_pasien || '')).trigger('change');
            $('#sptNoRekamMedis').val(data.no_rekam_medis || '');
            $('#sptNamaKaryawan').val(data.nama_karyawan || '');
            $('#sptNoPegawai').val(data.no_pegawai || '');
            $('#sptStatusKaryawan').val(data.status_karyawan || '');
            $('#sptJaminan').val(data.jaminan || '');
            $('#sptDpjp').val(data.dpjp || '');
            $('#sptDiagnosa').val(data.diagnosa || '');
            $('#sptNamaPembuat').val(data.nama_pembuat || '');
            $('#sptDetailRows').empty();
            (data.detail || []).forEach(function(detail) {
                addSptDetailRow(detail.pemeriksaan_tindakan || '', detail.indikasi || '');
            });
            if (!$('#sptDetailRows tr').length) {
                addSptDetailRow();
            }
            $('#formTambahSpt').removeClass('was-validated');
            $('#modalTambahSpt').modal('show');
        }

        function loadSptForEdit(idSpt) {
            $.ajax({
                url: '<?= base_url('spt/detail'); ?>',
                type: 'GET',
                dataType: 'json',
                cache: false,
                data: { id_spt: idSpt }
            }).done(function(response) {
                if (!response.success || !response.data || response.data.status_spt !== 'Draft') {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: 'SPT Draft tidak dapat diedit.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
                    return;
                }
                fillSptEditForm(response.data);
            }).fail(function(xhr) {
                var response = xhr.responseJSON || {};
                Swal.fire({ icon: 'error', title: 'Gagal', text: response.message || 'Data SPT gagal dimuat.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
            });
        }

        function renderSptDetail(data, adminCostEdit) {
            var tanggalLahir = data.tanggal_lahir ? formatSptDate(data.tanggal_lahir) : '-';
            var statusSpt = data.status_spt || '-';
            var statusBiaya = data.status_biaya || '-';
            var statusBiayaClass = statusBiaya === 'Selesai' ? 'badge-success' : 'badge-secondary';
            var totalBiaya = parseFloat(data.perkiraan_biaya_total);
            var biayaSelesai = statusBiaya === 'Selesai' && !isNaN(totalBiaya) && totalBiaya > 0;
            var statusTampilan = statusSpt;
            var statusTampilanClass = statusSpt === 'Dibatalkan'
                ? 'badge-danger'
                : (statusSpt === 'Draft' ? 'badge-primary' : 'badge-warning');
            if (statusSpt === 'Dibatalkan') {
                statusTampilan = 'Dibatalkan';
            } else if (statusSpt !== 'Draft') {
                if (!biayaSelesai) {
                    statusTampilan = 'Menunggu: Perkiraan Biaya';
                } else if (Number(data.status_follow_up) !== 1) {
                    statusTampilan = 'Menunggu: Status Follow Up';
                } else if (Number(data.status_acc) !== 1) {
                    statusTampilan = 'Menunggu: Status ACC';
                } else {
                    statusTampilan = 'Selesai';
                    statusTampilanClass = 'badge-success';
                }
            }
            var detailRows = '';

            (data.detail || []).forEach(function(detail, index) {
                var biaya = detail.perkiraan_biaya === null || detail.perkiraan_biaya === ''
                    ? '-'
                    : formatSptCurrency(detail.perkiraan_biaya);
                var biayaInput = adminCostEdit
                    ? '<input type="text" class="form-control form-control-sm text-right spt-cost-input" inputmode="numeric" pattern="[0-9.]+" placeholder="input perkiraan biaya disini...." value="' + escapeHtml(formatSptCostInput(detail.perkiraan_biaya === null || detail.perkiraan_biaya === '' ? '' : detail.perkiraan_biaya)) + '" data-id-detail="' + Number(detail.id_detail || 0) + '" aria-label="Perkiraan biaya ' + (index + 1) + '">'
                    : biaya;
                detailRows += '<tr>';
                detailRows += '<td class="text-center">' + (index + 1) + '</td>';
                detailRows += '<td>' + escapeHtml(detail.pemeriksaan_tindakan || '-') + '</td>';
                detailRows += '<td>' + escapeHtml(detail.indikasi || '-') + '</td>';
                detailRows += '<td class="text-right spt-cost-cell">' + biayaInput + '</td>';
                detailRows += '</tr>';
            });

            if (detailRows === '') {
                detailRows = '<tr><td colspan="4" class="text-center text-muted">Belum ada detail.</td></tr>';
            }

            var followUp = Number(data.status_follow_up) === 1
                ? 'Sudah Follow Up' + (data.follow_up_at ? ' - ' + formatSptDate(data.follow_up_at) : '') + (data.nama_follow_up ? ' (Oleh: ' + escapeHtml(data.nama_follow_up) + ')' : '')
                : 'Belum Follow Up';
            var acc = Number(data.status_acc) === 1
                ? 'Sudah ACC' + (data.acc_at ? ' - ' + formatSptDate(data.acc_at) : '') + (data.nama_acc ? ' (Oleh: ' + escapeHtml(data.nama_acc) + ')' : '')
                : (Number(data.status_acc) === 2
                    ? 'Tidak di ACC' + (data.acc_at ? ' - ' + formatSptDate(data.acc_at) : '') + (data.nama_acc ? ' (Oleh: ' + escapeHtml(data.nama_acc) + ')' : '')
                    : 'Belum ACC');
            var namaPembuat = String(data.nama_pembuat || '').trim();
            var userLogin = String(data.dibuat_oleh || '').trim();
            var dibuatOleh = namaPembuat && userLogin
                ? namaPembuat + ' - ' + userLogin
                : (namaPembuat || userLogin || '-');

            var html = '<div class="row">';
            html += '<div class="col-md-6"><h6 class="font-weight-semibold border-bottom pb-2">Data Pasien</h6>';
            html += '<dl class="row mb-3"><dt class="col-sm-5">Nama Pasien</dt><dd class="col-sm-7">' + escapeHtml(data.nama_pasien || '-') + '</dd>';
            html += '<dt class="col-sm-5">Tanggal Lahir</dt><dd class="col-sm-7">' + tanggalLahir + '</dd>';
            html += '<dt class="col-sm-5">No. Rekam Medis</dt><dd class="col-sm-7">' + escapeHtml(data.no_rekam_medis || '-') + '</dd></dl></div>';
            html += '<div class="col-md-6"><h6 class="font-weight-semibold border-bottom pb-2">Data Karyawan</h6>';
            html += '<dl class="row mb-3"><dt class="col-sm-5">Nama</dt><dd class="col-sm-7">' + escapeHtml(data.nama_karyawan || '-') + '</dd>';
            html += '<dt class="col-sm-5">No. Pegawai</dt><dd class="col-sm-7">' + escapeHtml(data.no_pegawai || '-') + '</dd>';
            html += '<dt class="col-sm-5">Status</dt><dd class="col-sm-7">' + escapeHtml(data.status_karyawan || '-') + '</dd></dl></div>';
            html += '<div class="col-12"><h6 class="font-weight-semibold border-bottom pb-2">Informasi Medis</h6>';
            html += '<dl class="row mb-3"><dt class="col-sm-2">Jaminan</dt><dd class="col-sm-10">' + escapeHtml(data.jaminan || '-') + '</dd>';
            html += '<dt class="col-sm-2">DPJP</dt><dd class="col-sm-10">' + escapeHtml(data.dpjp || '-') + '</dd>';
            html += '<dt class="col-sm-2">Diagnosa</dt><dd class="col-sm-10">' + escapeHtml(data.diagnosa || '-') + '</dd>';
            html += '<dt class="col-sm-2">Nama Pembuat SPT</dt><dd class="col-sm-10">' + escapeHtml(data.nama_pembuat || '-') + '</dd></dl></div>';
            html += '<div class="col-12"><h6 class="font-weight-semibold border-bottom pb-2">Status SPT</h6>';
            var viewAccessUsernames = Array.isArray(data.view_access_usernames)
                ? data.view_access_usernames.filter(function(username) {
                    return String(username || '').trim() !== '';
                })
                : [];
            if (statusSpt === 'Dibatalkan') {
                html += '<div class="mb-3"><span class="badge badge-danger">Dibatalkan</span></div>';
            } else {
                html += '<div class="mb-3"><span class="badge ' + statusTampilanClass + ' mr-1">' + escapeHtml(statusTampilan) + '</span><span class="badge ' + statusBiayaClass + ' mr-1" data-status-biaya="' + escapeHtml(statusBiaya) + '">Biaya: ' + escapeHtml(statusBiaya) + '</span><span class="badge badge-light mr-1">Dibuat: ' + formatSptDate(data.created_at) + '</span>';
                if (viewAccessUsernames.length > 0) {
                    html += '<span class="badge badge-primary">Dibagikan Ke: ' + escapeHtml(viewAccessUsernames.join(', ')) + '</span>';
                }
                html += '</div>';
            }
            if (data.pdf_ready && data.pdf_url) {
                html += '<div class="mb-3"><a href="#" class="btn btn-sm btn-outline-danger mr-1 spt-generated-pdf-preview" data-document-url="' + escapeHtml(data.pdf_url) + '" data-document-name="SPT - ' + escapeHtml(data.nama_pasien || 'Dokumen') + '"><i class="icon-file-pdf mr-1"></i>Lihat PDF</a><a href="' + escapeHtml(data.pdf_download_url || data.pdf_url) + '" class="btn btn-sm btn-danger" target="_blank" rel="noopener"><i class="icon-download mr-1"></i>Download PDF</a></div>';
            }
            html += '<div class="mb-3"><div>' + escapeHtml(followUp) + '</div><div>' + escapeHtml(acc) + '</div></div></div>';
            html += '<div class="col-12"><h6 class="font-weight-semibold border-bottom pb-2">Pemeriksaan / Tindakan</h6>';
            html += '<div class="table-responsive"><table class="table table-sm table-bordered spt-admin-cost-table"><thead class="bg-light"><tr><th>No.</th><th>Pemeriksaan / Tindakan</th><th>Indikasi</th><th class="text-right spt-cost-total">Perkiraan Biaya</th></tr></thead><tbody>' + detailRows + '</tbody><tfoot><tr><th colspan="3" class="text-right">Total</th><th id="sptAdminCostTotal" class="text-right spt-cost-total">' + formatSptCurrency(data.perkiraan_biaya_total) + '</th></tr></tfoot></table></div></div>';
            html += '</div>';
            var namaPengisiBiaya = String(data.nama_pengisi_biaya || '').trim();
            var namaRevisiBiaya = String(data.nama_revisi_biaya || '').trim();
            var pengisiBiayaUser = String(data.pengisi_biaya_user || '').trim();
            var revisiBiayaUser = String(data.revisi_biaya_user || '').trim();
            html += '<div class="d-flex justify-content-between align-items-end mt-2">';
            html += '<small class="text-muted">Dibuat Oleh: ' + escapeHtml(dibuatOleh) + '</small>';
            if (namaPengisiBiaya !== '' || namaRevisiBiaya !== '') {
                html += '<div class="text-right small text-muted">';
                if (namaPengisiBiaya !== '') {
                    html += '<div>Biaya Ditambahkan Oleh: ' + escapeHtml(namaPengisiBiaya + (pengisiBiayaUser !== '' ? ' - ' + pengisiBiayaUser : '')) + '</div>';
                }
                if (namaRevisiBiaya !== '') {
                    html += '<div>Revisi Biaya Oleh: ' + escapeHtml(namaRevisiBiaya + (revisiBiayaUser !== '' ? ' - ' + revisiBiayaUser : '')) + '</div>';
                }
                html += '</div>';
            }
            html += '</div>';
            return html;
        }

        $('#table-spt').on('click', '.spt-view-detail', function() {
            var idSpt = $(this).data('id-spt');
            var submitDetailButton = $('#btnSubmitDetailSpt');
            var editDetailButton = $('#btnEditDetailSpt');
            var saveCostButton = $('#btnSaveSptCost');
            submitDetailButton.addClass('d-none').attr('data-id-spt', '');
            editDetailButton.addClass('d-none').attr('data-id-spt', '');
            saveCostButton.addClass('d-none').attr('data-id-spt', '');
            $('#detailSptContent').html('<div class="text-center text-muted py-4"><i class="icon-spinner2 spinner mr-1"></i> Memuat detail SPT...</div>');
            $('#modalDetailSpt').modal('show');

            $.ajax({
                url: '<?= base_url('spt/detail'); ?>',
                type: 'GET',
                dataType: 'json',
                cache: false,
                data: { id_spt: idSpt }
            }).done(function(response) {
                if (!response.success || !response.data) {
                    $('#detailSptContent').html('<div class="alert alert-danger mb-0">Detail SPT tidak dapat dimuat.</div>');
                    return;
                }
                $('#detailSptContent').html(renderSptDetail(response.data, false));
                if (submitDetailButton.length && String(response.data.status_spt || '') === 'Draft') {
                    submitDetailButton.attr('data-id-spt', idSpt).removeClass('d-none');
                }
                if (editDetailButton.length && String(response.data.status_spt || '') === 'Draft') {
                    editDetailButton.attr('data-id-spt', idSpt).removeClass('d-none');
                }
            }).fail(function(xhr) {
                var message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Detail SPT tidak dapat dimuat.';
                $('#detailSptContent').html('<div class="alert alert-danger mb-0">' + escapeHtml(message) + '</div>');
            });
        });

        $('#table-spt').on('click', '.spt-admin-edit-cost', function() {
            var idSpt = $(this).data('id-spt');
            var saveCostButton = $('#btnSaveSptCost');
            $('#detailSptContent').html('<div class="text-center text-muted py-4"><i class="icon-spinner2 spinner mr-1"></i> Memuat detail SPT...</div>');
            saveCostButton.addClass('d-none').attr('data-id-spt', '');
            $('#modalDetailSpt').modal('show');

            $.ajax({
                url: '<?= base_url('spt/detail'); ?>',
                type: 'GET',
                dataType: 'json',
                cache: false,
                data: { id_spt: idSpt }
            }).done(function(response) {
                if (!response.success || !response.data) {
                    $('#detailSptContent').html('<div class="alert alert-danger mb-0">Detail SPT tidak dapat dimuat.</div>');
                    return;
                }
                $('#detailSptContent').html(renderSptDetail(response.data, true));
                saveCostButton.attr('data-id-spt', idSpt).removeClass('d-none');
                updateSptAdminCostTotal();
            }).fail(function(xhr) {
                var response = xhr.responseJSON || {};
                $('#detailSptContent').html('<div class="alert alert-danger mb-0">' + escapeHtml(response.message || 'Detail SPT tidak dapat dimuat.') + '</div>');
            });
        });

        function updateSptAdminCostTotal() {
            var total = 0;
            $('#detailSptContent .spt-cost-input').each(function() {
                var value = parseFloat(parseSptCostInput($(this).val()));
                if (!isNaN(value)) {
                    total += value;
                }
            });
            $('#sptAdminCostTotal').text(formatSptCurrency(total));
        }

        function parseSptCostInput(value) {
            return String(value || '').replace(/\./g, '').replace(/[^0-9]/g, '');
        }

        function formatSptCostInput(value) {
            var rawValue = String(value === null || typeof value === 'undefined' ? '' : value).trim();
            var numericValue;

            // Nilai DECIMAL dari database biasanya dikirim sebagai 5000000.00.
            // Perlakukan titik tersebut sebagai desimal, bukan pemisah ribuan.
            if (/^\d+\.\d{1,2}$/.test(rawValue)) {
                numericValue = String(Math.round(Number(rawValue)));
            } else {
                numericValue = parseSptCostInput(rawValue);
            }

            return numericValue.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function sanitizeSptCostInput(input) {
            input.val(formatSptCostInput(input.val()));
        }

        $('#detailSptContent').on('input', '.spt-cost-input', function() {
            sanitizeSptCostInput($(this));
            updateSptAdminCostTotal();
        });

        $('#btnSaveSptCost').on('click', function() {
            var button = $(this);
            var idSpt = button.attr('data-id-spt');
            var costs = {};
            var valid = true;

            $('#detailSptContent .spt-cost-input').each(function() {
                var input = $(this);
                var value = $.trim(input.val());
                var rawValue = parseSptCostInput(value);
                input.removeClass('is-invalid');
                if (rawValue === '' || !isFinite(Number(rawValue)) || Number(rawValue) < 0) {
                    input.addClass('is-invalid');
                    valid = false;
                    return;
                }
                costs[input.data('id-detail')] = rawValue;
            });

            if (!valid) {
                Swal.fire({ icon: 'warning', title: 'Data belum lengkap', text: 'Isi perkiraan biaya dengan angka nol atau lebih pada setiap detail.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
                return;
            }

            var statusBiaya = String($('#detailSptContent').find('[data-status-biaya]').attr('data-status-biaya') || '');
            var isRevision = statusBiaya === 'Selesai';
            var revisionConfirmation = isRevision
                ? Swal.fire({
                    icon: 'warning',
                    title: 'Konfirmasi Revisi Biaya',
                    text: 'Apakah anda yakin akan revisi biaya? Status Follow Up dan ACC akan ter-reset kembali.',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Revisi',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    target: document.getElementById('modalDetailSpt'),
                    customClass: { icon: 'spt-swal-icon' }
                })
                : Promise.resolve({ isConfirmed: true });

            revisionConfirmation.then(function(revisionResult) {
                if (!revisionResult.isConfirmed) {
                    return;
                }

                Swal.fire({
                    icon: 'info',
                    title: isRevision ? 'Nama Revisi Biaya' : 'Nama Pengisi Biaya',
                    input: 'text',
                    inputLabel: 'Nama',
                    inputPlaceholder: isRevision ? 'Masukkan nama revisi biaya' : 'Masukkan nama pengisi biaya',
                    inputAttributes: {
                        maxlength: 255,
                        autocapitalize: 'off',
                        autocorrect: 'off'
                    },
                    inputValidator: function(value) {
                        return !String(value || '').trim() ? 'Nama wajib diisi.' : undefined;
                    },
                    showCancelButton: true,
                    confirmButtonText: 'Simpan',
                    cancelButtonText: 'Tutup',
                    reverseButtons: true,
                    target: document.getElementById('modalDetailSpt'),
                    onOpen: function(popup) {
                        var nameInput = popup.querySelector('.swal2-input');
                        if (nameInput) {
                            nameInput.focus();
                        }
                    },
                    customClass: { icon: 'spt-swal-icon' }
                }).then(function(nameResult) {
                    if (!nameResult.isConfirmed) {
                        return;
                    }

                    var originalButtonHtml = button.html();
                    button.prop('disabled', true).html('<i class="icon-spinner2 spinner mr-1"></i> Membuat PDF...');
                    $.ajax({
                        url: '<?= base_url('spt/update_admin_cost'); ?>',
                        type: 'POST',
                        dataType: 'json',
                        data: { id_spt: idSpt, biaya: costs, nama_biaya: $.trim(nameResult.value) }
                    }).done(function(response) {
                        if (!response.success) {
                            Swal.fire({ icon: 'error', title: 'Gagal', text: response.message || 'Perkiraan biaya gagal disimpan.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
                            return;
                        }
                        $('#modalDetailSpt').modal('hide');
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: response.message, showConfirmButton: false, timer: 1500, timerProgressBar: true, customClass: { icon: 'spt-swal-icon' } }).then(function() {
                            if (typeof pollPendingCostBadge === 'function') {
                                pollPendingCostBadge();
                            }
                            window.location.reload();
                        });
                    }).fail(function(xhr) {
                        var response = xhr.responseJSON || {};
                        Swal.fire({ icon: 'error', title: 'Gagal', text: response.message || 'Perkiraan biaya gagal disimpan.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
                    }).always(function() {
                        button.prop('disabled', false).html(originalButtonHtml);
                    });
                });
            });
        });

        $('#btnSubmitDetailSpt').on('click', function() {
            var idSpt = $(this).attr('data-id-spt');
            var tableButton = $('#table-spt .spt-submit-draft[data-id-spt="' + idSpt + '"]').first();

            if (tableButton.length) {
                tableButton.trigger('click');
            }
        });

        $('#table-spt').on('click', '.spt-edit-draft', function() {
            loadSptForEdit($(this).data('id-spt'));
        });

        $('#btnEditDetailSpt').on('click', function() {
            var idSpt = $(this).attr('data-id-spt');
            if (!idSpt) {
                return;
            }

            var detailModal = $('#modalDetailSpt');
            detailModal.off('hidden.bs.modal.sptEdit');
            detailModal.one('hidden.bs.modal.sptEdit', function() {
                loadSptForEdit(idSpt);
            });
            detailModal.modal('hide');
        });

        $('#modalDetailSpt').on('hidden.bs.modal', function() {
            $('#btnSubmitDetailSpt').addClass('d-none').attr('data-id-spt', '');
            $('#btnEditDetailSpt').addClass('d-none').attr('data-id-spt', '');
            $('#btnSaveSptCost').addClass('d-none').attr('data-id-spt', '');
        });

        $('#table-spt').on('click', '.spt-submit-draft', function() {
            var button = $(this);
            var idSpt = button.data('id-spt');

            Swal.fire({
                icon: 'question',
                title: 'Konfirmasi Pengajuan',
                text: 'Apakah data SPT sudah sesuai? Jika sudah diajukan ke admin, data pasien tidak dapat diubah kembali.',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tutup',
                reverseButtons: true,
                customClass: { icon: 'spt-swal-icon' }
            }).then(function(result) {
                if (!result.isConfirmed) {
                    return;
                }

                button.prop('disabled', true);
                $.ajax({
                    url: '<?= base_url('spt/submit_draft'); ?>',
                    type: 'POST',
                    dataType: 'json',
                    data: { id_spt: idSpt }
                }).done(function(response) {
                    if (!response.success) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: response.message || 'SPT gagal diajukan.',
                            confirmButtonText: 'Tutup',
                            customClass: { icon: 'spt-swal-icon' }
                        });
                        return;
                    }

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        showConfirmButton: false,
                        timer: 1500,
                        timerProgressBar: true,
                        customClass: { icon: 'spt-swal-icon' }
                    }).then(function() {
                        window.location.reload();
                    });
                }).fail(function(xhr) {
                    var response = xhr.responseJSON || {};
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: response.message || 'SPT gagal diajukan.',
                        confirmButtonText: 'Tutup',
                        customClass: { icon: 'spt-swal-icon' }
                    });
                }).always(function() {
                    button.prop('disabled', false);
                });
            });
        });

        function renderSptComments(idSpt, patientName, statusSpt) {
            var comments = sptComments[String(idSpt)] || [];
            var canAddNote = String(statusSpt || '') !== 'Draft';
            var content = '<div class="p-3 bg-light border-top border-bottom">';
            content += '<div class="d-flex justify-content-between align-items-center mb-3">';
            content += '<div class="font-weight-semibold"><i class="icon-comments mr-1"></i> Catatan ' + escapeHtml(patientName) + '</div>';
            if (canAddNote) {
                content += '<button type="button" class="btn btn-sm btn-outline-primary spt-add-note" data-id-spt="' + idSpt + '" data-patient="' + escapeHtml(patientName) + '"><i class="icon-plus3 mr-1"></i> Catatan</button>';
            }
            content += '</div>';

            content += '<div class="spt-note-form d-none mb-3" data-id-spt="' + idSpt + '" data-patient="' + escapeHtml(patientName) + '">';
            content += '<div class="card border mb-0">';
            content += '<div class="card-body">';
            content += '<div class="font-weight-semibold mb-2">' + escapeHtml(currentUser) + '</div>';
            content += '<input type="text" class="form-control spt-note-name-input mb-2" maxlength="150" placeholder="Nama" required data-id-spt="' + idSpt + '" data-patient="' + escapeHtml(patientName) + '">';
            content += '<textarea class="form-control spt-note-input" rows="3" placeholder="Tulis catatan..." data-id-spt="' + idSpt + '" data-patient="' + escapeHtml(patientName) + '"></textarea>';
            content += '<small class="form-text" style="color: red;">*Note: jika ingin enter, gunakan keyboard <b>Shift + Enter</b></small>';
            content += '<div class="d-flex justify-content-end mt-2"><button type="button" class="btn btn-light btn-sm mr-2 spt-cancel-note" data-patient="' + escapeHtml(patientName) + '">Batal</button><button type="button" class="btn btn-primary btn-sm spt-save-note" data-id-spt="' + idSpt + '" data-patient="' + escapeHtml(patientName) + '"><i class="icon-floppy-disk mr-1"></i> Simpan</button></div>';
            content += '</div></div></div>';

            if (comments.length === 0) {
                content += '<div class="text-muted font-italic">Belum ada catatan.</div>';
            } else {
                comments.forEach(function(comment, index) {
                    var isCommentOwner = Number(comment.userId) === currentUserId;
                    content += '<div class="media mb-2">';
                    content += '<div class="mr-2"><span class="badge badge-primary rounded-circle p-2"><i class="icon-user"></i></span></div>';
                    content += '<div class="media-body">';
                    content += '<div class="font-weight-semibold">' + escapeHtml(comment.user) + '</div>';
                    content += '<div class="bg-white border rounded p-2 d-flex justify-content-between align-items-start">';
                    if (comment.deleted) {
                        content += '<div class="spt-comment-text flex-grow-1"><em><i class="icon-blocked mr-1"></i> Pesan Telah Dihapus</em></div>';
                    } else {
                        content += '<div class="spt-comment-text flex-grow-1">' + escapeHtml(comment.text) + '</div>';
                    }
                    if (isCommentOwner && !comment.deleted) {
                        content += '<div class="ml-2 text-nowrap">';
                        content += '<button type="button" class="btn btn-link btn-sm text-primary p-0 mr-2 spt-edit-note" title="Edit catatan" data-id-catatan="' + comment.id + '" data-id-spt="' + idSpt + '" data-patient="' + escapeHtml(patientName) + '"><i class="icon-pencil"></i></button>';
                        content += '<button type="button" class="btn btn-link btn-sm text-danger p-0 spt-delete-note" title="Hapus catatan" data-id-catatan="' + comment.id + '" data-id-spt="' + idSpt + '" data-patient="' + escapeHtml(patientName) + '"><i class="icon-trash"></i></button>';
                        content += '</div>';
                    }
                    content += '</div>';
                    var noteCaption = (!comment.deleted && comment.name ? comment.name + ' - ' : '') + comment.date;
                    content += '<small class="text-muted">' + escapeHtml(noteCaption);
                    if (!comment.deleted && comment.edited) {
                        content += ' <em>- Edited</em>';
                    }
                    content += '</small>';
                    content += '</div></div>';
                });
            }

            content += '</div>';
            return content;
        }

        $('#table-spt tbody').on('click', '.spt-patient-toggle', function(e) {
            e.preventDefault();

            var link = $(this);
            var tr = link.closest('tr');
            var row = table.row(tr);
            var patientName = link.data('patient');
            var idSpt = link.data('id-spt');
            var statusSpt = link.data('status-spt');

            if (row.child.isShown()) {
                row.child.hide();
                tr.removeClass('shown');
                activeNoteRow = null;
                activeNotePatient = null;
                activeNoteSptId = null;
            } else {
                table.rows().every(function() {
                    var otherRow = this;

                    if (otherRow.child.isShown() && otherRow.index() !== row.index()) {
                        otherRow.child.hide();
                        $(otherRow.node()).removeClass('shown');
                    }
                });

                activeNoteRow = row;
                activeNotePatient = patientName;
                activeNoteSptId = idSpt;
                row.child(renderSptComments(idSpt, patientName, statusSpt)).show();
                tr.addClass('shown');
            }
        });

        function findSptPatientLink(idSpt) {
            return $('#table-spt tbody .spt-patient-toggle[data-id-spt="' + idSpt + '"]').first();
        }

        function highlightNewSpt(idSpt) {
            var link = findSptPatientLink(idSpt);
            if (!link.length) {
                var targetRowIndex = null;
                table.rows({ page: 'all' }).every(function() {
                    if ($(this.node()).find('.spt-patient-toggle[data-id-spt="' + idSpt + '"]').length) {
                        targetRowIndex = this.index();
                    }
                });

                var visibleIndexes = table.rows({ page: 'all', search: 'applied', order: 'current' }).indexes().toArray();
                var visiblePosition = visibleIndexes.indexOf(targetRowIndex);
                if (visiblePosition >= 0) {
                    table.page(Math.floor(visiblePosition / table.page.len())).draw(false);
                    window.setTimeout(function() {
                        highlightNewSpt(idSpt);
                    }, 100);
                }
                return;
            }

            var row = link.closest('tr');
            row.addClass('spt-notification-highlight');
            window.setTimeout(function() {
                row.removeClass('spt-notification-highlight');
            }, 8000);
        }

        function openSptNotificationComments(idSpt) {
            var link = findSptPatientLink(idSpt);
            if (!link.length) {
                var targetRowIndex = null;
                table.rows({ page: 'all' }).every(function() {
                    var candidate = $(this.node()).find('.spt-patient-toggle[data-id-spt="' + idSpt + '"]');
                    if (candidate.length) {
                        targetRowIndex = this.index();
                    }
                });

                if (targetRowIndex === null) {
                    return;
                }

                var visibleIndexes = table.rows({ page: 'all', search: 'applied', order: 'current' }).indexes().toArray();
                var visiblePosition = visibleIndexes.indexOf(targetRowIndex);
                if (visiblePosition < 0) {
                    return;
                }

                table.page(Math.floor(visiblePosition / table.page.len())).draw(false);
                window.setTimeout(function() {
                    openSptNotificationComments(idSpt);
                }, 100);
                return;
            }

            var row = table.row(link.closest('tr'));
            activeNoteRow = row;
            activeNotePatient = link.data('patient');
            activeNoteSptId = idSpt;

            if (!row.child.isShown()) {
                link.trigger('click');
            }

            refreshSptComments(idSpt);

            window.setTimeout(function() {
                var child = link.closest('tr').next('tr');
                if (child.length) {
                    $('html, body').animate({ scrollTop: Math.max(child.offset().top - 100, 0) }, 300);
                }
            }, 50);
        }

        window.focusSptNotification = function(target) {
            var idSpt = String(target.idSpt || '');
            if (!idSpt) {
                return;
            }

            if (target.eventType === 'spt_baru') {
                highlightNewSpt(idSpt);
            }

            if (String(target.eventType || '').indexOf('catatan_') === 0) {
                openSptNotificationComments(idSpt);
            }

        };

        var sptNotificationParams = new URLSearchParams(window.location.search);
        var initialNotificationTarget = {
            idSpt: sptNotificationParams.get('id_spt') || '',
            eventType: sptNotificationParams.get('event_type') || '',
            idCatatan: sptNotificationParams.get('id_catatan') || ''
        };

        if (initialNotificationTarget.idSpt) {
            window.setTimeout(function() {
                window.focusSptNotification(initialNotificationTarget);
                var cleanUrl = window.location.pathname + window.location.hash;
                window.history.replaceState({}, document.title, cleanUrl);
            }, 250);
        }

        $('#table-spt').on('click', '.spt-add-note', function() {
            var childTr = $(this).closest('tr');
            activeNoteRow = table.row(childTr.prev());
            activeNotePatient = $(this).data('patient');
            activeNoteSptId = $(this).data('id-spt');

            var form = childTr.find('.spt-note-form');
            form.toggleClass('d-none');

            if (!form.hasClass('d-none')) {
                form.find('.spt-note-name-input').trigger('focus');
            }
        });

        function showNoteError(xhr) {
            var response = xhr.responseJSON || {};
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: response.message || 'Proses catatan gagal.',
                confirmButtonText: 'Tutup',
                customClass: {
                    icon: 'spt-swal-icon'
                }
            });
        }

        function saveNote(idSpt, form) {
            var nameInput = form.find('.spt-note-name-input');
            var input = form.find('.spt-note-input');
            var noteName = $.trim(nameInput.val());
            var note = $.trim(input.val());
            if (noteName === '') {
                nameInput.addClass('is-invalid');
                nameInput.trigger('focus');
                return;
            }

            if (note === '') {
                input.addClass('is-invalid');
                input.trigger('focus');
                return;
            }

            nameInput.removeClass('is-invalid');
            input.removeClass('is-invalid');
            $.ajax({
                url: '<?= base_url('spt/tambah_catatan'); ?>',
                type: 'POST',
                dataType: 'json',
                data: {
                    id_spt: idSpt,
                    nama_catatan: noteName,
                    catatan: note
                }
            }).done(function(response) {
                if (!response.success) {
                    showNoteError({ responseJSON: response });
                    return;
                }

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: response.message,
                    showConfirmButton: false,
                    timer: 1200,
                    timerProgressBar: true,
                    customClass: {
                        icon: 'spt-swal-icon'
                    }
                }).then(function() {
                    refreshSptComments(idSpt);
                });
            }).fail(showNoteError);
        }

        function renderActiveSptComments() {
            if (activeNoteRow && activeNoteSptId !== null) {
                var patientLink = $(activeNoteRow.node()).find('.spt-patient-toggle').first();
                var statusSpt = patientLink.data('status-spt');
                activeNoteRow.child(renderSptComments(activeNoteSptId, activeNotePatient, statusSpt)).show();
            }
        }

        function updateSptNoteBadge(idSpt, comments) {
            var activeCount = comments.filter(function(comment) {
                return !comment.deleted;
            }).length;
            var patientLink = $('#table-spt tbody .spt-patient-toggle[data-id-spt="' + idSpt + '"]');
            var cell = patientLink.closest('td');
            var badge = cell.find('.spt-note-count-badge');

            if (activeCount > 0) {
                if (badge.length === 0) {
                    badge = $('<span class="badge badge-danger rounded-circle mr-1 spt-note-count-badge"></span>');
                    patientLink.before(badge);
                }
                badge.text(activeCount).attr('title', activeCount + ' catatan aktif');
            } else {
                badge.remove();
            }
        }

        function refreshSptComments(idSpt) {
            return $.ajax({
                url: '<?= base_url('spt/get_catatan'); ?>',
                type: 'GET',
                dataType: 'json',
                data: { id_spt: idSpt }
            }).done(function(response) {
                if (!response.success) {
                    showNoteError({ responseJSON: response });
                    return;
                }

                sptComments[String(idSpt)] = response.notes || [];
                updateSptNoteBadge(idSpt, sptComments[String(idSpt)]);
                renderActiveSptComments();
            }).fail(showNoteError);
        }

        $('#table-spt').on('click', '.spt-save-note', function() {
            var idSpt = $(this).data('id-spt');
            saveNote(idSpt, $(this).closest('.spt-note-form'));
        });

        $('#table-spt').on('click', '.spt-cancel-note', function() {
            var form = $(this).closest('.spt-note-form');
            form.find('.spt-note-name-input, .spt-note-input').val('').removeClass('is-invalid');
            form.addClass('d-none');
            activeNoteRow = table.row(form.closest('tr').prev());
            activeNotePatient = form.data('patient');
        });

        $('#table-spt').on('click', '.spt-edit-note', function() {
            var button = $(this);
            var patientName = button.data('patient');
            var idSpt = button.data('id-spt');
            var idCatatan = button.data('id-catatan');
            var comment = (sptComments[String(idSpt)] || []).find(function(item) {
                return Number(item.id) === Number(idCatatan);
            });

            if (!comment || Number(comment.userId) !== currentUserId) {
                return;
            }

            var bubble = button.closest('.bg-white');
            var editHtml = '<textarea class="form-control form-control-sm spt-edit-input" rows="3">' + escapeHtml(comment.text) + '</textarea>';
            editHtml += '<div class="text-right mt-2">';
            editHtml += '<button type="button" class="btn btn-light btn-sm mr-2 spt-cancel-edit-note">Batal</button>';
            editHtml += '<button type="button" class="btn btn-primary btn-sm spt-save-edit-note" data-id-catatan="' + idCatatan + '" data-id-spt="' + idSpt + '" data-patient="' + escapeHtml(patientName) + '">Simpan</button>';
            editHtml += '</div>';
            bubble.html(editHtml).find('.spt-edit-input').trigger('focus');
        });

        $('#table-spt').on('click', '.spt-cancel-edit-note', function() {
            renderActiveSptComments();
        });

        $('#table-spt').on('click', '.spt-save-edit-note', function() {
            var button = $(this);
            var idSpt = button.data('id-spt');
            var idCatatan = button.data('id-catatan');
            var input = button.closest('.bg-white').find('.spt-edit-input');
            var note = $.trim(input.val());
            var comment = (sptComments[String(idSpt)] || []).find(function(item) {
                return Number(item.id) === Number(idCatatan);
            });

            if (!comment || Number(comment.userId) !== currentUserId) {
                return;
            }

            if (note === '') {
                input.addClass('is-invalid').trigger('focus');
                return;
            }

            $.ajax({
                url: '<?= base_url('spt/update_catatan'); ?>',
                type: 'POST',
                dataType: 'json',
                data: {
                    id_catatan: idCatatan,
                    catatan: note
                }
            }).done(function(response) {
                if (!response.success) {
                    showNoteError({ responseJSON: response });
                    return;
                }
                refreshSptComments(idSpt);
            }).fail(showNoteError);
        });

        $('#table-spt').on('click', '.spt-delete-note', function() {
            var button = $(this);
            var idCatatan = button.data('id-catatan');

            if (!window.confirm('Hapus catatan ini?')) {
                return;
            }

            $.ajax({
                url: '<?= base_url('spt/hapus_catatan'); ?>',
                type: 'POST',
                dataType: 'json',
                data: {
                    id_catatan: idCatatan
                }
            }).done(function(response) {
                if (!response.success) {
                    showNoteError({ responseJSON: response });
                    return;
                }
                refreshSptComments(activeNoteSptId);
            }).fail(showNoteError);
        });

        $('#table-spt').on('keydown', '.spt-note-input', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                saveNote($(this).data('id-spt'), $(this).closest('.spt-note-form'));
            }
        });

        $('#table-spt').on('click', '.spt-open-patient-transfer', function() {
            var button = $(this);
            $('#perpindahanPasienSptId').val(button.data('id-spt') || '');
            $('#perpindahanPasienCreatedBy').val(button.data('created-by') || '');
            $('#perpindahanPasienName').text(button.data('patient') || '-');
            perpindahanPasienSelectedAccess = {};
            perpindahanPasienCurrentPage = 1;
            updatePerpindahanPasienSaveButton();
            $('#modalPerpindahanPasien').modal('show');
            loadPerpindahanPasienUsers();
            loadPerpindahanPasienViewAccess();
        });

        $('#table-spt').on('click', '.spt-open-cancel', function() {
            var idSpt = $(this).data('id-spt') || '';
            $('#formBatalkanSpt')[0].reset();
            $('#batalkanSptId').val(idSpt);
            $('#modalBatalkanSpt').modal('show');
        });

        $('#table-spt').on('click', '.spt-cancel-info-button', function() {
            var button = $(this);
            $('#infoSptDibatalkanAlasan').text(button.attr('data-alasan-pembatalan') || '-');
            $('#infoSptDibatalkanPj').text(button.attr('data-nama-pj-pembatalan') || '-');
            $('#infoSptDibatalkanAt').text(button.attr('data-dibatalkan-at') || '-');
            $('#modalInfoSptDibatalkan').modal('show');
        });

        $('#formBatalkanSpt').on('submit', function(e) {
            e.preventDefault();

            var form = this;
            var saveButton = $('#btnSimpanPembatalan');
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            saveButton.prop('disabled', true);
            $.ajax({
                url: '<?= base_url('spt/cancel_spt'); ?>',
                type: 'POST',
                dataType: 'json',
                data: $(form).serialize()
            }).done(function(response) {
                if (!response.success) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: response.message || 'SPT gagal dibatalkan.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
                    return;
                }

                $('#modalBatalkanSpt').modal('hide');
                Swal.fire({ icon: 'success', title: 'Berhasil', text: response.message, showConfirmButton: false, timer: 1500, customClass: { icon: 'spt-swal-icon' } }).then(function() {
                    window.location.reload();
                });
            }).fail(function(xhr) {
                var response = xhr.responseJSON || {};
                Swal.fire({ icon: 'error', title: 'Gagal', text: response.message || 'SPT gagal dibatalkan.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
            }).always(function() {
                saveButton.prop('disabled', false);
            });
        });

        $('#modalBatalkanSpt').on('hidden.bs.modal', function() {
            $('#formBatalkanSpt')[0].reset();
            $('#batalkanSptId').val('');
        });

        var perpindahanPasienUsers = [];
        var perpindahanPasienSelectedAccess = {};
        var perpindahanPasienCurrentPage = 1;
        var perpindahanPasienPageSize = 10;

        function updatePerpindahanPasienSaveButton() {
            var button = $('#btnSavePerpindahanPasien');
            button.prop('disabled', false).attr('title', 'Simpan akses user');
        }

        function renderPerpindahanPasienPagination(totalItems, totalPages) {
            var pagination = $('#perpindahanPasienPagination');
            var info = $('#perpindahanPasienPaginationInfo');
            var links = $('#perpindahanPasienPaginationLinks');

            if (totalItems <= perpindahanPasienPageSize || totalPages <= 1) {
                pagination.attr('style', 'display: none !important;');
                info.text('');
                links.empty();
                return;
            }

            var start = ((perpindahanPasienCurrentPage - 1) * perpindahanPasienPageSize) + 1;
            var end = Math.min(perpindahanPasienCurrentPage * perpindahanPasienPageSize, totalItems);
            info.text('Menampilkan ' + start + ' sampai ' + end + ' dari ' + totalItems + ' user');

            var html = '';
            html += '<li class="page-item' + (perpindahanPasienCurrentPage === 1 ? ' disabled' : '') + '">';
            html += '<button type="button" class="page-link spt-transfer-page" data-page="' + (perpindahanPasienCurrentPage - 1) + '" aria-label="Sebelumnya">&laquo;</button></li>';

            for (var page = 1; page <= totalPages; page++) {
                html += '<li class="page-item' + (page === perpindahanPasienCurrentPage ? ' active' : '') + '">';
                html += '<button type="button" class="page-link spt-transfer-page" data-page="' + page + '">' + page + '</button></li>';
            }

            html += '<li class="page-item' + (perpindahanPasienCurrentPage === totalPages ? ' disabled' : '') + '">';
            html += '<button type="button" class="page-link spt-transfer-page" data-page="' + (perpindahanPasienCurrentPage + 1) + '" aria-label="Berikutnya">&raquo;</button></li>';
            links.html(html);
            pagination.attr('style', '');
        }

        function renderPerpindahanPasienUsers() {
            var body = $('#perpindahanPasienUsersBody');
            var createdBy = String($('#perpindahanPasienCreatedBy').val() || '').trim().toLowerCase();
            var selectedRole = String($('#perpindahanPasienRoleFilter').val() || '');
            var search = String($('#perpindahanPasienSearch').val() || '').trim().toLowerCase();
            var filteredUsers = perpindahanPasienUsers.filter(function(user) {
                var matchesRole = !selectedRole || String(user.is_role || '') === selectedRole;
                var matchesSearch = !search || String(user.username || '').toLowerCase().indexOf(search) !== -1;
                return matchesRole && matchesSearch;
            });

            filteredUsers.sort(function(a, b) {
                var aIsCreator = String(a.username || '').trim().toLowerCase() === createdBy;
                var bIsCreator = String(b.username || '').trim().toLowerCase() === createdBy;
                if (aIsCreator !== bIsCreator) {
                    return aIsCreator ? -1 : 1;
                }
                return String(a.username || '').localeCompare(String(b.username || ''), undefined, { sensitivity: 'base' });
            });

            var totalItems = filteredUsers.length;
            var totalPages = Math.max(1, Math.ceil(totalItems / perpindahanPasienPageSize));
            if (perpindahanPasienCurrentPage > totalPages) {
                perpindahanPasienCurrentPage = totalPages;
            }

            if (totalItems === 0) {
                body.html('<tr><td colspan="3" class="text-center text-muted py-4">User tidak ditemukan.</td></tr>');
                renderPerpindahanPasienPagination(0, 0);
                return;
            }

            var offset = (perpindahanPasienCurrentPage - 1) * perpindahanPasienPageSize;
            var pageUsers = filteredUsers.slice(offset, offset + perpindahanPasienPageSize);
            var rows = '';
            pageUsers.forEach(function(user, index) {
                var userId = Number(user.id_user || 0);
                var rawUsername = String(user.username || '-');
                var username = escapeHtml(rawUsername);
                var isCreator = rawUsername.trim().toLowerCase() === createdBy;
                var creatorBadge = isCreator
                    ? ' <span class="badge badge-primary ml-1">Pembuat SPT</span>'
                    : '';
                rows += '<tr>';
                rows += '<td class="text-center">' + (offset + index + 1) + '</td>';
                rows += '<td>' + username + creatorBadge + '</td>';
                var checkboxId = 'spt-transfer-view-' + userId;
                rows += '<td class="text-center"><div class="custom-control custom-checkbox d-inline-block">';
                rows += '<input type="checkbox" class="custom-control-input spt-transfer-view-access" id="' + checkboxId + '" data-user-id="' + userId + '"' + (isCreator || perpindahanPasienSelectedAccess[userId] ? ' checked' : '') + (isCreator ? ' disabled' : '') + '>';
                rows += '<label class="custom-control-label" for="' + checkboxId + '" title="' + (isCreator ? 'Akses pembuat SPT wajib aktif' : 'Akses Views ' + username) + '"><span class="sr-only">' + (isCreator ? 'Akses Views ' + username + ' wajib aktif' : 'Akses Views ' + username) + '</span></label>';
                rows += '</div></td>';
                rows += '</tr>';
            });
            body.html(rows);
            renderPerpindahanPasienPagination(totalItems, totalPages);
        }

        function loadPerpindahanPasienUsers() {
            var body = $('#perpindahanPasienUsersBody');
            body.html('<tr><td colspan="3" class="text-center text-muted py-4"><i class="icon-spinner2 spinner mr-1"></i> Memuat user...</td></tr>');

            $.ajax({
                url: '<?= base_url('spt/get_users'); ?>',
                type: 'GET',
                dataType: 'json'
            }).done(function(response) {
                if (!response.success || !Array.isArray(response.users) || response.users.length === 0) {
                    perpindahanPasienUsers = [];
                    body.html('<tr><td colspan="3" class="text-center text-muted py-4">Belum ada user aktif.</td></tr>');
                    updatePerpindahanPasienSaveButton();
                    return;
                }
                perpindahanPasienUsers = response.users;
                perpindahanPasienCurrentPage = 1;
                renderPerpindahanPasienUsers();
                updatePerpindahanPasienSaveButton();
            }).fail(function(xhr) {
                var message = (xhr.responseJSON && xhr.responseJSON.message) || 'Daftar user gagal dimuat.';
                body.html('<tr><td colspan="3" class="text-center text-danger py-4">' + escapeHtml(message) + '</td></tr>');
            });
        }

        function loadPerpindahanPasienViewAccess() {
            var idSpt = Number($('#perpindahanPasienSptId').val() || 0);
            if (!idSpt) {
                return;
            }

            $.ajax({
                url: '<?= base_url('spt/view_access'); ?>',
                type: 'GET',
                dataType: 'json',
                data: { id_spt: idSpt }
            }).done(function(response) {
                if (!response.success || !Array.isArray(response.user_ids)) {
                    return;
                }
                perpindahanPasienSelectedAccess = {};
                response.user_ids.forEach(function(userId) {
                    perpindahanPasienSelectedAccess[String(userId)] = true;
                });
                renderPerpindahanPasienUsers();
                updatePerpindahanPasienSaveButton();
            });
        }

        $('#perpindahanPasienRoleFilter, #perpindahanPasienSearch').on('change keyup', function() {
            perpindahanPasienCurrentPage = 1;
            renderPerpindahanPasienUsers();
        });

        $('#perpindahanPasienPaginationLinks').on('click', '.spt-transfer-page', function() {
            var button = $(this);
            if (button.closest('.page-item').hasClass('disabled') || button.closest('.page-item').hasClass('active')) {
                return;
            }
            perpindahanPasienCurrentPage = Number(button.data('page')) || 1;
            renderPerpindahanPasienUsers();
        });

        $('#perpindahanPasienUsersBody').on('change', '.spt-transfer-view-access', function() {
            var userId = String($(this).data('user-id') || '');
            if (userId) {
                perpindahanPasienSelectedAccess[userId] = $(this).prop('checked');
                updatePerpindahanPasienSaveButton();
            }
        });

        $('#btnSavePerpindahanPasien').on('click', function() {
            var button = $(this);
            var idSpt = Number($('#perpindahanPasienSptId').val() || 0);
            var userIds = Object.keys(perpindahanPasienSelectedAccess).filter(function(userId) {
                return perpindahanPasienSelectedAccess[userId] === true;
            });
            if (!idSpt) {
                updatePerpindahanPasienSaveButton();
                return;
            }

            button.prop('disabled', true).addClass('disabled').html('<i class="icon-spinner2 spinner mr-1"></i> Menyimpan...');
            $.ajax({
                url: '<?= base_url('spt/save_view_access'); ?>',
                type: 'POST',
                dataType: 'json',
                data: { id_spt: idSpt, user_ids: userIds }
            }).done(function(response) {
                if (!response.success) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: response.message || 'Akses lihat SPT gagal disimpan.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
                    return;
                }
                perpindahanPasienSelectedAccess = {};
                (response.active_user_ids || []).forEach(function(userId) {
                    perpindahanPasienSelectedAccess[String(userId)] = true;
                });
                renderPerpindahanPasienUsers();
                Swal.fire({ icon: 'success', title: 'Berhasil', text: response.message || 'Akses lihat SPT berhasil disimpan.', showConfirmButton: false, timer: 1500, customClass: { icon: 'spt-swal-icon' } });
            }).fail(function(xhr) {
                var response = xhr.responseJSON || {};
                Swal.fire({ icon: 'error', title: 'Gagal', text: response.message || 'Akses lihat SPT gagal disimpan.', confirmButtonText: 'Tutup', customClass: { icon: 'spt-swal-icon' } });
            }).always(function() {
                button.removeClass('disabled').html('<i class="icon-floppy-disk mr-1"></i> Simpan Akses');
                updatePerpindahanPasienSaveButton();
            });
        });

        $('#modalPerpindahanPasien').on('hidden.bs.modal', function() {
            $('#perpindahanPasienSptId').val('');
            $('#perpindahanPasienCreatedBy').val('');
            $('#perpindahanPasienName').text('-');
            $('#perpindahanPasienRoleFilter').val('');
            $('#perpindahanPasienSearch').val('');
            perpindahanPasienUsers = [];
            perpindahanPasienSelectedAccess = {};
            perpindahanPasienCurrentPage = 1;
            updatePerpindahanPasienSaveButton();
            $('#perpindahanPasienPagination').attr('style', 'display: none !important;');
            $('#perpindahanPasienPaginationInfo').text('');
            $('#perpindahanPasienPaginationLinks').empty();
            $('#tablePerpindahanPasien input[type="checkbox"]').prop('checked', false);
        });

    });
</script>
