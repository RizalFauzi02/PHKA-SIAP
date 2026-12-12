<div class="page-header page-header-light">
    <div class="page-header-content header-elements-md-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-megaphone mr-2"></i> <span class="font-weight-semibold"><?= html_escape($title); ?></span></h4>
        </div>
        <h5>Layanan Pengaduan SIAP-PHKA Hubungi : <br><a href="https://wa.link/4ia9bz" target="_blank">Divisi Mutu PHKA</a></h5>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('.announcement-role-select').each(function() {
            var select = $(this);
            var options = {
                width: '100%',
                allowClear: true,
                placeholder: 'Pilih Role Penerima'
            };

            var modal = select.closest('.modal');
            if (modal.length) {
                options.dropdownParent = modal;
            }

            select.select2(options);
        });
    });
</script>

<div class="content">
    <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= html_escape($this->session->flashdata('success')); ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
    <?php endif; ?>

    <?php $announcementRoles = $announcementRoles ?? []; ?>
    <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $this->session->flashdata('error'); ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Buat Pengumuman</h5></div>
                <div class="card-body">
                    <form action="<?= base_url('users/superadmin/announcement_store'); ?>" method="post">
                        <div class="form-group">
                            <label>Judul</label>
                            <input type="text" name="title" class="form-control" maxlength="150" required>
                        </div>
                        <div class="form-group">
                            <label>Pengirim</label>
                            <input type="text" name="sender" class="form-control" maxlength="150" required>
                        </div>
                        <div class="form-group">
                            <label>Isi Pengumuman</label>
                            <textarea name="message" class="form-control announcement-editor" rows="5" required></textarea>
                        </div>
                        <div class="form-group">
                            <label>Role Penerima</label>
                            <select name="target_roles[]" class="form-control select-search announcement-role-select" multiple required data-placeholder="Pilih Role Penerima">
                                <?php foreach ($announcementRoles as $roleId => $roleName): ?>
                                    <option value="<?= (int) $roleId; ?>"><?= html_escape($roleId . ' - ' . $roleName); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Tekan Ctrl atau Command untuk memilih lebih dari satu role.</small>
                        </div>
                        <div class="form-group">
                            <label>Mulai Tampil</label>
                            <input type="datetime-local" name="starts_at" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Kedaluwarsa</label>
                            <input type="datetime-local" name="expires_at" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Pengumuman</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Daftar Pengumuman</h5></div>
                <div class="table-responsive">
                    <?php $announcementTimezone = new DateTimeZone('Asia/Jakarta'); $announcementNow = new DateTimeImmutable('now', $announcementTimezone); ?>
                    <table id="announcementTable" class="table table-striped">
                        <thead><tr><th>Pengumuman</th><th>Pengirim</th><th>Periode</th><th>Masa</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                        <?php foreach ($announcements as $announcement): ?>
                            <?php $selectedRoles = array_map('intval', array_filter(explode(',', (string) ($announcement['target_roles'] ?? '')))); ?>
                            <?php
                                $announcementStartsAt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $announcement['starts_at'], $announcementTimezone);
                                $announcementExpiresAt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $announcement['expires_at'], $announcementTimezone);
                                if ($announcementStartsAt && $announcementNow < $announcementStartsAt) {
                                    $announcementPeriodBadge = '<span class="badge badge-warning">Belum Mulai</span>';
                                } elseif ($announcementExpiresAt && $announcementNow > $announcementExpiresAt) {
                                    $announcementPeriodBadge = '<span class="badge badge-danger">Expired</span>';
                                } else {
                                    $announcementPeriodBadge = '<span class="badge badge-success">Berjalan</span>';
                                }
                            ?>
                            <tr>
                                <td><strong><?= html_escape($announcement['title']); ?></strong><br><div class="announcement-preview"><?= $announcement['message']; ?></div><small class="text-muted">Penerima: <?= html_escape(implode(', ', array_map(function ($roleId) use ($announcementRoles) { return $roleId . ' - ' . ($announcementRoles[$roleId] ?? 'Tidak diketahui'); }, $selectedRoles))); ?></small></td>
                                <td><?= html_escape($announcement['sender_display'] ?? $announcement['creator_username'] ?? '-'); ?><br><small class="text-muted">@<?= html_escape($announcement['creator_username'] ?? '-'); ?></small></td>
                                <td><small><?= html_escape($announcement['starts_at']); ?><br>s/d<br><?= html_escape($announcement['expires_at']); ?></small></td>
                                <td><?= $announcementPeriodBadge; ?></td>
                                <td><?= (int) $announcement['is_active'] === 1 ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-secondary">Nonaktif</span>'; ?></td>
                                <td class="text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editAnnouncement<?= (int) $announcement['id_announcement']; ?>">Edit</button>
                                    <form action="<?= base_url('users/superadmin/announcement_toggle'); ?>" method="post" class="d-inline">
                                        <input type="hidden" name="id_announcement" value="<?= (int) $announcement['id_announcement']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-warning">Aktif/Nonaktif</button>
                                    </form>
                                    <form action="<?= base_url('users/superadmin/announcement_delete'); ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus pengumuman ini?');">
                                        <input type="hidden" name="id_announcement" value="<?= (int) $announcement['id_announcement']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                            <div class="modal fade" id="editAnnouncement<?= (int) $announcement['id_announcement']; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form action="<?= base_url('users/superadmin/announcement_update'); ?>" method="post">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Edit Pengumuman</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="id_announcement" value="<?= (int) $announcement['id_announcement']; ?>">
                                                <div class="form-group"><label>Judul</label><input type="text" name="title" class="form-control" maxlength="150" value="<?= html_escape($announcement['title']); ?>" required></div>
                                                <div class="form-group"><label>Pengirim</label><input type="text" name="sender" class="form-control" maxlength="150" value="<?= html_escape($announcement['sender'] ?? $announcement['creator_username'] ?? ''); ?>" required></div>
                                                <div class="form-group"><label>Isi Pengumuman</label><textarea name="message" class="form-control announcement-editor" rows="5" required><?= html_escape($announcement['message']); ?></textarea></div>
                                                <div class="form-group"><label>Role Penerima</label><select name="target_roles[]" class="form-control select-search announcement-role-select" multiple required data-placeholder="Pilih Role Penerima"><?php foreach ($announcementRoles as $roleId => $roleName): ?><option value="<?= (int) $roleId; ?>" <?= in_array((int) $roleId, $selectedRoles, true) ? 'selected' : ''; ?>><?= html_escape($roleId . ' - ' . $roleName); ?></option><?php endforeach; ?></select></div>
                                                <div class="form-group"><label>Mulai Tampil</label><input type="datetime-local" name="starts_at" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($announcement['starts_at'])); ?>" required></div>
                                                <div class="form-group"><label>Kedaluwarsa</label><input type="datetime-local" name="expires_at" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($announcement['expires_at'])); ?>" required></div>
                                            </div>
                                            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan Perubahan</button></div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($announcements)): ?><tr><td colspan="6" class="text-center text-muted">Belum ada pengumuman.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/app-assets/Bootstrap 4/Template/global_assets/js/plugins/editors/summernote/summernote.min.js'); ?>"></script>
<script src="<?= base_url('assets/app-assets/Bootstrap 4/Template/global_assets/js/plugins/editors/summernote/lang/summernote-id-ID.js'); ?>"></script>
<script>
    $(document).ready(function() {
        $('#announcementTable').DataTable({
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                infoEmpty: 'Tidak ada data',
                zeroRecords: 'Data tidak ditemukan',
                paginate: {
                    first: 'Pertama',
                    last: 'Terakhir',
                    next: 'Berikutnya',
                    previous: 'Sebelumnya'
                }
            },
            order: [[2, 'desc']],
            columnDefs: [
                { targets: [5], orderable: false, searchable: false }
            ]
        });

        $('.announcement-editor').summernote({
            height: 220,
            minHeight: 160,
            lang: 'id-ID',
            toolbar: [
                ['style', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link']],
                ['misc', ['undo', 'redo']]
            ],
            callbacks: {
                onImageUpload: function() {
                    return false;
                }
            }
        });
    });
</script>
