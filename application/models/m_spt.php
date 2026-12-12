<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class M_spt extends CI_Model
{
    private function currentSptDateTime()
    {
        return date('Y-m-d H:i:s');
    }

    private function sptNow()
    {
        return $this->currentSptDateTime();
    }

    public function cleanupOldSpt($cutoff, $completedCutoff, $batchSize = 50)
    {
        $batchSize = max(1, (int) $batchSize);
        $candidates = $this->db
            ->group_start()
                ->where('created_at <', $cutoff)
                ->or_group_start()
                    ->where('status_biaya', 'Selesai')
                    ->where('status_follow_up', 1)
                    ->where('status_acc', 1)
                    ->where('created_at <', $completedCutoff)
                ->group_end()
            ->group_end()
            ->order_by('id_spt', 'ASC')
            ->get('inp_spt')
            ->result_array();

        if (empty($candidates)) {
            return [
                'success' => true,
                'has_more' => false,
                'spt_ids' => [],
                'file_paths' => []
            ];
        }

        $historyRows = $this->db->get('spt_edit_history')->result_array();
        $historyGraph = [];
        foreach ($historyRows as $historyRow) {
            $oldId = (int) ($historyRow['old_spt_id'] ?? 0);
            $newId = (int) ($historyRow['new_spt_id'] ?? 0);
            if ($oldId < 1 || $newId < 1) {
                continue;
            }
            $historyGraph[$oldId][] = $newId;
            $historyGraph[$newId][] = $oldId;
        }

        $components = [];
        $componentBySptId = [];
        foreach ($candidates as $candidate) {
            $candidateId = (int) ($candidate['id_spt'] ?? 0);
            if ($candidateId < 1 || isset($componentBySptId[$candidateId])) {
                continue;
            }

            $componentIds = [];
            $stack = [$candidateId];
            while (!empty($stack)) {
                $currentId = (int) array_pop($stack);
                if ($currentId < 1 || isset($componentIds[$currentId])) {
                    continue;
                }
                $componentIds[$currentId] = true;
                foreach (($historyGraph[$currentId] ?? []) as $linkedId) {
                    if (!isset($componentIds[(int) $linkedId])) {
                        $stack[] = (int) $linkedId;
                    }
                }
            }

            $componentIds = array_keys($componentIds);
            sort($componentIds, SORT_NUMERIC);
            $componentKey = implode(',', $componentIds);
            $components[$componentKey] = $componentIds;
            foreach ($componentIds as $componentId) {
                $componentBySptId[(int) $componentId] = $componentKey;
            }
        }

        if (empty($components)) {
            return [
                'success' => true,
                'has_more' => false,
                'spt_ids' => [],
                'file_paths' => []
            ];
        }

        $allComponentIds = [];
        foreach ($components as $componentIds) {
            $allComponentIds = array_merge($allComponentIds, $componentIds);
        }
        $allComponentIds = array_values(array_unique(array_map('intval', $allComponentIds)));

        $sptRows = $this->db
            ->where_in('id_spt', $allComponentIds)
            ->get('inp_spt')
            ->result_array();
        $sptRowsById = array_column($sptRows, null, 'id_spt');

        $activityRows = [];
        foreach (['spt_detail', 'spt_dokumen', 'spt_catatan', 'spt_notifications', 'spt_view_access', 'spt_edit_access'] as $table) {
            $activityRows[$table] = $this->db
                ->where_in('id_spt', $allComponentIds)
                ->get($table)
                ->result_array();
        }

        $historyBySptId = [];
        foreach ($historyRows as $historyRow) {
            $oldId = (int) ($historyRow['old_spt_id'] ?? 0);
            $newId = (int) ($historyRow['new_spt_id'] ?? 0);
            foreach ([$oldId, $newId] as $historySptId) {
                if ($historySptId > 0) {
                    $historyBySptId[$historySptId][] = $historyRow;
                }
            }
        }

        $activityTimestamp = static function (array $row) {
            $latest = 0;
            foreach ([
                'created_at',
                'updated_at',
                'follow_up_at',
                'acc_at',
                'biaya_diisi_at',
                'pdf_generated_at',
                'granted_at',
                'revoked_at',
                'used_at',
                'read_at'
            ] as $field) {
                if (empty($row[$field])) {
                    continue;
                }
                $timestamp = strtotime((string) $row[$field]);
                if ($timestamp !== false) {
                    $latest = max($latest, $timestamp);
                }
            }
            return $latest;
        };

        $activityBySptId = [];
        foreach ($sptRows as $sptRow) {
            $sptId = (int) ($sptRow['id_spt'] ?? 0);
            $activityBySptId[$sptId] = $activityTimestamp($sptRow);
        }
        foreach ($activityRows as $rows) {
            foreach ($rows as $row) {
                $sptId = (int) ($row['id_spt'] ?? 0);
                if ($sptId > 0) {
                    $activityBySptId[$sptId] = max($activityBySptId[$sptId] ?? 0, $activityTimestamp($row));
                }
            }
        }
        foreach ($historyBySptId as $sptId => $rows) {
            foreach ($rows as $row) {
                $activityBySptId[(int) $sptId] = max($activityBySptId[(int) $sptId] ?? 0, $activityTimestamp($row));
            }
        }

        $eligibleComponents = [];
        foreach ($components as $componentKey => $componentIds) {
            $isOlderThan90Days = false;
            $isCompletedAndInactive = false;
            $latestActivity = 0;
            foreach ($componentIds as $componentId) {
                $sptRow = $sptRowsById[(int) $componentId] ?? [];
                $createdAt = strtotime((string) ($sptRow['created_at'] ?? ''));
                if ($createdAt !== false && $createdAt < strtotime($cutoff)) {
                    $isOlderThan90Days = true;
                }
                $latestActivity = max($latestActivity, $activityBySptId[(int) $componentId] ?? 0);
            }

            foreach ($componentIds as $componentId) {
                $sptRow = $sptRowsById[(int) $componentId] ?? [];
                if (($sptRow['status_biaya'] ?? '') === 'Selesai'
                    && (int) ($sptRow['status_follow_up'] ?? 0) === 1
                    && (int) ($sptRow['status_acc'] ?? 0) === 1
                    && $latestActivity > 0
                    && $latestActivity < strtotime($completedCutoff)) {
                    $isCompletedAndInactive = true;
                    break;
                }
            }

            if ($isOlderThan90Days || $isCompletedAndInactive) {
                $eligibleComponents[$componentKey] = $componentIds;
            }
        }

        $hasMore = count($eligibleComponents) > $batchSize;
        $eligibleComponents = array_slice($eligibleComponents, 0, $batchSize, true);
        $sptIds = [];
        foreach ($eligibleComponents as $componentIds) {
            $sptIds = array_merge($sptIds, $componentIds);
        }
        $sptIds = array_values(array_unique(array_map('intval', $sptIds)));
        if (empty($sptIds)) {
            return [
                'success' => true,
                'has_more' => false,
                'spt_ids' => [],
                'file_paths' => []
            ];
        }

        $filePaths = [];
        foreach ($sptRows as $sptRow) {
            if (in_array((int) ($sptRow['id_spt'] ?? 0), $sptIds, true)) {
                $filePath = trim((string) ($sptRow['file_path'] ?? ''));
                if ($filePath !== '') {
                    $filePaths[] = $filePath;
                }
            }
        }
        foreach ($activityRows['spt_dokumen'] as $document) {
            if (in_array((int) ($document['id_spt'] ?? 0), $sptIds, true)) {
                $filePath = trim((string) ($document['file_path'] ?? ''));
                if ($filePath !== '') {
                    $filePaths[] = $filePath;
                }
            }
        }
        $filePaths = array_values(array_unique($filePaths));

        $this->db->trans_begin();

        foreach (['spt_notifications', 'spt_view_access', 'spt_edit_access', 'spt_catatan', 'spt_detail', 'spt_dokumen', 'inp_spt'] as $table) {
            $this->db->where_in('id_spt', $sptIds)->delete($table);
        }
        $this->db
            ->group_start()
                ->where_in('old_spt_id', $sptIds)
                ->or_where_in('new_spt_id', $sptIds)
            ->group_end()
            ->delete('spt_edit_history');

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return [
                'success' => false,
                'has_more' => true,
                'spt_ids' => [],
                'file_paths' => []
            ];
        }

        $this->db->trans_commit();

        return [
            'success' => true,
            'has_more' => $hasMore,
            'spt_ids' => $sptIds,
            'file_paths' => $filePaths
        ];
    }

    public function getAll($createdBy = null, $role = null)
    {
        $query = $this->db
            ->select('inp_spt.*, m_pasien.nama_pasien, m_pasien.tanggal_lahir, tbl_user.username AS dibuat_oleh, seh.old_spt_id, seh.edit_status, seh.edit_type')
            ->from('inp_spt')
            ->join('m_pasien', 'm_pasien.id_pasien = inp_spt.id_pasien', 'left')
            ->join('tbl_user', 'tbl_user.id_user = inp_spt.created_by', 'left')
            ->join('spt_edit_history seh', 'seh.new_spt_id = inp_spt.id_spt', 'left')
            ->where('inp_spt.NA', 'N');

        if ($createdBy !== null) {
            if (in_array((int) $role, [3, 4], true)) {
                $query->group_start()
                    ->where('inp_spt.created_by', (int) $createdBy)
                    ->or_where("EXISTS (
                        SELECT 1 FROM spt_view_access sva
                        WHERE sva.id_spt = inp_spt.id_spt
                          AND sva.user_id = " . (int) $createdBy . "
                          AND sva.status = 'active'
                    )", null, false)
                    ->group_end();
            } else {
                $query->where('inp_spt.created_by', (int) $createdBy);
            }
        }

        if ((int) $role === 3) {
            $query->group_start()
                ->where('seh.edit_status IS NULL', null, false)
                ->or_where('seh.edit_status !=', 'pending')
                ->or_where("EXISTS (
                    SELECT 1 FROM spt_view_access sva_pending
                    WHERE sva_pending.id_spt = inp_spt.id_spt
                      AND sva_pending.user_id = " . (int) $createdBy . "
                      AND sva_pending.status = 'active'
                )", null, false)
                ->group_end();
        }

        if (in_array((int) $role, [1, 2, 5], true)) {
            $query->where('inp_spt.status_spt !=', 'Draft');
        }

        return $query
            ->order_by('inp_spt.created_at', 'DESC')
            ->get()
            ->result_array();
    }

    public function getActiveUsers()
    {
        return $this->db
            ->select('id_user, username, is_role')
            ->where_not_in('is_role', [2])
            ->where('is_active', 1)
            ->order_by('username', 'ASC')
            ->get('tbl_user')
            ->result_array();
    }

    public function getActiveViewAccessSptIds($userId)
    {
        return array_map('intval', array_column(
            $this->db
                ->select('id_spt')
                ->where('user_id', (int) $userId)
                ->where('status', 'active')
                ->get('spt_view_access')
                ->result_array(),
            'id_spt'
        ));
    }

    public function hasActiveViewAccess($idSpt, $userId)
    {
        return (bool) $this->db
            ->where('id_spt', (int) $idSpt)
            ->where('user_id', (int) $userId)
            ->where('status', 'active')
            ->count_all_results('spt_view_access');
    }

    public function getActiveViewAccessBySptIds(array $sptIds, $userId)
    {
        if (empty($sptIds) || (int) $userId < 1) {
            return [];
        }

        return $this->db
            ->select('id_spt, user_id')
            ->where_in('id_spt', array_map('intval', $sptIds))
            ->where('user_id', (int) $userId)
            ->where('status', 'active')
            ->get('spt_view_access')
            ->result_array();
    }

    public function getActiveViewAccessUserIds($idSpt)
    {
        return array_map('intval', array_column(
            $this->db
                ->select('user_id')
                ->where('id_spt', (int) $idSpt)
                ->where('status', 'active')
                ->get('spt_view_access')
                ->result_array(),
            'user_id'
        ));
    }

    public function getActiveViewAccessUsernames($idSpt, $excludeUserId = 0)
    {
        $query = $this->db
            ->select('tbl_user.username')
            ->from('spt_view_access')
            ->join('tbl_user', 'tbl_user.id_user = spt_view_access.user_id', 'inner')
            ->where('spt_view_access.id_spt', (int) $idSpt)
            ->where('spt_view_access.status', 'active')
            ->where('tbl_user.is_active', 1);

        if ((int) $excludeUserId > 0) {
            $query->where('spt_view_access.user_id !=', (int) $excludeUserId);
        }

        return array_values(array_filter(array_map(static function ($row) {
            return trim((string) ($row['username'] ?? ''));
        }, $query->order_by('tbl_user.username', 'ASC')->get()->result_array())));
    }

    public function getEligibleViewUsers(array $userIds)
    {
        if (empty($userIds)) {
            return [];
        }

        return $this->db
            ->select('id_user, username, is_role')
            ->where_in('id_user', array_map('intval', $userIds))
            ->where('is_active', 1)
            ->where_not_in('is_role', [2])
            ->get('tbl_user')
            ->result_array();
    }

    public function syncViewAccess($idSpt, $adminId, array $userIds, $ownerId)
    {
        $desired = array_values(array_unique(array_filter(array_map('intval', $userIds), static function ($id) use ($ownerId) {
            return $id > 0 && $id !== (int) $ownerId;
        })));
        $existingRows = $this->db
            ->where('id_spt', (int) $idSpt)
            ->get('spt_view_access')
            ->result_array();
        $existingByUser = [];
        foreach ($existingRows as $row) {
            $existingByUser[(int) $row['user_id']] = $row;
        }

        $this->db->trans_begin();
        $now = $this->sptNow();
        $newlyGranted = [];

        foreach ($desired as $userId) {
            $existing = $existingByUser[$userId] ?? null;
            if ($existing && ($existing['status'] ?? '') === 'active') {
                continue;
            }

            if ($existing) {
                $updated = $this->db
                    ->where('id_akses_view', (int) $existing['id_akses_view'])
                    ->update('spt_view_access', [
                        'granted_by' => (int) $adminId,
                        'status' => 'active',
                        'granted_at' => $now,
                        'revoked_at' => null,
                        'updated_at' => $now
                    ]);
            } else {
                $updated = $this->db->insert('spt_view_access', [
                    'id_spt' => (int) $idSpt,
                    'user_id' => $userId,
                    'granted_by' => (int) $adminId,
                    'status' => 'active',
                    'granted_at' => $now,
                    'updated_at' => $now
                ]);
            }

            if (!$updated) {
                $this->db->trans_rollback();
                return ['success' => false, 'message' => 'Akses lihat SPT gagal disimpan.'];
            }
            $newlyGranted[] = $userId;
        }

        foreach ($existingRows as $row) {
            $userId = (int) $row['user_id'];
            if (($row['status'] ?? '') === 'active' && !in_array($userId, $desired, true)) {
                if (!$this->db->where('id_akses_view', (int) $row['id_akses_view'])->update('spt_view_access', [
                    'status' => 'revoked',
                    'revoked_at' => $now,
                    'updated_at' => $now
                ])) {
                    $this->db->trans_rollback();
                    return ['success' => false, 'message' => 'Akses lihat SPT gagal dicabut.'];
                }
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Perubahan akses lihat SPT gagal disimpan.'];
        }
        $this->db->trans_commit();

        return [
            'success' => true,
            'newly_granted' => $newlyGranted,
            'active_user_ids' => $desired,
            'message' => 'Akses lihat SPT berhasil disimpan.'
        ];
    }

    public function getPendingEditSources($createdBy = null)
    {
        $query = $this->db
            ->select('inp_spt.*, m_pasien.nama_pasien, m_pasien.tanggal_lahir, tbl_user.username AS dibuat_oleh, seh.new_spt_id, seh.edit_status')
            ->from('inp_spt')
            ->join('spt_edit_history seh', 'seh.old_spt_id = inp_spt.id_spt', 'inner')
            ->join('m_pasien', 'm_pasien.id_pasien = inp_spt.id_pasien', 'left')
            ->join('tbl_user', 'tbl_user.id_user = inp_spt.created_by', 'left')
            ->where('inp_spt.NA', 'Y')
            ->where('seh.edit_status', 'pending');

        if ($createdBy !== null) {
            $query->where('inp_spt.created_by', (int) $createdBy);
        }

        return $query
            ->order_by('inp_spt.created_at', 'DESC')
            ->get()
            ->result_array();
    }

    public function getEditHistory($createdBy = null, $includePending = true, $role = null)
    {
        // A revision is a linked list: old_spt_id -> new_spt_id. Only the
        // terminal node is shown so several revisions do not create several
        // rows for the same SPT.
        $historyRows = $this->db
            ->select('seh.old_spt_id, seh.new_spt_id, seh.edited_by, seh.created_at AS edited_at, seh.edit_status, seh.edit_type, editor.username AS edited_by_username')
            ->from('spt_edit_history seh')
            ->join('tbl_user editor', 'editor.id_user = seh.edited_by', 'left')
            ->order_by('seh.created_at', 'ASC')
            ->order_by('seh.id_edit_history', 'ASC')
            ->get()
            ->result_array();

        if (empty($historyRows)) {
            return [];
        }

        $oldIds = [];
        $edgesByNewId = [];
        $revisionCounts = [];
        $costRevisionCounts = [];
        $patientRevisionCounts = [];
        foreach ($historyRows as $historyRow) {
            $oldId = (int) $historyRow['old_spt_id'];
            $newId = (int) $historyRow['new_spt_id'];
            $oldIds[$oldId] = true;
            $edgesByNewId[$newId] = $historyRow;

            $rootId = $oldId;
            while (isset($edgesByNewId[$rootId])) {
                $rootId = (int) $edgesByNewId[$rootId]['old_spt_id'];
            }
            $revisionCounts[$rootId] = ($revisionCounts[$rootId] ?? 0) + 1;
            if (($historyRow['edit_type'] ?? '') === 'biaya') {
                $costRevisionCounts[$rootId] = ($costRevisionCounts[$rootId] ?? 0) + 1;
            }
            if (($historyRow['edit_type'] ?? '') === 'data_pasien') {
                $patientRevisionCounts[$rootId] = ($patientRevisionCounts[$rootId] ?? 0) + 1;
            }
        }

        $terminalIds = [];
        foreach ($historyRows as $historyRow) {
            $newId = (int) $historyRow['new_spt_id'];
            if (!isset($oldIds[$newId])) {
                if (!$includePending && ($historyRow['edit_status'] ?? '') === 'pending') {
                    continue;
                }
                $terminalIds[] = $newId;
            }
        }

        if (empty($terminalIds)) {
            return [];
        }

        $query = $this->db
            ->select('inp_spt.*, m_pasien.nama_pasien, m_pasien.tanggal_lahir, tbl_user.username AS dibuat_oleh')
            ->from('inp_spt')
            ->join('m_pasien', 'm_pasien.id_pasien = inp_spt.id_pasien', 'left')
            ->join('tbl_user', 'tbl_user.id_user = inp_spt.created_by', 'left')
            ->where_in('inp_spt.id_spt', array_values(array_unique($terminalIds)))
            ->where('inp_spt.NA', 'N');

        if ($createdBy !== null) {
            $query->where('inp_spt.created_by', (int) $createdBy);
        }

        $rows = $query
            ->order_by('inp_spt.created_at', 'DESC')
            ->order_by('inp_spt.id_spt', 'DESC')
            ->get()
            ->result_array();

        $sourceIds = array_values(array_unique(array_map(static function ($historyRow) {
            return (int) $historyRow['old_spt_id'];
        }, $historyRows)));
        $sourceRows = [];
        if (!empty($sourceIds)) {
            $sourceRows = $this->db
                ->select('id_spt, status_spt, status_biaya')
                ->where_in('id_spt', $sourceIds)
                ->get('inp_spt')
                ->result_array();
            $sourceRows = array_column($sourceRows, null, 'id_spt');
        }

        foreach ($rows as &$row) {
            $newId = (int) $row['id_spt'];
            $edge = $edgesByNewId[$newId] ?? [];
            $source = $sourceRows[(int) ($edge['old_spt_id'] ?? 0)] ?? [];
            $rootId = (int) ($edge['old_spt_id'] ?? $newId);
            while (isset($edgesByNewId[$rootId])) {
                $rootId = (int) $edgesByNewId[$rootId]['old_spt_id'];
            }

            // Older revision rows were created with the default Draft status.
            // For history display, inherit the source status so the revision
            // is not hidden or mislabeled as an ordinary draft.
            if (($row['status_spt'] ?? '') === 'Draft' && ($source['status_spt'] ?? '') !== '') {
                $row['status_spt'] = $source['status_spt'];
            }
            if (($row['status_biaya'] ?? '') !== 'Selesai' && ($source['status_biaya'] ?? '') === 'Selesai') {
                $row['status_biaya'] = 'Selesai';
            }

            $row['old_spt_id'] = $rootId;
            // Keep the immediate predecessor so the history row can show the
            // PDF that existed directly before the latest revision.
            $row['previous_spt_id'] = (int) ($edge['old_spt_id'] ?? 0);
            $row['new_spt_id'] = $newId;
            $row['edited_by'] = (int) ($edge['edited_by'] ?? 0);
            $row['edited_by_username'] = $edge['edited_by_username'] ?? '';
            $row['edited_at'] = $edge['edited_at'] ?? null;
            $row['edit_status'] = $edge['edit_status'] ?? 'completed';
            $row['edit_type'] = $edge['edit_type'] ?? 'dokumen';
            $row['revision_count'] = (int) ($revisionCounts[$rootId] ?? 1);
            $row['cost_revision_count'] = (int) ($costRevisionCounts[$rootId] ?? 0);
            $row['patient_revision_count'] = (int) ($patientRevisionCounts[$rootId] ?? 0);
        }
        unset($row);

        return $rows;
    }

    public function getCostRevisionHistory($idSpt)
    {
        $idSpt = (int) $idSpt;
        if ($idSpt < 1) {
            return [];
        }

        $historyRows = $this->db
            ->select('old_spt_id, new_spt_id, created_at, edit_type, edit_status')
            ->where('edit_status', 'completed')
            ->order_by('created_at', 'ASC')
            ->order_by('id_edit_history', 'ASC')
            ->get('spt_edit_history')
            ->result_array();

        if (empty($historyRows)) {
            return [];
        }

        $historyByNewId = [];
        $historyByOldId = [];
        foreach ($historyRows as $historyRow) {
            $oldId = (int) $historyRow['old_spt_id'];
            $newId = (int) $historyRow['new_spt_id'];
            $historyByNewId[$newId] = $historyRow;
            $historyByOldId[$oldId] = $historyRow;
        }

        // Resolve the root of the selected terminal SPT, then walk forward so
        // document edits between two cost edits do not hide older cost names.
        $rootId = $idSpt;
        $visited = [];
        while (isset($historyByNewId[$rootId]) && !isset($visited[$rootId])) {
            $visited[$rootId] = true;
            $rootId = (int) $historyByNewId[$rootId]['old_spt_id'];
        }

        $chain = [];
        $currentId = $rootId;
        $visited = [];
        while (isset($historyByOldId[$currentId]) && !isset($visited[$currentId])) {
            $visited[$currentId] = true;
            $historyRow = $historyByOldId[$currentId];
            $chain[] = $historyRow;
            $currentId = (int) $historyRow['new_spt_id'];
        }

        $costHistory = array_values(array_filter($chain, static function ($historyRow) {
            return ($historyRow['edit_type'] ?? '') === 'biaya';
        }));
        if (empty($costHistory)) {
            return [];
        }

        // Tampilkan revisi terbaru terlebih dahulu pada modal histori.
        $costHistory = array_reverse($costHistory);

        $revisionIds = [];
        foreach ($costHistory as $historyRow) {
            $revisionIds[] = (int) $historyRow['old_spt_id'];
            $revisionIds[] = (int) $historyRow['new_spt_id'];
        }
        $revisionIds = array_values(array_unique(array_filter($revisionIds)));
        $revisionRows = $this->db
            ->select('id_spt, nama_revisi_biaya, perkiraan_biaya_total')
            ->where_in('id_spt', $revisionIds)
            ->get('inp_spt')
            ->result_array();
        $revisionNames = [];
        $revisionTotals = [];
        foreach ($revisionRows as $revisionRow) {
            $revisionId = (int) $revisionRow['id_spt'];
            $revisionNames[$revisionId] = trim((string) ($revisionRow['nama_revisi_biaya'] ?? ''));
            $revisionTotals[$revisionId] = (float) ($revisionRow['perkiraan_biaya_total'] ?? 0);
        }

        return array_map(static function ($historyRow) use ($revisionNames, $revisionTotals) {
            $oldId = (int) $historyRow['old_spt_id'];
            $newId = (int) $historyRow['new_spt_id'];
            return [
                'nama_revisi_biaya' => $revisionNames[$newId] ?? '',
                'created_at' => $historyRow['created_at'] ?? null,
                'biaya_sebelum_revisi' => $revisionTotals[$oldId] ?? 0,
                'biaya_sesudah_revisi' => $revisionTotals[$newId] ?? 0
            ];
        }, $costHistory);
    }

    public function getForExportByCreatedDate($startDate, $endDate)
    {
        return $this->db
            ->select('inp_spt.id_spt, m_pasien.nama_pasien, m_pasien.tanggal_lahir, m_pasien.jaminan, inp_spt.status_follow_up, inp_spt.follow_up_at, inp_spt.status_acc, inp_spt.acc_at, inp_spt.created_at, inp_spt.nama_pembuat, tbl_user.username AS dibuat_oleh')
            ->from('inp_spt')
            ->join('m_pasien', 'm_pasien.id_pasien = inp_spt.id_pasien', 'left')
            ->join('tbl_user', 'tbl_user.id_user = inp_spt.created_by', 'left')
            ->where('inp_spt.NA', 'N')
            ->where('inp_spt.created_at >=', $startDate . ' 00:00:00')
            ->where('inp_spt.created_at <', date('Y-m-d', strtotime($endDate . ' +1 day')) . ' 00:00:00')
            ->order_by('inp_spt.created_at', 'ASC')
            ->order_by('inp_spt.id_spt', 'ASC')
            ->get()
            ->result_array();
    }

    public function getDocumentsBySptIds(array $sptIds, $includeHistory = false)
    {
        if (empty($sptIds)) {
            return [];
        }

        $query = $this->db->where_in('id_spt', $sptIds);
        if (!$includeHistory) {
            $query->where('NA', 'N');
        }

        return $query
            ->order_by('id_dokumen', 'ASC')
            ->get('spt_dokumen')
            ->result_array();
    }

    public function getHistoryDocumentsBySptIds(array $sptIds)
    {
        if (empty($sptIds)) {
            return [];
        }

        $sptIds = array_values(array_unique(array_map('intval', $sptIds)));
        $documents = $this->getDocumentsBySptIds($sptIds, true);
        $knownPaths = [];
        foreach ($documents as $document) {
            $key = (int) ($document['id_spt'] ?? 0) . '|' . strtolower(trim((string) ($document['file_path'] ?? '')));
            $knownPaths[$key] = true;
        }

        $legacyRows = $this->db
            ->select('id_spt, file_name, file_path, file_extension, file_mime_type, file_size')
            ->where_in('id_spt', $sptIds)
            ->get('inp_spt')
            ->result_array();
        foreach ($legacyRows as $legacy) {
            $filePath = trim((string) ($legacy['file_path'] ?? ''));
            if ($filePath === '') {
                continue;
            }

            $key = (int) $legacy['id_spt'] . '|' . strtolower($filePath);
            if (isset($knownPaths[$key])) {
                continue;
            }

            $legacy['id_dokumen'] = 0;
            $legacy['NA'] = 'Y';
            $legacy['file_extension'] = trim((string) ($legacy['file_extension'] ?? ''))
                ?: strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            $documents[] = $legacy;
            $knownPaths[$key] = true;
        }

        return $documents;
    }

    public function getActiveSptById($idSpt)
    {
        return $this->db
            ->select('inp_spt.*, m_pasien.nama_pasien, m_pasien.tanggal_lahir')
            ->from('inp_spt')
            ->join('m_pasien', 'm_pasien.id_pasien = inp_spt.id_pasien', 'left')
            ->where('id_spt', (int) $idSpt)
            ->where('inp_spt.NA', 'N')
            ->get()
            ->row_array();
    }

    public function getSptDetailById($idSpt)
    {
        $spt = $this->db
            ->select('inp_spt.*, m_pasien.nama_pasien, m_pasien.tanggal_lahir, tbl_user.username AS dibuat_oleh, pengisi_biaya.username AS pengisi_biaya_user, revisi_biaya.username AS revisi_biaya_user')
            ->from('inp_spt')
            ->join('m_pasien', 'm_pasien.id_pasien = inp_spt.id_pasien', 'left')
            ->join('tbl_user', 'tbl_user.id_user = inp_spt.created_by', 'left')
            ->join('tbl_user pengisi_biaya', 'pengisi_biaya.id_user = inp_spt.biaya_diisi_by', 'left')
            ->join('tbl_user revisi_biaya', 'revisi_biaya.id_user = inp_spt.revisi_biaya_by', 'left')
            ->where('inp_spt.id_spt', (int) $idSpt)
            ->get()
            ->row_array();

        if (!$spt) {
            return null;
        }

        $spt['detail'] = $this->db
            ->select('id_detail, pemeriksaan_tindakan, indikasi, perkiraan_biaya, urutan')
            ->where('id_spt', (int) $idSpt)
            ->order_by('urutan', 'ASC')
            ->order_by('id_detail', 'ASC')
            ->get('spt_detail')
            ->result_array();

        return $spt;
    }

    public function getActiveDocumentById($idDocument)
    {
        return $this->db
            ->where('id_dokumen', (int) $idDocument)
            ->where('NA', 'N')
            ->get('spt_dokumen')
            ->row_array();
    }

    public function getDocumentById($idDocument, $idSpt = null)
    {
        $query = $this->db->where('id_dokumen', (int) $idDocument);

        if ($idSpt !== null && (int) $idSpt > 0) {
            $query->where('id_spt', (int) $idSpt);
        }

        return $query->get('spt_dokumen')->row_array();
    }

    public function upsertGeneratedPdfDocument($idSpt, $fileName, $filePath, $fileSize, $userId)
    {
        $now = $this->sptNow();
        $document = $this->db
            ->where('id_spt', (int) $idSpt)
            ->like('file_path', 'assets/app-assets/uploads/spt_pdf/', 'after')
            ->order_by('id_dokumen', 'DESC')
            ->get('spt_dokumen')
            ->row_array();

        $data = [
            'file_name' => trim((string) $fileName),
            'file_path' => trim((string) $filePath),
            'file_extension' => 'pdf',
            'file_mime_type' => 'application/pdf',
            'file_size' => (int) $fileSize,
            'NA' => 'N',
            'created_by' => (int) $userId,
            'updated_at' => $now
        ];

        if ($document) {
            return $this->db
                ->where('id_dokumen', (int) $document['id_dokumen'])
                ->update('spt_dokumen', $data);
        }

        return $this->db->insert('spt_dokumen', [
            'id_spt' => (int) $idSpt,
            'NA' => 'N',
            'file_name' => $data['file_name'],
            'file_path' => $data['file_path'],
            'file_extension' => $data['file_extension'],
            'file_mime_type' => $data['file_mime_type'],
            'file_size' => $data['file_size'],
            'created_by' => $data['created_by'],
            'created_at' => $now,
            'updated_at' => $now
        ]);
    }

    public function getActiveGeneratedPdfDocument($idSpt)
    {
        return $this->db
            ->where('id_spt', (int) $idSpt)
            ->where('NA', 'N')
            ->like('file_path', 'assets/app-assets/uploads/spt_pdf/', 'after')
            ->order_by('id_dokumen', 'DESC')
            ->get('spt_dokumen')
            ->row_array();
    }

    public function isSptPdfCodeUsed($code, $excludeSptId = 0)
    {
        $code = strtoupper(trim((string) $code));
        if (!preg_match('/^[A-Z]{5}$/', $code)) {
            return true;
        }

        $documents = $this->db
            ->select('id_spt, file_name')
            ->like('file_path', 'assets/app-assets/uploads/spt_pdf/', 'after')
            ->get('spt_dokumen')
            ->result_array();
        $pattern = '/\s-\sSPT-' . preg_quote($code, '/') . '\.pdf$/i';

        foreach ($documents as $document) {
            if ((int) ($document['id_spt'] ?? 0) === (int) $excludeSptId) {
                continue;
            }
            if (preg_match($pattern, trim((string) ($document['file_name'] ?? '')))) {
                return true;
            }
        }

        return false;
    }

    public function hasActiveDocument($idSpt)
    {
        $spt = $this->db
            ->select('file_path')
            ->where('id_spt', (int) $idSpt)
            ->where('NA', 'N')
            ->get('inp_spt')
            ->row_array();
        if ($spt && trim((string) ($spt['file_path'] ?? '')) !== '') {
            return true;
        }

        return (bool) $this->db
            ->where('id_spt', (int) $idSpt)
            ->where('NA', 'N')
            ->count_all_results('spt_dokumen');
    }

    public function archiveGeneratedPdfDocument($idDocument, $fileName, $filePath)
    {
        return $this->db
            ->where('id_dokumen', (int) $idDocument)
            ->where('NA', 'N')
            ->update('spt_dokumen', [
                'NA' => 'Y',
                'file_name' => trim((string) $fileName),
                'file_path' => trim((string) $filePath),
                'updated_at' => $this->sptNow()
            ]);
    }

    public function insertGeneratedPdfDocument($idSpt, $fileName, $filePath, $fileSize, $userId)
    {
        $now = $this->sptNow();
        return $this->db->insert('spt_dokumen', [
            'id_spt' => (int) $idSpt,
            'NA' => 'N',
            'file_name' => trim((string) $fileName),
            'file_path' => trim((string) $filePath),
            'file_extension' => 'pdf',
            'file_mime_type' => 'application/pdf',
            'file_size' => (int) $fileSize,
            'created_by' => (int) $userId,
            'created_at' => $now,
            'updated_at' => $now
        ]);
    }

    public function setPdfGeneratedAt($idSpt)
    {
        $generatedAt = $this->currentSptDateTime();
        return $this->db
            ->where('id_spt', (int) $idSpt)
            ->where('NA', 'N')
            ->update('inp_spt', [
                'pdf_generated_at' => $generatedAt,
                'updated_at' => $this->sptNow()
            ]);
    }

    public function getActiveEditAccessBySptIds(array $sptIds, $userId)
    {
        if (empty($sptIds) || (int) $userId < 1) {
            return [];
        }

        return $this->db
            ->select('sea.id_spt, sea.id_akses_edit, seh.edit_type')
            ->from('spt_edit_access sea')
            ->join('spt_edit_history seh', "seh.old_spt_id = sea.id_spt AND seh.edit_status = 'pending'", 'inner')
            ->where_in('sea.id_spt', $sptIds)
            ->where('sea.user_id', (int) $userId)
            ->where('sea.status', 'active')
            ->get()
            ->result_array();
    }

    public function getEditAccessHistoryBySptIds(array $sptIds)
    {
        if (empty($sptIds)) {
            return [];
        }

        return $this->db
            ->select('id_spt')
            ->where_in('id_spt', array_map('intval', $sptIds))
            ->group_by('id_spt')
            ->get('spt_edit_access')
            ->result_array();
    }

    public function grantEditAccess($idSpt, $adminId, $editType = 'dokumen')
    {
        $editType = in_array($editType, ['dokumen', 'data_pasien'], true) ? $editType : 'dokumen';
        $spt = $this->db
            ->where('id_spt', (int) $idSpt)
            ->where('NA', 'N')
            ->get('inp_spt')
            ->row_array();

        if (!$spt || (int) $spt['created_by'] < 1) {
            return ['success' => false, 'message' => 'Data SPT atau user pembuat tidak ditemukan.'];
        }

        $this->db->trans_begin();
        $now = $this->sptNow();

        $pending = $this->db
            ->where('old_spt_id', (int) $idSpt)
            ->where('edit_status', 'pending')
            ->get('spt_edit_history')
            ->row_array();
        if ($pending) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'SPT ini sudah memiliki akses edit yang sedang berjalan.'];
        }

        $inserted = $this->db->insert('spt_edit_access', [
            'id_spt'   => (int) $idSpt,
            'user_id'  => (int) $spt['created_by'],
            'granted_by' => (int) $adminId,
            'status'   => 'active',
            'granted_at' => $now,
            'updated_at' => $now
        ]);

        if (!$inserted) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Akses edit gagal diberikan.'];
        }

        $newSptData = $spt;
        unset($newSptData['id_spt'], $newSptData['created_at'], $newSptData['updated_at']);
        $newSptData['NA'] = 'N';
        $newSptData['created_at'] = $now;
        $newSptData['updated_at'] = $now;
        if ($editType === 'dokumen') {
            $newSptData['file_name'] = null;
            $newSptData['file_path'] = null;
            $newSptData['file_extension'] = null;
            $newSptData['file_mime_type'] = null;
            $newSptData['file_size'] = null;
        }
        $newSptData['status_follow_up'] = 0;
        $newSptData['follow_up_at'] = null;
        $newSptData['follow_up_by'] = null;
        $newSptData['nama_follow_up'] = null;
        $newSptData['status_acc'] = 0;
        $newSptData['acc_at'] = null;
        $newSptData['acc_by'] = null;
        $newSptData['nama_acc'] = null;
        $newSptData['pdf_generated_at'] = null;

        if (!$this->db->insert('inp_spt', $newSptData)) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Baris pending SPT gagal dibuat.'];
        }
        $newSptId = (int) $this->db->insert_id();

        if ($editType === 'data_pasien') {
            $activeViewAccessRows = $this->db
                ->where('id_spt', (int) $idSpt)
                ->where('status', 'active')
                ->get('spt_view_access')
                ->result_array();

            foreach ($activeViewAccessRows as $viewAccess) {
                if (!$this->db->insert('spt_view_access', [
                    'id_spt' => $newSptId,
                    'user_id' => (int) $viewAccess['user_id'],
                    'granted_by' => (int) $viewAccess['granted_by'],
                    'status' => 'active',
                    'granted_at' => $viewAccess['granted_at'],
                    'updated_at' => $now
                ])) {
                    $this->db->trans_rollback();
                    return ['success' => false, 'message' => 'Akses lihat SPT revisi gagal disalin.'];
                }
            }
        }

        if ($editType === 'data_pasien') {
            $documents = $this->db
                ->where('id_spt', (int) $idSpt)
                ->where('NA', 'N')
                ->get('spt_dokumen')
                ->result_array();
            foreach ($documents as $document) {
                unset($document['id_dokumen'], $document['id_spt'], $document['created_at'], $document['updated_at']);
                $document['id_spt'] = $newSptId;
                $document['NA'] = 'N';
                $document['created_at'] = $now;
                $document['updated_at'] = $now;
                if (!$this->db->insert('spt_dokumen', $document)) {
                    $this->db->trans_rollback();
                    return ['success' => false, 'message' => 'Dokumen SPT revisi gagal disalin.'];
                }
            }
        }

        $details = $this->db
            ->where('id_spt', (int) $idSpt)
            ->get('spt_detail')
            ->result_array();
        foreach ($details as $detail) {
            unset($detail['id_detail'], $detail['created_at'], $detail['updated_at']);
            $detail['id_spt'] = $newSptId;
            $detail['created_at'] = $now;
            $detail['updated_at'] = $now;
            if (!$this->db->insert('spt_detail', $detail)) {
                $this->db->trans_rollback();
                return ['success' => false, 'message' => 'Detail SPT revisi gagal disalin.'];
            }
        }

        if (!$this->db->where('id_spt', (int) $idSpt)->where('NA', 'N')->update('inp_spt', [
            'NA' => 'Y',
            'updated_at' => $now
        ])) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Data SPT lama gagal dipindahkan ke histori.'];
        }

        if (!$this->db->insert('spt_edit_history', [
            'old_spt_id' => (int) $idSpt,
            'new_spt_id' => $newSptId,
            'edited_by' => (int) $adminId,
            'edit_status' => 'pending',
            'edit_type' => $editType,
            'created_at' => $now,
            'used_at' => null,
            'updated_at' => $now
        ]) || $this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Histori akses edit gagal dibuat.'];
        }

        $this->db->trans_commit();

        return [
            'success' => true,
            'message' => 'Akses edit berhasil diberikan. Status SPT tetap dipertahankan.',
            'status_follow_up' => (int) $spt['status_follow_up'],
            'follow_up_at' => $spt['follow_up_at'],
            'follow_up_by' => $spt['follow_up_by'],
            'status_acc' => (int) $spt['status_acc'],
            'acc_at' => $spt['acc_at'],
            'acc_by' => $spt['acc_by'],
            'edit_access_history' => true,
            'new_spt_id' => $newSptId
        ];
    }

    public function getEditAccessOwner($idSpt, $userId)
    {
        return $this->db
            ->select('spt_edit_access.id_akses_edit, inp_spt.id_spt, inp_spt.created_by, seh.new_spt_id, seh.edit_status, seh.edit_type')
            ->from('spt_edit_access')
            ->join('inp_spt', 'inp_spt.id_spt = spt_edit_access.id_spt', 'inner')
            ->join('spt_edit_history seh', 'seh.old_spt_id = inp_spt.id_spt', 'inner')
            ->where('spt_edit_access.id_spt', (int) $idSpt)
            ->where('spt_edit_access.user_id', (int) $userId)
            ->where('spt_edit_access.status', 'active')
            ->where('inp_spt.created_by', (int) $userId)
            ->where('seh.edit_status', 'pending')
            ->order_by('spt_edit_access.id_akses_edit', 'ASC')
            ->get()
            ->row_array();
    }

    public function getEditSourceByAccess($idAccessEdit, $userId)
    {
        return $this->db
            ->select('inp_spt.*, m_pasien.nama_pasien, m_pasien.tanggal_lahir, seh.edit_type')
            ->from('spt_edit_access')
            ->join('inp_spt', 'inp_spt.id_spt = spt_edit_access.id_spt', 'inner')
            ->join('spt_edit_history seh', 'seh.old_spt_id = inp_spt.id_spt', 'inner')
            ->join('m_pasien', 'm_pasien.id_pasien = inp_spt.id_pasien', 'left')
            ->where('spt_edit_access.id_akses_edit', (int) $idAccessEdit)
            ->where('spt_edit_access.user_id', (int) $userId)
            ->where('spt_edit_access.status', 'active')
            ->where('seh.edit_status', 'pending')
            ->get()
            ->row_array();
    }

    public function consumeEditAccess($idAccessEdit, $userId)
    {
        $now = $this->currentSptDateTime();
        return $this->db
            ->where('id_akses_edit', (int) $idAccessEdit)
            ->where('user_id', (int) $userId)
            ->where('status', 'active')
            ->update('spt_edit_access', [
                'status'  => 'used',
                'used_at' => $now,
                'updated_at' => $now
            ]);
    }

    public function getActiveDocumentsByIds($idSpt, array $documentIds)
    {
        if (empty($documentIds)) {
            return [];
        }

        return $this->db
            ->where('id_spt', (int) $idSpt)
            ->where_in('id_dokumen', array_map('intval', $documentIds))
            ->where('NA', 'N')
            ->get('spt_dokumen')
            ->result_array();
    }

    public function updateDocuments($idSpt, array $deleteIds, array $documents)
    {
        $this->db->trans_begin();
        $now = $this->sptNow();

        if (!empty($deleteIds)) {
            $this->db
                ->where('id_spt', (int) $idSpt)
                ->where_in('id_dokumen', array_map('intval', $deleteIds))
                ->where('NA', 'N')
                ->update('spt_dokumen', [
                    'NA' => 'Y',
                    'updated_at' => $now
                ]);
        }

        foreach ($documents as $document) {
            $document['id_spt'] = (int) $idSpt;
            $document['created_at'] = $now;
            $document['updated_at'] = $now;
            if (!$this->db->insert('spt_dokumen', $document)) {
                $this->db->trans_rollback();
                return false;
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        $this->db->trans_commit();
        return true;
    }

    public function updateDocumentsAndConsumeAccess($idSpt, $idAccessEdit, $userId, array $deleteIds, array $documents)
    {
        $this->db->trans_begin();
        $now = $this->sptNow();

        if (!empty($deleteIds)) {
            $this->db
                ->where('id_spt', (int) $idSpt)
                ->where_in('id_dokumen', array_map('intval', $deleteIds))
                ->where('NA', 'N')
                ->update('spt_dokumen', [
                    'NA' => 'Y',
                    'updated_at' => $now
                ]);
        }

        foreach ($documents as $document) {
            $document['id_spt'] = (int) $idSpt;
            $document['created_at'] = $now;
            $document['updated_at'] = $now;
            if (!$this->db->insert('spt_dokumen', $document)) {
                $this->db->trans_rollback();
                return false;
            }
        }

        $this->db
            ->where('id_akses_edit', (int) $idAccessEdit)
            ->where('user_id', (int) $userId)
            ->where('status', 'active')
            ->update('spt_edit_access', [
                'status' => 'used',
                'used_at' => $now,
                'updated_at' => $now
            ]);

        if ($this->db->affected_rows() < 1) {
            $this->db->trans_rollback();
            return false;
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        $this->db->trans_commit();
        return true;
    }

    public function completeEditedSpt($oldSptId, $newSptId, $idAccessEdit, $userId, array $newSptData, array $newDocuments, array $renamedDocuments, array $renamedLegacyFile)
    {
        $this->db->trans_begin();
        $now = $this->sptNow();

        $oldSpt = $this->db
            ->where('id_spt', (int) $oldSptId)
            ->where('NA', 'Y')
            ->get('inp_spt')
            ->row_array();
        $pendingHistory = $this->db
            ->where('old_spt_id', (int) $oldSptId)
            ->where('new_spt_id', (int) $newSptId)
            ->where('edit_status', 'pending')
            ->get('spt_edit_history')
            ->row_array();
        if (!$oldSpt || !$pendingHistory) {
            $this->db->trans_rollback();
            return false;
        }

        foreach ($renamedDocuments as $document) {
            $updated = $this->db
                ->where('id_dokumen', (int) $document['id_dokumen'])
                ->where('id_spt', (int) $oldSptId)
                ->where('NA', 'N')
                ->update('spt_dokumen', [
                    'file_name' => $document['file_name'],
                    'file_path' => $document['file_path'],
                    'updated_at' => $now
                ]);
            if (!$updated) {
                $this->db->trans_rollback();
                return false;
            }
        }

        if (!empty($renamedLegacyFile)) {
            $updated = $this->db
                ->where('id_spt', (int) $oldSptId)
                ->where('NA', 'Y')
                ->update('inp_spt', [
                    'file_name' => $renamedLegacyFile['file_name'],
                    'file_path' => $renamedLegacyFile['file_path'],
                    'updated_at' => $now
                ]);
            if (!$updated) {
                $this->db->trans_rollback();
                return false;
            }
        }

        if (!$this->db
            ->where('id_spt', (int) $newSptId)
            ->where('NA', 'N')
            ->update('inp_spt', array_merge($newSptData, ['updated_at' => $now]))) {
            $this->db->trans_rollback();
            return false;
        }

        foreach ($newDocuments as $document) {
            $document['id_spt'] = $newSptId;
            $document['created_at'] = $now;
            $document['updated_at'] = $now;
            if (!$this->db->insert('spt_dokumen', $document)) {
                $this->db->trans_rollback();
                return false;
            }
        }

        if (!$this->db
            ->where('old_spt_id', (int) $oldSptId)
            ->where('new_spt_id', (int) $newSptId)
            ->where('edit_status', 'pending')
            ->update('spt_edit_history', [
            'edited_by' => (int) $userId,
            'edit_status' => 'completed',
            'edit_type' => 'dokumen',
            'used_at' => $now,
            'updated_at' => $now
            ])) {
            $this->db->trans_rollback();
            return false;
        }

        $this->db
            ->where('id_akses_edit', (int) $idAccessEdit)
            ->where('user_id', (int) $userId)
            ->where('status', 'active')
            ->update('spt_edit_access', [
                'status' => 'used',
                'used_at' => $now,
                'updated_at' => $now
            ]);

        if ($this->db->affected_rows() < 1 || $this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        $this->db->trans_commit();
        return $newSptId;
    }

    public function completePatientRevision($oldSptId, $newSptId, $idAccessEdit, $userId, array $newSptData, array $details)
    {
        $this->db->trans_begin();
        $now = $this->sptNow();

        $oldSpt = $this->db->where('id_spt', (int) $oldSptId)->where('NA', 'Y')->get('inp_spt')->row_array();
        $pendingHistory = $this->db
            ->where('old_spt_id', (int) $oldSptId)
            ->where('new_spt_id', (int) $newSptId)
            ->where('edit_status', 'pending')
            ->where('edit_type', 'data_pasien')
            ->get('spt_edit_history')
            ->row_array();
        if (!$oldSpt || !$pendingHistory || (int) ($oldSpt['id_pasien'] ?? 0) < 1) {
            $this->db->trans_rollback();
            return false;
        }

        $oldDetails = $this->db
            ->select('pemeriksaan_tindakan, indikasi, perkiraan_biaya, biaya_diisi_by, biaya_diisi_at, urutan')
            ->where('id_spt', (int) $oldSptId)
            ->order_by('urutan', 'ASC')
            ->order_by('id_detail', 'ASC')
            ->get('spt_detail')
            ->result_array();

        $normalizeRevisionValue = static function ($value) {
            return trim((string) ($value ?? ''));
        };

        $newSptData['id_pasien'] = (int) $oldSpt['id_pasien'];
        $patientFields = [
            'id_pasien',
            'no_rekam_medis',
            'nama_karyawan',
            'no_pegawai',
            'status_karyawan',
            'jaminan',
            'diagnosa',
            'dpjp'
        ];
        $patientDataChanged = false;
        foreach ($patientFields as $field) {
            $oldValue = $field === 'id_pasien'
                ? (int) ($oldSpt[$field] ?? 0)
                : $normalizeRevisionValue($oldSpt[$field] ?? '');
            $newValue = $field === 'id_pasien'
                ? (int) ($newSptData[$field] ?? 0)
                : $normalizeRevisionValue($newSptData[$field] ?? '');
            if ($oldValue !== $newValue) {
                $patientDataChanged = true;
                break;
            }
        }

        $detailDataChanged = count($oldDetails) !== count($details);
        if (!$detailDataChanged) {
            foreach ($details as $index => $detail) {
                $oldDetail = $oldDetails[$index] ?? [];
                if (
                    $normalizeRevisionValue($oldDetail['pemeriksaan_tindakan'] ?? '') !== $normalizeRevisionValue($detail['pemeriksaan_tindakan'] ?? '')
                    || $normalizeRevisionValue($oldDetail['indikasi'] ?? '') !== $normalizeRevisionValue($detail['indikasi'] ?? '')
                ) {
                    $detailDataChanged = true;
                    break;
                }
            }
        }

        $onlyPatientDataChanged = $patientDataChanged && !$detailDataChanged;
        $costsMustBeReset = $detailDataChanged && !$onlyPatientDataChanged;

        // Jangan pernah meneruskan tanggal_lahir ke inp_spt. Nilainya selalu dibaca dari m_pasien.
        unset($newSptData['tanggal_lahir']);
        if ($costsMustBeReset) {
            $newSptData['perkiraan_biaya_total'] = 0;
            $newSptData['status_biaya'] = 'Belum Diisi';
            $newSptData['biaya_diisi_by'] = null;
            $newSptData['biaya_diisi_at'] = null;
        } else {
            $newSptData['perkiraan_biaya_total'] = $oldSpt['perkiraan_biaya_total'] ?? 0;
            $newSptData['status_biaya'] = $oldSpt['status_biaya'] ?? 'Belum Diisi';
            $newSptData['biaya_diisi_by'] = $oldSpt['biaya_diisi_by'] ?? null;
            $newSptData['biaya_diisi_at'] = $oldSpt['biaya_diisi_at'] ?? null;
        }
        $newSptData['pdf_generated_at'] = null;
        $newSptData['updated_at'] = $now;
        if (!$this->db->where('id_spt', (int) $newSptId)->where('NA', 'N')->update('inp_spt', $newSptData)) {
            $this->db->trans_rollback();
            return false;
        }

        if (!$this->db->where('id_spt', (int) $newSptId)->delete('spt_detail')) {
            $this->db->trans_rollback();
            return false;
        }
        foreach ($details as $index => $detail) {
            $detail['id_spt'] = (int) $newSptId;
            $detail['urutan'] = $index + 1;
            $detail['created_at'] = $now;
            $detail['updated_at'] = $now;
            if ($costsMustBeReset) {
                $detail['perkiraan_biaya'] = 0;
                $detail['biaya_diisi_by'] = null;
                $detail['biaya_diisi_at'] = null;
            } else {
                $oldDetail = $oldDetails[$index] ?? [];
                $detail['perkiraan_biaya'] = $oldDetail['perkiraan_biaya'] ?? 0;
                $detail['biaya_diisi_by'] = $oldDetail['biaya_diisi_by'] ?? null;
                $detail['biaya_diisi_at'] = $oldDetail['biaya_diisi_at'] ?? null;
            }
            if (!$this->db->insert('spt_detail', $detail)) {
                $this->db->trans_rollback();
                return false;
            }
        }

        if (!$this->db
            ->where('old_spt_id', (int) $oldSptId)
            ->where('new_spt_id', (int) $newSptId)
            ->where('edit_status', 'pending')
            ->update('spt_edit_history', [
                'edited_by' => (int) $userId,
                'edit_status' => 'completed',
                'edit_type' => 'data_pasien',
                'used_at' => $now,
                'updated_at' => $now
            ])) {
            $this->db->trans_rollback();
            return false;
        }

        $this->db
            ->where('id_akses_edit', (int) $idAccessEdit)
            ->where('user_id', (int) $userId)
            ->where('status', 'active')
            ->update('spt_edit_access', [
                'status' => 'used',
                'used_at' => $now,
                'updated_at' => $now
            ]);

        if ($this->db->affected_rows() < 1 || $this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        $this->db->trans_commit();
        return (int) $newSptId;
    }

    public function getPatientRevisionComparison($idSpt)
    {
        $historyRows = $this->db
            ->select('seh.*, editor.username AS edited_by_username')
            ->from('spt_edit_history seh')
            ->join('tbl_user editor', 'editor.id_user = seh.edited_by', 'left')
            ->order_by('id_edit_history', 'DESC')
            ->get()
            ->result_array();

        $historyByNewId = [];
        foreach ($historyRows as $historyRow) {
            $historyByNewId[(int) $historyRow['new_spt_id']] = $historyRow;
        }

        $chainIds = [(int) $idSpt];
        $cursorId = (int) $idSpt;
        $visitedIds = [];
        while ($cursorId > 0 && !isset($visitedIds[$cursorId]) && isset($historyByNewId[$cursorId])) {
            $visitedIds[$cursorId] = true;
            $cursorId = (int) $historyByNewId[$cursorId]['old_spt_id'];
            if ($cursorId > 0) {
                $chainIds[] = $cursorId;
            }
        }

        $history = null;
        foreach ($historyRows as $historyRow) {
            if (in_array((int) $historyRow['new_spt_id'], $chainIds, true) && ($historyRow['edit_type'] ?? '') === 'data_pasien') {
                $history = $historyRow;
                break;
            }
        }
        if (!$history) {
            return null;
        }

        $old = $this->getSptDetailById((int) $history['old_spt_id']);
        $new = $this->getSptDetailById((int) $history['new_spt_id']);
        if (!$old || !$new) {
            return null;
        }

        $fields = [
            'No. Rekam Medis' => 'no_rekam_medis',
            'Nama Karyawan' => 'nama_karyawan',
            'No. Pegawai' => 'no_pegawai',
            'Status Karyawan' => 'status_karyawan',
            'Jaminan' => 'jaminan',
            'Diagnosa' => 'diagnosa',
            'DPJP' => 'dpjp'
        ];
        $changes = [];
        foreach ($fields as $label => $field) {
            $before = trim((string) ($old[$field] ?? ''));
            $after = trim((string) ($new[$field] ?? ''));
            if ($before !== $after) {
                $changes[] = [
                    'label' => $label,
                    'before' => $before,
                    'after' => $after
                ];
            }
        }

        $oldDetails = [];
        foreach (($old['detail'] ?? []) as $detail) {
            $oldDetails[(int) ($detail['urutan'] ?? 0)] = $detail;
        }
        $newDetails = [];
        foreach (($new['detail'] ?? []) as $detail) {
            $newDetails[(int) ($detail['urutan'] ?? 0)] = $detail;
        }
        $detailOrders = array_unique(array_merge(array_keys($oldDetails), array_keys($newDetails)));
        sort($detailOrders, SORT_NUMERIC);
        foreach ($detailOrders as $order) {
            if ((int) $order < 1) {
                continue;
            }
            $oldDetail = $oldDetails[$order] ?? [];
            $newDetail = $newDetails[$order] ?? [];
            $oldValue = 'Pemeriksaan: ' . trim((string) ($oldDetail['pemeriksaan_tindakan'] ?? ''))
                . ' | Indikasi: ' . trim((string) ($oldDetail['indikasi'] ?? ''));
            $newValue = 'Pemeriksaan: ' . trim((string) ($newDetail['pemeriksaan_tindakan'] ?? ''))
                . ' | Indikasi: ' . trim((string) ($newDetail['indikasi'] ?? ''));
            if ($oldValue !== $newValue) {
                $changes[] = [
                    'label' => 'Pemeriksaan/Tindakan #' . (int) $order,
                    'before' => $oldDetail ? $oldValue : '',
                    'after' => $newDetail ? $newValue : ''
                ];
            }
        }

        return [
            'edited_by' => (int) $history['edited_by'],
            'edited_by_username' => $history['edited_by_username'] ?? '',
            'edited_at' => $history['created_at'] ?? null,
            'changes' => $changes,
            'old' => $old,
            'new' => $new
        ];
    }

    public function getNotesBySptIds(array $sptIds)
    {
        if (empty($sptIds)) {
            return [];
        }

        return $this->db
            ->select('spt_catatan.*, tbl_user.username')
            ->from('spt_catatan')
            ->join('tbl_user', 'tbl_user.id_user = spt_catatan.created_by', 'left')
            ->where_in('spt_catatan.id_spt', $sptIds)
            ->order_by('spt_catatan.NA', 'ASC')
            ->order_by('spt_catatan.created_at', 'DESC')
            ->get()
            ->result_array();
    }

    public function insertNote($idSpt, $noteName, $note, $userId)
    {
        $now = $this->sptNow();
        $inserted = $this->db->insert('spt_catatan', [
            'id_spt'       => (int) $idSpt,
            'NA'           => 'N',
            'nama_catatan' => trim($noteName),
            'catatan'      => trim($note),
            'created_by'   => (int) $userId,
            'created_at'   => $now,
            'updated_at'   => null
        ]);

        return $inserted ? (int) $this->db->insert_id() : false;
    }

    public function updateNote($idCatatan, $note, $userId)
    {
        return $this->db
            ->where('id_catatan', (int) $idCatatan)
            ->where('created_by', (int) $userId)
            ->where('NA', 'N')
            ->update('spt_catatan', [
                'catatan' => trim($note),
                'updated_at' => $this->sptNow()
            ]);
    }

    public function deleteNote($idCatatan, $userId)
    {
        return $this->db
            ->where('id_catatan', (int) $idCatatan)
            ->where('created_by', (int) $userId)
            ->where('NA', 'N')
            ->update('spt_catatan', [
                'NA' => 'Y',
                'updated_at' => $this->sptNow()
            ]);
    }

    public function activeSptExists($idSpt, $createdBy = null)
    {
        $query = $this->db
            ->select('id_spt')
            ->where('id_spt', (int) $idSpt)
            ->where('NA', 'N');

        if ($createdBy !== null) {
            $query->where('created_by', (int) $createdBy);
        }

        return (bool) $query
            ->get('inp_spt')
            ->row_array();
    }

    public function ownedActiveNoteExists($idCatatan, $userId)
    {
        return (bool) $this->db
            ->select('id_catatan')
            ->where('id_catatan', (int) $idCatatan)
            ->where('created_by', (int) $userId)
            ->where('NA', 'N')
            ->get('spt_catatan')
            ->row_array();
    }

    public function getSptIdByNoteId($idCatatan)
    {
        $row = $this->db
            ->select('id_spt')
            ->where('id_catatan', (int) $idCatatan)
            ->get('spt_catatan')
            ->row_array();

        return $row ? (int) $row['id_spt'] : 0;
    }

    public function getNoteNameById($idCatatan)
    {
        $row = $this->db
            ->select('nama_catatan')
            ->where('id_catatan', (int) $idCatatan)
            ->get('spt_catatan')
            ->row_array();

        return trim((string) ($row['nama_catatan'] ?? ''));
    }

    public function insertSptWithDocuments(array $sptData, array $documents)
    {
        $this->db->trans_begin();
        $now = $this->sptNow();
        $sptData['created_at'] = $now;
        $sptData['updated_at'] = $now;

        $this->db->insert('inp_spt', $sptData);
        $idSpt = (int) $this->db->insert_id();

        if ($idSpt < 1) {
            $this->db->trans_rollback();
            return false;
        }

        foreach ($documents as $document) {
            $document['id_spt'] = $idSpt;
            $document['created_at'] = $now;
            $document['updated_at'] = $now;
            if (!$this->db->insert('spt_dokumen', $document)) {
                $this->db->trans_rollback();
                return false;
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        $this->db->trans_commit();
        return $idSpt;
    }

    public function insertStructuredSpt(array $sptData, array $details)
    {
        $this->db->trans_begin();
        $now = $this->sptNow();
        $sptData['created_at'] = $now;
        $sptData['updated_at'] = $now;

        if (!$this->db->insert('inp_spt', $sptData)) {
            $this->db->trans_rollback();
            return false;
        }

        $idSpt = (int) $this->db->insert_id();
        if ($idSpt < 1) {
            $this->db->trans_rollback();
            return false;
        }

        foreach ($details as $detail) {
            $detail['id_spt'] = $idSpt;
            $detail['created_at'] = $now;
            $detail['updated_at'] = $now;
            if (!$this->db->insert('spt_detail', $detail)) {
                $this->db->trans_rollback();
                return false;
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        $this->db->trans_commit();
        return $idSpt;
    }

    public function updateDraftSpt($idSpt, $userId, array $sptData, array $details)
    {
        $this->db->trans_begin();
        $now = $this->sptNow();
        $sptData['updated_at'] = $now;

        $updated = $this->db
            ->where('id_spt', (int) $idSpt)
            ->where('created_by', (int) $userId)
            ->where('NA', 'N')
            ->where('status_spt', 'Draft')
            ->update('inp_spt', $sptData);

        if (!$updated) {
            $this->db->trans_rollback();
            return false;
        }

        if (!$this->db
            ->where('id_spt', (int) $idSpt)
            ->delete('spt_detail')) {
            $this->db->trans_rollback();
            return false;
        }

        foreach ($details as $detail) {
            $detail['id_spt'] = (int) $idSpt;
            $detail['created_at'] = $now;
            $detail['updated_at'] = $now;
            if (!$this->db->insert('spt_detail', $detail)) {
                $this->db->trans_rollback();
                return false;
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        $this->db->trans_commit();
        return true;
    }

    public function updateStatus($idSpt, $action, $userId, $nama)
    {
        if (!$this->isReadyForAdminAction($idSpt)) {
            return false;
        }

        $now = $this->sptNow();
        $data = [];

        if ($action === 'follow-up') {
            $data = [
                'status_follow_up' => 1,
                'follow_up_at'     => $now,
                'follow_up_by'     => (int) $userId,
                'nama_follow_up'   => $nama,
                'updated_at'       => $now
            ];
        } elseif ($action === 'acc') {
            $data = [
                'status_acc' => 1,
                'acc_at'     => $now,
                'acc_by'     => (int) $userId,
                'nama_acc'   => $nama,
                'updated_at' => $now
            ];
        } elseif ($action === 'not-acc') {
            $data = [
                'status_acc' => 2,
                'acc_at'     => $now,
                'acc_by'     => (int) $userId,
                'nama_acc'   => $nama,
                'updated_at' => $now
            ];
        } else {
            return false;
        }

        $exists = $this->db
            ->select('id_spt')
            ->where('id_spt', (int) $idSpt)
            ->where('NA', 'N')
            ->get('inp_spt')
            ->row_array();

        if (!$exists) {
            return false;
        }

        return $this->db
            ->where('id_spt', (int) $idSpt)
            ->where('NA', 'N')
            ->update('inp_spt', $data);
    }

    public function cancelSpt($idSpt, $namaPjPembatalan, $alasanPembatalan, $userId)
    {
        $now = $this->sptNow();

        return $this->db
            ->where('id_spt', (int) $idSpt)
            ->where('NA', 'N')
            ->where('status_spt !=', 'Dibatalkan')
            ->update('inp_spt', [
                'status_spt' => 'Dibatalkan',
                'nama_pj_pembatalan' => $namaPjPembatalan,
                'alasan_pembatalan' => $alasanPembatalan,
                'dibatalkan_at' => $now,
                'dibatalkan_by' => (int) $userId,
                'updated_at' => $now
            ]) && $this->db->affected_rows() > 0;
    }

    private function cloneRevisionDocuments($oldSptId, $newSptId)
    {
        $now = $this->sptNow();
        $documents = $this->db
            ->where('id_spt', (int) $oldSptId)
            ->where('NA', 'N')
            ->not_like('file_path', 'assets/app-assets/uploads/spt_pdf/', 'after')
            ->get('spt_dokumen')
            ->result_array();
        $copiedPaths = [];
        $uploadRoot = realpath(FCPATH . 'assets/app-assets/uploads');
        $uploadPrefix = $uploadRoot !== false
            ? rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $uploadRoot), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
            : '';

        foreach ($documents as $document) {
            unset($document['id_dokumen'], $document['created_at'], $document['updated_at']);
            $relativePath = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) ($document['file_path'] ?? '')), DIRECTORY_SEPARATOR);
            $sourcePath = FCPATH . $relativePath;
            $sourceResolved = is_file($sourcePath) ? realpath($sourcePath) : false;

            if ($sourceResolved !== false && $uploadPrefix !== '' && stripos($sourceResolved, $uploadPrefix) === 0) {
                $extension = pathinfo($sourceResolved, PATHINFO_EXTENSION);
                $targetName = 'spt-' . (int) $newSptId . '-revisi-' . uniqid('', true)
                    . ($extension !== '' ? '.' . $extension : '');
                $targetPath = dirname($sourceResolved) . DIRECTORY_SEPARATOR . $targetName;
                if (!copy($sourceResolved, $targetPath)) {
                    foreach ($copiedPaths as $copiedPath) {
                        @unlink($copiedPath);
                    }
                    return false;
                }
                $copiedPaths[] = $targetPath;
                $document['file_name'] = $targetName;
                $document['file_path'] = 'assets/app-assets/uploads/' . ltrim(str_replace(
                    ['/', '\\'],
                    '/',
                    substr($targetPath, strlen($uploadRoot))
                ), '/');
                $document['file_size'] = filesize($targetPath);
            }

            $document['id_spt'] = (int) $newSptId;
            $document['created_at'] = $now;
            $document['updated_at'] = $now;
            if (!$this->db->insert('spt_dokumen', $document)) {
                foreach ($copiedPaths as $copiedPath) {
                    @unlink($copiedPath);
                }
                return false;
            }
        }

        return true;
    }

    public function saveAdminCost($idSpt, $userId, array $costs, $namaBiaya)
    {
        $spt = $this->db
            ->where('id_spt', (int) $idSpt)
            ->where('NA', 'N')
            ->get('inp_spt')
            ->row_array();

        if (!$spt) {
            return ['success' => false, 'message' => 'Data SPT tidak ditemukan.'];
        }

        $namaBiaya = trim((string) $namaBiaya);
        if ($namaBiaya === '' || mb_strlen($namaBiaya) > 255) {
            return ['success' => false, 'message' => 'Nama pengisi atau revisi biaya wajib diisi maksimal 255 karakter.'];
        }

        $isRevision = ($spt['status_biaya'] ?? '') === 'Selesai';

        if (($spt['status_spt'] ?? '') !== 'Menunggu') {
            return ['success' => false, 'message' => 'Perkiraan biaya hanya dapat diisi pada SPT Menunggu.'];
        }

        $details = $this->db
            ->where('id_spt', (int) $idSpt)
            ->order_by('urutan', 'ASC')
            ->order_by('id_detail', 'ASC')
            ->get('spt_detail')
            ->result_array();

        if (empty($details) || count($costs) !== count($details)) {
            return ['success' => false, 'message' => 'Perkiraan biaya setiap detail wajib diisi.'];
        }

        $normalizedCosts = [];
        $total = 0.0;
        foreach ($details as $detail) {
            $idDetail = (int) $detail['id_detail'];
            if (!array_key_exists((string) $idDetail, $costs) && !array_key_exists($idDetail, $costs)) {
                return ['success' => false, 'message' => 'Perkiraan biaya setiap detail wajib diisi.'];
            }

            $rawCost = array_key_exists((string) $idDetail, $costs) ? $costs[(string) $idDetail] : $costs[$idDetail];
            $rawCost = trim((string) $rawCost);
            if ($rawCost === '' || preg_match('/^\d+(?:\.\d{1,2})?$/', $rawCost) !== 1) {
                return ['success' => false, 'message' => 'Perkiraan biaya harus berupa angka nol atau lebih.'];
            }

            $cost = round((float) $rawCost, 2);
            $normalizedCosts[$idDetail] = $cost;
            $total += $cost;
        }

        $now = $this->sptNow();
        $this->db->trans_begin();

        $sptData = [
            'perkiraan_biaya_total' => round($total, 2),
            'status_biaya' => 'Selesai',
            // Pertahankan user pengisi pertama agar atribusi biaya awal tidak
            // berubah ketika admin melakukan revisi.
            'biaya_diisi_by' => $isRevision
                ? ($spt['biaya_diisi_by'] !== null ? (int) $spt['biaya_diisi_by'] : null)
                : (int) $userId,
            'biaya_diisi_at' => $now,
            'status_follow_up' => 0,
            'follow_up_at' => null,
            'follow_up_by' => null,
            'nama_follow_up' => null,
            'status_acc' => 0,
            'acc_at' => null,
            'acc_by' => null,
            'nama_acc' => null,
            'pdf_generated_at' => null,
            'updated_at' => $now
        ];
        if ($isRevision) {
            $sptData['nama_revisi_biaya'] = $namaBiaya;
            $sptData['revisi_biaya_by'] = (int) $userId;
        } else {
            $sptData['nama_pengisi_biaya'] = $namaBiaya;
        }

        if (!$isRevision) {
            foreach ($normalizedCosts as $idDetail => $cost) {
                $updated = $this->db
                    ->where('id_detail', (int) $idDetail)
                    ->where('id_spt', (int) $idSpt)
                    ->update('spt_detail', [
                        'perkiraan_biaya' => $cost,
                        'biaya_diisi_by' => (int) $userId,
                        'biaya_diisi_at' => $now,
                        'updated_at' => $now
                    ]);
                if (!$updated) {
                    $this->db->trans_rollback();
                    return ['success' => false, 'message' => 'Perkiraan biaya gagal disimpan.'];
                }
            }

            $updatedSpt = $this->db
                ->where('id_spt', (int) $idSpt)
                ->where('NA', 'N')
                ->update('inp_spt', $sptData);
            if (!$updatedSpt || $this->db->trans_status() === false) {
                $this->db->trans_rollback();
                return ['success' => false, 'message' => 'Perkiraan biaya gagal disimpan.'];
            }

            $this->db->trans_commit();
            return [
                'success' => true,
                'message' => 'Perkiraan biaya berhasil disimpan.',
                'is_revision' => false,
                'new_spt_id' => (int) $idSpt
            ];
        }

        $newSptData = $spt;
        unset($newSptData['id_spt'], $newSptData['created_at'], $newSptData['updated_at']);
        $newSptData = array_merge($newSptData, $sptData);
        $newSptData['NA'] = 'N';
        $newSptData['file_name'] = $spt['file_name'] ?? null;
        $newSptData['file_path'] = $spt['file_path'] ?? null;
        $newSptData['file_extension'] = $spt['file_extension'] ?? null;
        $newSptData['file_mime_type'] = $spt['file_mime_type'] ?? null;
        $newSptData['file_size'] = $spt['file_size'] ?? null;
        $newSptData['created_at'] = $now;
        $newSptData['updated_at'] = $now;

        if (!$this->db->insert('inp_spt', $newSptData)) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Versi revisi biaya gagal dibuat.'];
        }
        $newSptId = (int) $this->db->insert_id();

        foreach ($details as $detail) {
            $oldDetailId = (int) $detail['id_detail'];
            unset($detail['id_detail'], $detail['created_at'], $detail['updated_at']);
            $detail['id_spt'] = $newSptId;
            $detail['perkiraan_biaya'] = $normalizedCosts[$oldDetailId];
            $detail['biaya_diisi_by'] = (int) $userId;
            $detail['biaya_diisi_at'] = $now;
            $detail['created_at'] = $now;
            $detail['updated_at'] = $now;
            if (!$this->db->insert('spt_detail', $detail)) {
                $this->db->trans_rollback();
                return ['success' => false, 'message' => 'Detail revisi biaya gagal disimpan.'];
            }
        }

        if (!$this->cloneRevisionDocuments($idSpt, $newSptId)) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Dokumen versi revisi gagal disalin.'];
        }

        if (!$this->archiveGeneratedPdfForRevision($idSpt)) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'PDF versi lama gagal dipindahkan ke histori.'];
        }

        if (!$this->db->where('id_spt', (int) $idSpt)->where('NA', 'N')->update('inp_spt', [
            'NA' => 'Y',
            'updated_at' => $now
        ])) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'SPT lama gagal dipindahkan ke histori.'];
        }

        if (!$this->db->insert('spt_edit_history', [
            'old_spt_id' => (int) $idSpt,
            'new_spt_id' => $newSptId,
            'edited_by' => (int) $userId,
            'edit_status' => 'completed',
            'edit_type' => 'biaya',
            'created_at' => $now,
            'used_at' => $now,
            'updated_at' => $now
        ]) || $this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Histori revisi biaya gagal disimpan.'];
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Perkiraan biaya gagal disimpan.'];
        }

        $this->db->trans_commit();
        return [
            'success' => true,
            'message' => 'Revisi perkiraan biaya berhasil disimpan.',
            'is_revision' => true,
            'new_spt_id' => $newSptId
        ];
    }

    private function archiveGeneratedPdfForRevision($idSpt)
    {
        $document = $this->getActiveGeneratedPdfDocument($idSpt);
        if (!$document) {
            return true;
        }

        $sourcePath = FCPATH . ltrim((string) ($document['file_path'] ?? ''), '/\\');
        if (!is_file($sourcePath)) {
            return false;
        }

        $historyDirectory = FCPATH . 'assets/app-assets/uploads/spt_pdf/history';
        if (!is_dir($historyDirectory) && !mkdir($historyDirectory, 0775, true) && !is_dir($historyDirectory)) {
            return false;
        }

        $baseName = pathinfo((string) ($document['file_name'] ?? basename($sourcePath)), PATHINFO_FILENAME);
        $baseName = preg_replace('/\\s+-\\s+versi-\\d+$/i', '', (string) $baseName);
        $historyFileName = $baseName . ' - histori-' . date('YmdHis') . '-' . (int) $document['id_dokumen'] . '.pdf';
        $historyPath = $historyDirectory . DIRECTORY_SEPARATOR . $historyFileName;
        $counter = 1;
        while (is_file($historyPath)) {
            $historyFileName = $baseName . ' - histori-' . date('YmdHis') . '-' . (int) $document['id_dokumen'] . '-' . $counter . '.pdf';
            $historyPath = $historyDirectory . DIRECTORY_SEPARATOR . $historyFileName;
            $counter++;
        }

        if (!rename($sourcePath, $historyPath)) {
            return false;
        }

        $updated = $this->db
            ->where('id_dokumen', (int) $document['id_dokumen'])
            ->where('id_spt', (int) $idSpt)
            ->where('NA', 'N')
            ->update('spt_dokumen', [
                'NA' => 'Y',
                'file_name' => $historyFileName,
                'file_path' => 'assets/app-assets/uploads/spt_pdf/history/' . $historyFileName,
                'updated_at' => $this->sptNow()
            ]);

        if (!$updated) {
            @rename($historyPath, $sourcePath);
            return false;
        }

        return true;
    }

    public function isReadyForAdminAction($idSpt)
    {
        $spt = $this->db
            ->select('status_spt, status_biaya')
            ->where('id_spt', (int) $idSpt)
            ->where('NA', 'N')
            ->get('inp_spt')
            ->row_array();

        if (!$spt) {
            return false;
        }

        if (($spt['status_spt'] ?? '') !== 'Menunggu') {
            return true;
        }

        $hasDocument = $this->db
            ->where('id_spt', (int) $idSpt)
            ->where('NA', 'N')
            ->count_all_results('spt_dokumen') > 0;

        return ($spt['status_biaya'] ?? '') === 'Selesai' && $hasDocument;
    }

    public function submitDraft($idSpt, $userId)
    {
        $now = $this->sptNow();
        $updated = $this->db
            ->where('id_spt', (int) $idSpt)
            ->where('created_by', (int) $userId)
            ->where('NA', 'N')
            ->where('status_spt', 'Draft')
            ->update('inp_spt', [
                'status_spt' => 'Menunggu',
                'created_at' => $now,
                'updated_at' => $now
            ]);

        return $updated && $this->db->affected_rows() > 0;
    }

    public function countPendingFollowUpAndAcc()
    {
        $this->db
            ->from('inp_spt')
            ->join('spt_edit_history seh', 'seh.new_spt_id = inp_spt.id_spt', 'left')
            ->where('inp_spt.NA', 'N')
            ->where('inp_spt.created_at <', 'DATE_SUB(NOW(), INTERVAL 1 HOUR)', false)
            ->group_start()
                ->where('seh.edit_status IS NULL', null, false)
                ->or_where('seh.edit_status !=', 'pending')
            ->group_end()
            ->group_start()
                ->where('inp_spt.status_follow_up !=', 1)
                ->or_where('inp_spt.status_follow_up IS NULL', null, false)
            ->group_end()
            ->group_start()
                ->where('inp_spt.status_acc !=', 1)
                ->or_where('inp_spt.status_acc IS NULL', null, false)
            ->group_end();

        return (int) $this->db->count_all_results();
    }

    public function countPendingCostSpt()
    {
        $cutoff = date('Y-m-d H:i:s', strtotime('-2 hours'));

        $this->db
            ->from('inp_spt')
            ->where('inp_spt.NA', 'N')
            ->where('inp_spt.status_spt', 'Menunggu')
            ->where('inp_spt.created_at <', $cutoff)
            ->group_start()
                ->where('inp_spt.status_biaya !=', 'Selesai')
                ->or_where('inp_spt.status_biaya IS NULL', null, false)
                ->or_where('inp_spt.perkiraan_biaya_total IS NULL', null, false)
                ->or_where('inp_spt.perkiraan_biaya_total <=', 0)
            ->group_end();

        return (int) $this->db->count_all_results();
    }
}
