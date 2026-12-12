<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Spt extends CI_Controller
{
    private $sptPdfCodes = [];

    public function __construct()
    {
        parent::__construct();
        $this->load->model('M_pasien');
        $this->load->model('M_spt');
        $this->load->model('M_spt_notifications');
        $this->load->library('excel');
        $this->load->library('spt_document_token');
        $this->load->library('upload');

        if ($this->session->has_userdata('is_Loggin') != true) {
            redirect('/');
        }
    }

    private function getSptOwnerFilter()
    {
        $role = (int) $this->session->userdata('is_role');

        return in_array($role, [1, 2, 5], true)
            ? null
            : (int) $this->session->userdata('id_user');
    }

    private function notifySptChange($idSpt, $eventType, $title, $message, $eventKey)
    {
        $this->M_spt_notifications->notifySptChange(
            (int) $idSpt,
            (int) $this->session->userdata('id_user'),
            $eventType,
            $title,
            $message,
            $eventKey
        );
    }

    private function sptPdfDirectory()
    {
        return FCPATH . 'assets/app-assets/uploads/spt_pdf';
    }

    private function sptPdfFilePath(array $spt)
    {
        return $this->sptPdfDirectory() . DIRECTORY_SEPARATOR . $this->sptPdfFileName($spt);
    }

    private function sptPdfFileName(array $spt)
    {
        $patientName = trim((string) ($spt['nama_pasien'] ?? 'Dokumen'));
        $patientName = preg_replace('/[^\p{L}\p{N} _-]+/u', '', $patientName);
        $patientName = preg_replace('/\s+/', ' ', (string) $patientName);
        $patientName = trim((string) $patientName, ' -_');
        $birthDate = !empty($spt['tanggal_lahir']) && strtotime($spt['tanggal_lahir']) !== false
            ? date('d-m-Y', strtotime($spt['tanggal_lahir']))
            : 'tanpa-tanggal-lahir';

        $pdfCode = $this->sptPdfCode($spt);

        return 'SPT - ' . ($patientName !== '' ? $patientName : 'Dokumen') . ' - ' . $birthDate
            . ' - SPT-' . $pdfCode . '.pdf';
    }

    private function sptPdfCode(array $spt)
    {
        $idSpt = (int) ($spt['id_spt'] ?? 0);
        if (isset($this->sptPdfCodes[$idSpt])) {
            return $this->sptPdfCodes[$idSpt];
        }

        $document = $idSpt > 0 ? $this->M_spt->getActiveGeneratedPdfDocument($idSpt) : null;
        $fileName = trim((string) ($document['file_name'] ?? ''));
        if (preg_match('/\s-\sSPT-([A-Z]{5})\.pdf$/i', $fileName, $matches)) {
            $this->sptPdfCodes[$idSpt] = strtoupper($matches[1]);
            return $this->sptPdfCodes[$idSpt];
        }

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = '';
            for ($letter = 0; $letter < 5; $letter++) {
                $code .= chr(random_int(ord('A'), ord('Z')));
            }

            if (!$this->M_spt->isSptPdfCodeUsed($code, $idSpt)) {
                $this->sptPdfCodes[$idSpt] = $code;
                return $code;
            }
        }

        throw new RuntimeException('Kode PDF SPT unik tidak dapat dibuat.');
    }

    private function legacySptPdfFilePath($idSpt)
    {
        return $this->sptPdfDirectory() . DIRECTORY_SEPARATOR . 'spt-' . (int) $idSpt . '.pdf';
    }

    private function generateSptPdf($idSpt, array $spt = null)
    {
        $temporaryPath = null;
        $archivedPath = null;
        try {
            $spt = $spt ?: $this->M_spt->getSptDetailById($idSpt);
            if (!$spt || ($spt['status_biaya'] ?? '') !== 'Selesai') {
                return false;
            }

            $directory = $this->sptPdfDirectory();
            if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                throw new RuntimeException('Folder PDF SPT tidak dapat dibuat.');
            }

            $configVariables = new \Mpdf\Config\ConfigVariables();
            $defaultConfig = $configVariables->getDefaults();
            $fontVariables = new \Mpdf\Config\FontVariables();
            $defaultFontConfig = $fontVariables->getDefaults();
            $bookmanFontDir = FCPATH . 'assets/fonts/bookman';
            $mpdf = new \Mpdf\Mpdf([
                'fontDir' => array_merge($defaultConfig['fontDir'], [$bookmanFontDir]),
                'fontdata' => $defaultFontConfig['fontdata'] + [
                    'bookman' => [
                        'R' => 'BOOKOS.TTF',
                        'B' => 'BOOKOSB.TTF',
                        'I' => 'BOOKOSI.TTF',
                        'BI' => 'BOOKOSBI.TTF'
                    ]
                ],
                'mode' => 'utf-8',
                'format' => 'A4',
                'orientation' => 'P',
                'margin_top' => 13,
                'margin_right' => 15,
                'margin_bottom' => 14,
                'margin_left' => 15,
                'tempDir' => sys_get_temp_dir()
            ]);
            $mpdf->SetTitle('SPT - ' . ($spt['nama_pasien'] ?? ''));
            $mpdf->SetAuthor('SIAP');
            $html = $this->load->view('spt/pdf', ['spt' => $spt], true);
            $mpdf->WriteHTML($html);
            $filePath = $this->sptPdfFilePath($spt);
            $temporaryPath = $filePath . '.tmp-' . uniqid('', true);
            $mpdf->Output($temporaryPath, \Mpdf\Output\Destination::FILE);
            if (!is_file($temporaryPath) || filesize($temporaryPath) < 1) {
                throw new RuntimeException('File PDF SPT tidak terbentuk.');
            }

            $oldDocument = $this->M_spt->getActiveGeneratedPdfDocument($idSpt);
            if ($oldDocument) {
                $oldPath = FCPATH . ltrim((string) ($oldDocument['file_path'] ?? ''), '/\\');
                if (is_file($oldPath)) {
                    $historyDirectory = $directory . DIRECTORY_SEPARATOR . 'history';
                    if (!is_dir($historyDirectory) && !mkdir($historyDirectory, 0775, true) && !is_dir($historyDirectory)) {
                        throw new RuntimeException('Folder histori PDF SPT tidak dapat dibuat.');
                    }

                    $historyBaseName = pathinfo($this->sptPdfFileName($spt), PATHINFO_FILENAME);
                    $historyFileName = $historyBaseName
                        . ' - histori-' . date('YmdHis') . '-' . (int) $oldDocument['id_dokumen'] . '.pdf';
                    $archivedPath = $historyDirectory . DIRECTORY_SEPARATOR . $historyFileName;
                    if (!rename($oldPath, $archivedPath)) {
                        throw new RuntimeException('PDF lama gagal dipindahkan ke histori.');
                    }

                    $archivedRelativePath = 'assets/app-assets/uploads/spt_pdf/history/' . $historyFileName;
                    if (!$this->M_spt->archiveGeneratedPdfDocument(
                        (int) $oldDocument['id_dokumen'],
                        $historyFileName,
                        $archivedRelativePath
                    )) {
                        throw new RuntimeException('Metadata PDF lama gagal dipindahkan ke histori.');
                    }
                }
            }

            if (!rename($temporaryPath, $filePath)) {
                throw new RuntimeException('PDF SPT terbaru gagal disimpan.');
            }
            $temporaryPath = null;

            $fileName = $this->sptPdfFileName($spt);
            $relativePath = 'assets/app-assets/uploads/spt_pdf/' . $fileName;
            if (!$this->M_spt->insertGeneratedPdfDocument(
                $idSpt,
                $fileName,
                $relativePath,
                filesize($filePath),
                (int) $this->session->userdata('id_user')
            )) {
                throw new RuntimeException('Metadata dokumen PDF SPT gagal disimpan.');
            }

            if (!$this->M_spt->setPdfGeneratedAt($idSpt)) {
                throw new RuntimeException('Waktu pembuatan PDF SPT gagal disimpan.');
            }

            $legacyPath = $this->legacySptPdfFilePath($idSpt);
            if (strtolower($legacyPath) !== strtolower($filePath) && is_file($legacyPath)) {
                @unlink($legacyPath);
            }

            return is_file($filePath) && filesize($filePath) > 0;
        } catch (Throwable $e) {
            if ($temporaryPath && is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
            if ($archivedPath && is_file($archivedPath)) {
                $originalPath = $this->sptPdfFilePath($spt ?: []);
                if (!is_file($originalPath)) {
                    @rename($archivedPath, $originalPath);
                }
            }
            log_message('error', 'SPT PDF generation failed: ' . $e->getMessage());
            return false;
        }
    }

    private function canAccessSpt(array $spt)
    {
        $role = (int) $this->session->userdata('is_role');
        $userId = (int) $this->session->userdata('id_user');

        if (!in_array($role, [1, 2, 3, 4, 5], true)) {
            return false;
        }

        if (in_array($role, [1, 2, 5], true)) {
            return true;
        }

        return (int) ($spt['created_by'] ?? 0) === $userId
            || $this->M_spt->hasActiveViewAccess((int) ($spt['id_spt'] ?? 0), $userId);
    }

    public function index()
    {
        $this->data['title'] = 'SPT';
        $this->data['menuPerawat'] = [
            'Dashboard'    => '',
            'Status'       => '',
            'DatPasien'    => '',
            'PasienPulang' => '',
            'log_WA'       => '',
            'status_pesan' => ''
        ];
        $this->data['menuAdmin'] = [
            'Dashboard'    => '',
            'Status'       => '',
            'PasienPulang' => '',
            'log_WA'       => '',
            'status_pesan' => ''
        ];
        $this->data['menuSuperAdmin'] = [
            'Dashboard'    => '',
            'Status'       => '',
            'PasienPulang' => '',
            'log_WA'       => '',
            'MtcMode'      => ''
        ];
        $this->data['menuManajemen'] = [
            'Dashboard'     => '',
            'data_pasien'   => '',
            'log_WA'        => '',
            'status_pesan'  => ''
        ];
        $this->data['dropdownManajemen'] = [
            'nav'   => '',
            'style' => ''
        ];
        $this->data['linkManajemen'] = [
            'linkLapLogWA'  => '',
            'linkLapPasien' => ''
        ];
        $this->data['dropdownSuperAdmin'] = [
            'nav'   => '',
            'style' => ''
        ];
        $this->data['linkSuperAdmin'] = [
            'linkStatusPelayanan' => '',
            'linkUser'           => '',
            'LinkLogUltraMsg'    => ''
        ];
        $this->data['dropdownSuperAdminSubMenu'] = [
            'nav'   => '',
            'style' => ''
        ];
        $this->data['linkSuperAdminSubMenu'] = [
            'linkDelLogWA'      => '',
            'linkDelDatPasien'  => ''
        ];
        $this->data['dropdownSuperAdminLaporan'] = [
            'nav'   => '',
            'style' => ''
        ];
        $this->data['linkSuperAdminLap'] = [
            'linkLapPasien' => '',
            'linkLapLog'    => '',
            'linkLapUser'   => ''
        ];
        $this->data['pasien'] = $this->M_pasien->getPasien();
        $role = (int) $this->session->userdata('is_role');
        $ownerFilter = $this->getSptOwnerFilter();
        $showEditHistory = $this->input->get('show_edit_history') === '1';
        if ($showEditHistory) {
            // Mode histori hanya menampilkan baris lama, termasuk edit yang masih pending.
            $spt = $this->M_spt->getEditHistory($ownerFilter, true, $role);
        } else {
            $spt = $this->M_spt->getAll($ownerFilter, $role);
            if ($role === 1) {
                $ownDrafts = array_values(array_filter(
                    $this->M_spt->getAll((int) $this->session->userdata('id_user'), null),
                    static function ($row) {
                        return ($row['status_spt'] ?? '') === 'Draft';
                    }
                ));
                $spt = array_merge($spt, $ownDrafts);
            }
            if (in_array($role, [1, 2, 3, 5], true)) {
                // Perawat, Admin, dan Superadmin tetap melihat baris lama yang sedang menunggu revisi.
                $pendingOwnerFilter = in_array($role, [2, 5], true)
                    ? (int) $this->session->userdata('id_user')
                    : $ownerFilter;
                $spt = array_merge($spt, $this->M_spt->getPendingEditSources($pendingOwnerFilter));
            }
        }
        $sptIds = array_column($spt, 'id_spt');
        $documentSptIds = $sptIds;
        if ($showEditHistory) {
            $documentSptIds = array_values(array_unique(array_filter(array_map(
                'intval',
                array_column($spt, 'previous_spt_id')
            ))));
        }
        $hasActiveEditAccess = false;
        $editAccessHistoryIds = array_flip(array_map('intval', array_column(
            $this->M_spt->getEditAccessHistoryBySptIds($sptIds),
            'id_spt'
        )));
        $documents = $showEditHistory
            ? $this->M_spt->getHistoryDocumentsBySptIds($documentSptIds)
            : $this->M_spt->getDocumentsBySptIds($documentSptIds);
        if ($showEditHistory) {
            $documents = array_values(array_filter($documents, static function ($document) {
                $path = strtolower(ltrim((string) ($document['file_path'] ?? ''), '/\\'));
                $extension = strtolower(ltrim((string) ($document['file_extension'] ?? pathinfo((string) ($document['file_name'] ?? ''), PATHINFO_EXTENSION)), '.'));
                return $extension === 'pdf' && $path !== '';
            }));
        }
        $notes = $this->M_spt->getNotesBySptIds($sptIds);
        $documentsBySpt = [];
        $notesBySpt = [];
        foreach ($documents as $document) {
            $documentsBySpt[$document['id_spt']][] = $document;
        }
        foreach ($notes as $note) {
            $notesBySpt[$note['id_spt']][] = $note;
        }
        foreach ($spt as &$row) {
            $documentOwnerSptId = $showEditHistory
                ? (int) ($row['previous_spt_id'] ?? 0)
                : (int) $row['id_spt'];
            $row['dokumen'] = $documentsBySpt[$documentOwnerSptId] ?? [];
            $row['catatan'] = $notesBySpt[$row['id_spt']] ?? [];
            $row['edit_access_active'] = false;
            $row['edit_access_type'] = null;
            $row['view_access_active'] = false;
            $row['is_pending_edit_source'] = ($row['edit_status'] ?? '') === 'pending' && ($row['NA'] ?? 'N') === 'Y';
            $row['is_pending_edit'] = ($row['edit_status'] ?? '') === 'pending' && ($row['NA'] ?? 'N') === 'N';
            $row['is_edit_history'] = $showEditHistory && !empty($row['new_spt_id']);
            $row['edit_access_history'] = isset($editAccessHistoryIds[(int) $row['id_spt']]);
            if (!$showEditHistory && empty($row['dokumen']) && !empty($row['file_name'])) {
                $row['dokumen'][] = [
                    'file_name' => $row['file_name'],
                    'file_path' => $row['file_path']
                ];
            }
        }
        unset($row);

        if (in_array($role, [3, 4], true) && !empty($sptIds)) {
            $viewAccessRows = $this->M_spt->getActiveViewAccessBySptIds(
                $sptIds,
                (int) $this->session->userdata('id_user')
            );
            $viewAccessIds = array_flip(array_map('intval', array_column($viewAccessRows, 'id_spt')));
            foreach ($spt as &$sptRow) {
                $sptRow['view_access_active'] = isset($viewAccessIds[(int) $sptRow['id_spt']]);
            }
            unset($sptRow);
        }

        if (in_array((int) $this->session->userdata('is_role'), [1, 2, 3, 5], true) && !empty($sptIds)) {
            $accessRows = $this->M_spt->getActiveEditAccessBySptIds(
                $sptIds,
                (int) $this->session->userdata('id_user')
            );
            $hasActiveEditAccess = !empty($accessRows);
            foreach ($accessRows as $accessRow) {
                foreach ($spt as &$sptRow) {
                    if ((int) $sptRow['id_spt'] === (int) $accessRow['id_spt']) {
                        $sptRow['edit_access_active'] = true;
                        $sptRow['edit_access_type'] = $accessRow['edit_type'] ?? 'dokumen';
                        break;
                    }
                }
                unset($sptRow);
            }
        }
        $this->data['spt'] = $spt;
        $this->data['hasActiveEditAccess'] = $hasActiveEditAccess;
        $this->data['showEditHistory'] = $showEditHistory;

        $this->template->load('template/default/template', 'spt/index', $this->data);
    }

    public function export_excel()
    {
        if (!in_array((int) $this->session->userdata('is_role'), [1, 2, 5], true)) {
            show_error('Akses tidak diizinkan.', 403);
        }

        $startDate = trim((string) $this->input->get('tanggal_dari'));
        $endDate = trim((string) $this->input->get('tanggal_sampai'));
        $datePattern = '/^\d{4}-\d{2}-\d{2}$/';

        if (!preg_match($datePattern, $startDate) || !preg_match($datePattern, $endDate)) {
            show_error('Range tanggal tidak valid.', 400);
        }

        $startTimestamp = strtotime($startDate);
        $endTimestamp = strtotime($endDate);
        if ($startTimestamp === false || $endTimestamp === false || date('Y-m-d', $startTimestamp) !== $startDate || date('Y-m-d', $endTimestamp) !== $endDate || $endTimestamp < $startTimestamp) {
            show_error('Range tanggal tidak valid.', 400);
        }

        $rows = $this->M_spt->getForExportByCreatedDate($startDate, $endDate);
        $spreadsheet = $this->excel->createSpreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data SPT');
        $sheet->getDefaultRowDimension()->setRowHeight(20);

        $sheet->mergeCells('A1:C1');
        $sheet->setCellValue('A1', 'Link Dokumen akan expired 10menit kedepan');
        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '000000']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFF00']],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ]
        ]);

        $headers = [
            'No',
            'Nama Pasien',
            'Tanggal Lahir',
            'Jaminan',
            'Status Follow Up',
            'Waktu Follow Up',
            'Status ACC',
            'Waktu ACC',
            'Tanggal Dibuat',
            'Dibuat Oleh',
            'Link Semua Dokumen'
        ];
        $sheet->fromArray($headers, null, 'A2');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '198754']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER]
        ];
        $sheet->getStyle('A2:K2')->applyFromArray($headerStyle);

        $bundleToken = !empty($rows)
            ? $this->spt_document_token->createBundle($startDate, $endDate, 600)
            : false;
        $bundleLink = $bundleToken !== false
            ? base_url('spt-public/bundle?token=' . rawurlencode($bundleToken))
            : '-';
        $exportRows = [];
        foreach ($rows as $index => $row) {
            $namaPembuat = trim((string) ($row['nama_pembuat'] ?? ''));
            $userLogin = trim((string) ($row['dibuat_oleh'] ?? ''));
            $dibuatOleh = $namaPembuat !== '' && $userLogin !== ''
                ? $namaPembuat . ' - ' . $userLogin
                : ($namaPembuat !== '' ? $namaPembuat : ($userLogin !== '' ? $userLogin : '-'));

            $tanggalLahir = !empty($row['tanggal_lahir']) && strtotime($row['tanggal_lahir']) !== false
                ? date('d-m-Y', strtotime($row['tanggal_lahir']))
                : '-';
            $tanggalDibuat = !empty($row['created_at']) && strtotime($row['created_at']) !== false
                ? date('d-m-Y H:i:s', strtotime($row['created_at']))
                : '-';
            $followUpAt = !empty($row['follow_up_at']) && strtotime($row['follow_up_at']) !== false
                ? date('d-m-Y H:i:s', strtotime($row['follow_up_at']))
                : '-';
            $accAt = !empty($row['acc_at']) && strtotime($row['acc_at']) !== false
                ? date('d-m-Y H:i:s', strtotime($row['acc_at']))
                : '-';
            $documentLink = $index === 0 ? $bundleLink : '';

            $exportRows[] = [
                $index + 1,
                $row['nama_pasien'] ?? '-',
                $tanggalLahir,
                trim((string) ($row['jaminan'] ?? '')) !== '' ? $row['jaminan'] : '-',
                (int) ($row['status_follow_up'] ?? 0) === 1 ? 'Sudah Follow Up' : 'Belum Follow Up',
                $followUpAt,
                (int) ($row['status_acc'] ?? 0) === 1
                    ? 'Sudah ACC'
                    : ((int) ($row['status_acc'] ?? 0) === 2 ? 'Tidak di ACC' : 'Belum ACC'),
                $accAt,
                $tanggalDibuat,
                $dibuatOleh,
                $documentLink
            ];
        }

        if (!empty($exportRows)) {
            $sheet->fromArray($exportRows, null, 'A3');
        }

        $sheet->freezePane('A3');
        $lastExcelRow = max(2, count($exportRows) + 2);
        $sheet->getStyle('A1:K' . $lastExcelRow)->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A2:A' . $lastExcelRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        if (count($exportRows) > 1) {
            $sheet->mergeCells('K3:K' . $lastExcelRow);
        }

        if (!empty($exportRows)) {
            $sheet->getStyle('K3:K' . $lastExcelRow)
                ->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
                ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER)
                ->setWrapText(false);
        }

        foreach (range('A', 'K') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->getColumnDimension('K')->setAutoSize(false)->setWidth(52);

        $link = $exportRows[0][10] ?? '';
        if ($link !== '') {
            $sheet->getCell('K3')->getHyperlink()->setUrl($link);
            $sheet->getStyle('K3')->getFont()->getColor()->setARGB('0563C1');
            $sheet->getStyle('K3')->getFont()->setUnderline(\PhpOffice\PhpSpreadsheet\Style\Font::UNDERLINE_SINGLE);
        }

        $filename = 'Data_SPT_' . $startDate . '_sampai_' . $endDate . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function document_file()
    {
        if (!$this->session->has_userdata('is_Loggin')) {
            show_error('Akses tidak diizinkan.', 403);
        }

        $idDocument = (int) $this->input->get('id_dokumen');
        $idSpt = (int) $this->input->get('id_spt');
        $document = null;

        if ($idDocument > 0 && $idSpt > 0) {
            $spt = $this->M_spt->getSptDetailById($idSpt);
            if (!$spt || !$this->canAccessSpt($spt)) {
                show_error('Akses tidak diizinkan.', 403);
            }
            $document = $this->M_spt->getDocumentById($idDocument, $idSpt);
        } elseif ($idDocument > 0) {
            $document = $this->M_spt->getActiveDocumentById($idDocument);
        }

        if (!$document && $idSpt > 0) {
            $spt = $this->M_spt->getSptDetailById($idSpt);
            if (!$spt || !$this->canAccessSpt($spt)) {
                show_error('Akses tidak diizinkan.', 403);
            }
            $document = $spt ? [
                'file_name' => $spt['file_name'],
                'file_path' => $spt['file_path'],
                'file_mime_type' => $spt['file_mime_type']
            ] : null;
        }

        if (!$document) {
            show_error('Dokumen tidak ditemukan.', 404);
        }

        if ($idSpt < 1 && !empty($document['id_spt'])) {
            $documentSpt = $this->M_spt->getSptDetailById((int) $document['id_spt']);
            if (!$documentSpt || !$this->canAccessSpt($documentSpt)) {
                show_error('Akses tidak diizinkan.', 403);
            }
        }

        $this->streamDocument($document);
    }

    public function detail()
    {
        $this->output->set_content_type('application/json');

        if ($this->input->method() !== 'get') {
            return $this->output
                ->set_status_header(405)
                ->set_output(json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan.']));
        }

        $idSpt = (int) $this->input->get('id_spt');
        $spt = $idSpt > 0 ? $this->M_spt->getSptDetailById($idSpt) : null;
        if (!$spt) {
            return $this->output
                ->set_status_header(404)
                ->set_output(json_encode(['success' => false, 'message' => 'Detail SPT tidak ditemukan.']));
        }

        if (!$this->canAccessSpt($spt)) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'message' => 'Anda tidak memiliki akses ke detail SPT ini.']));
        }

        $viewAccessUsernames = $this->M_spt->getActiveViewAccessUsernames(
            $idSpt,
            (int) ($spt['created_by'] ?? 0)
        );

        return $this->output->set_output(json_encode([
            'success' => true,
            'data' => [
                'id_spt' => (int) $spt['id_spt'],
                'id_pasien' => (int) ($spt['id_pasien'] ?? 0),
                'nama_pasien' => $spt['nama_pasien'] ?? '-',
                'tanggal_lahir' => $spt['tanggal_lahir'] ?? null,
                'no_rekam_medis' => $spt['no_rekam_medis'] ?? '',
                'nama_karyawan' => $spt['nama_karyawan'] ?? '',
                'no_pegawai' => $spt['no_pegawai'] ?? '',
                'status_karyawan' => $spt['status_karyawan'] ?? '',
                'jaminan' => $spt['jaminan'] ?? '',
                'diagnosa' => $spt['diagnosa'] ?? '',
                'dpjp' => $spt['dpjp'] ?? '',
                'nama_pembuat' => $spt['nama_pembuat'] ?? '',
                'status_spt' => $spt['status_spt'] ?? '',
                'status_biaya' => $spt['status_biaya'] ?? '',
                'perkiraan_biaya_total' => $spt['perkiraan_biaya_total'] ?? 0,
                'nama_pengisi_biaya' => $spt['nama_pengisi_biaya'] ?? '',
                'nama_revisi_biaya' => $spt['nama_revisi_biaya'] ?? '',
                'pengisi_biaya_user' => $spt['pengisi_biaya_user'] ?? '',
                'revisi_biaya_user' => $spt['revisi_biaya_user'] ?? '',
                'status_follow_up' => (int) ($spt['status_follow_up'] ?? 0),
                'follow_up_at' => $spt['follow_up_at'] ?? null,
                'nama_follow_up' => $spt['nama_follow_up'] ?? '',
                'status_acc' => (int) ($spt['status_acc'] ?? 0),
                'acc_at' => $spt['acc_at'] ?? null,
                'nama_acc' => $spt['nama_acc'] ?? '',
                'created_at' => $spt['created_at'] ?? null,
                'dibuat_oleh' => $spt['dibuat_oleh'] ?? '-',
                'view_access_usernames' => $viewAccessUsernames,
                'pdf_ready' => ($spt['status_biaya'] ?? '') === 'Selesai' && is_file($this->sptPdfFilePath($spt)),
                'pdf_url' => base_url('spt/pdf?id_spt=' . (int) $idSpt),
                'pdf_download_url' => base_url('spt/pdf?id_spt=' . (int) $idSpt . '&download=1'),
                'detail' => $spt['detail'] ?? []
            ]
        ]));
    }

    public function get_users()
    {
        $this->output->set_content_type('application/json');

        if ($this->input->method() !== 'get') {
            return $this->output
                ->set_status_header(405)
                ->set_output(json_encode([
                    'success' => false,
                    'message' => 'Metode request tidak diizinkan.'
                ]));
        }

        if ((int) $this->session->userdata('is_role') !== 2) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode([
                    'success' => false,
                    'message' => 'Hanya Admin yang dapat mengambil daftar user.'
                ]));
        }

        $roleLabels = [
            1 => 'Superadmin',
            2 => 'Admin',
            3 => 'Perawat',
            4 => 'Farmasi',
            5 => 'Manajemen'
        ];

        $users = array_map(static function ($user) use ($roleLabels) {
            $role = (int) ($user['is_role'] ?? 0);
            return [
                'id_user' => (int) ($user['id_user'] ?? 0),
                'username' => (string) ($user['username'] ?? ''),
                'is_role' => $role,
                'role_name' => $roleLabels[$role] ?? 'Tidak diketahui'
            ];
        }, $this->M_spt->getActiveUsers());

        return $this->output->set_output(json_encode([
            'success' => true,
            'users' => $users
        ]));
    }

    public function view_access()
    {
        $this->output->set_content_type('application/json');
        if ($this->input->method() !== 'get' || (int) $this->session->userdata('is_role') !== 2) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'message' => 'Hanya Admin yang dapat melihat akses SPT.']));
        }

        $idSpt = (int) $this->input->get('id_spt');
        $spt = $idSpt > 0 ? $this->M_spt->getSptDetailById($idSpt) : null;
        if (!$spt) {
            return $this->output->set_status_header(404)->set_output(json_encode([
                'success' => false,
                'message' => 'Data SPT tidak ditemukan.'
            ]));
        }

        return $this->output->set_output(json_encode([
            'success' => true,
            'user_ids' => $this->M_spt->getActiveViewAccessUserIds($idSpt)
        ]));
    }

    public function save_view_access()
    {
        $this->output->set_content_type('application/json');
        if ($this->input->method() !== 'post' || (int) $this->session->userdata('is_role') !== 2) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'message' => 'Hanya Admin yang dapat mengubah akses SPT.']));
        }

        $idSpt = (int) $this->input->post('id_spt');
        $spt = $idSpt > 0 ? $this->M_spt->getSptDetailById($idSpt) : null;
        if (!$spt || ($spt['NA'] ?? 'N') !== 'N') {
            return $this->output->set_status_header(404)->set_output(json_encode([
                'success' => false,
                'message' => 'Data SPT tidak ditemukan.'
            ]));
        }
        if (($spt['status_biaya'] ?? '') !== 'Selesai' || !$this->M_spt->hasActiveDocument($idSpt)) {
            return $this->output->set_status_header(422)->set_output(json_encode([
                'success' => false,
                'message' => 'Perkiraan biaya dan dokumen SPT harus tersedia terlebih dahulu.'
            ]));
        }

        $rawUserIds = $this->input->post('user_ids');
        $requestedIds = is_array($rawUserIds) ? array_values(array_unique(array_filter(array_map('intval', $rawUserIds)))) : [];
        $eligibleUsers = $this->M_spt->getEligibleViewUsers($requestedIds);
        if (count($eligibleUsers) !== count($requestedIds)) {
            return $this->output->set_status_header(422)->set_output(json_encode([
                'success' => false,
                'message' => 'Terdapat user penerima akses yang tidak valid atau tidak aktif.'
            ]));
        }

        $result = $this->M_spt->syncViewAccess(
            $idSpt,
            (int) $this->session->userdata('id_user'),
            $requestedIds,
            (int) ($spt['created_by'] ?? 0)
        );
        if (!empty($result['success'])) {
            foreach (($result['newly_granted'] ?? []) as $recipientId) {
                $this->M_spt_notifications->notifySptViewAccess(
                    $idSpt,
                    (int) $this->session->userdata('id_user'),
                    (int) $recipientId,
                    'spt:' . $idSpt . ':view_access:' . (int) $recipientId . ':' . date('YmdHis')
                );
            }
        }

        return $this->output
            ->set_status_header(!empty($result['success']) ? 200 : 400)
            ->set_output(json_encode($result));
    }

    public function cost_revision_history()
    {
        $this->output->set_content_type('application/json');

        if ($this->input->method() !== 'get') {
            return $this->output
                ->set_status_header(405)
                ->set_output(json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan.']));
        }

        $idSpt = (int) $this->input->get('id_spt');
        $spt = $idSpt > 0 ? $this->M_spt->getSptDetailById($idSpt) : null;
        if (!$spt || !$this->canAccessSpt($spt)) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'message' => 'Anda tidak memiliki akses ke histori revisi ini.']));
        }

        return $this->output->set_output(json_encode([
            'success' => true,
            'data' => $this->M_spt->getCostRevisionHistory($idSpt)
        ]));
    }

    private function streamDocument(array $document)
    {
        $relativePath = ltrim((string) ($document['file_path'] ?? ''), '/\\');
        $filePath = FCPATH . $relativePath;
        if ($relativePath === '' || strpos(str_replace('\\', '/', $relativePath), 'assets/app-assets/uploads/') !== 0 || !is_file($filePath)) {
            show_error('Dokumen tidak ditemukan.', 404);
        }

        $mimeType = trim((string) ($document['file_mime_type'] ?? '')) ?: 'application/octet-stream';
        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . filesize($filePath));
        header('Content-Disposition: inline; filename="' . str_replace('"', '', basename((string) ($document['file_name'] ?? 'document'))) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
        exit;
    }

    public function pdf()
    {
        if (!$this->session->has_userdata('is_Loggin')) {
            show_error('Akses tidak diizinkan.', 403);
        }

        $idSpt = (int) $this->input->get('id_spt');
        $spt = $idSpt > 0 ? $this->M_spt->getSptDetailById($idSpt) : null;
        if (!$spt || !$this->canAccessSpt($spt)) {
            show_error('Akses tidak diizinkan.', 403);
        }

        if (($spt['status_biaya'] ?? '') !== 'Selesai') {
            show_error('PDF belum tersedia karena perkiraan biaya belum selesai.', 409);
        }

        $filePath = $this->sptPdfFilePath($spt);
        $templatePath = APPPATH . 'views/spt/pdf.php';
        $templateIsNewer = is_file($templatePath)
            && (!is_file($filePath) || filemtime($templatePath) > filemtime($filePath));
        if ((!is_file($filePath) || $templateIsNewer) && !$this->generateSptPdf($idSpt, $spt)) {
            show_error('PDF SPT gagal dibuat.', 500);
        }
        if (is_file($filePath)) {
            $this->M_spt->upsertGeneratedPdfDocument(
                $idSpt,
                $this->sptPdfFileName($spt),
                'assets/app-assets/uploads/spt_pdf/' . $this->sptPdfFileName($spt),
                filesize($filePath),
                (int) $this->session->userdata('id_user')
            );
        }

        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        $download = $this->input->get('download') === '1';
        header('Content-Type: application/pdf');
        header('Content-Length: ' . filesize($filePath));
        header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . str_replace('"', '', $this->sptPdfFileName($spt)) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
        exit;
    }

    private function renameSptHistoryFiles(array $spt, array $documents)
    {
        $patientName = $this->sanitizeFilePart($spt['nama_pasien'] ?? 'pasien');
        $birthDate = !empty($spt['tanggal_lahir']) && strtotime($spt['tanggal_lahir']) !== false
            ? date('d-m-Y', strtotime($spt['tanggal_lahir']))
            : 'tanpa-tanggal-lahir';
        $moves = [];
        $renamedDocuments = [];
        $renamedByPath = [];
        $usedTargets = [];

        $rename = function ($relativePath, $displayName, $documentId = 0) use (&$moves, &$renamedByPath, &$usedTargets, $patientName, $birthDate) {
            $relativePath = ltrim((string) $relativePath, '/\\');
            if ($relativePath === '') {
                return null;
            }

            $sourceKey = strtolower(str_replace('\\', '/', $relativePath));
            if (isset($renamedByPath[$sourceKey])) {
                return $renamedByPath[$sourceKey];
            }

            $sourcePath = FCPATH . $relativePath;
            if (!is_file($sourcePath)) {
                return null;
            }

            $normalizedPath = strtolower(str_replace('\\', '/', $relativePath));
            $isGeneratedPdf = pathinfo($relativePath, PATHINFO_EXTENSION) !== ''
                && strtolower(pathinfo($relativePath, PATHINFO_EXTENSION)) === 'pdf'
                && strpos($normalizedPath, 'assets/app-assets/uploads/spt_pdf/') === 0;
            if ($isGeneratedPdf) {
                $historyDirectory = FCPATH . 'assets/app-assets/uploads/spt_pdf/history';
                if (!is_dir($historyDirectory) && !mkdir($historyDirectory, 0775, true) && !is_dir($historyDirectory)) {
                    return false;
                }

                $historyFileName = 'SPT - ' . ($patientName !== '' ? $patientName : 'Dokumen') . ' - ' . $birthDate
                    . ' - histori-' . date('YmdHis') . '-' . (int) $documentId . '.pdf';
                $historyPath = $historyDirectory . DIRECTORY_SEPARATOR . $historyFileName;
                $counter = 1;
                while (is_file($historyPath)) {
                    $historyFileName = 'SPT - ' . ($patientName !== '' ? $patientName : 'Dokumen') . ' - ' . $birthDate
                        . ' - histori-' . date('YmdHis') . '-' . (int) $documentId . '-' . $counter . '.pdf';
                    $historyPath = $historyDirectory . DIRECTORY_SEPARATOR . $historyFileName;
                    $counter++;
                }

                if (!rename($sourcePath, $historyPath)) {
                    return false;
                }

                $result = [
                    'file_name' => $historyFileName,
                    'file_path' => 'assets/app-assets/uploads/spt_pdf/history/' . $historyFileName
                ];
                $renamedByPath[$sourceKey] = $result;
                $moves[] = [
                    'old' => $sourcePath,
                    'new' => $historyPath
                ];
                return $result;
            }

            $directory = dirname($relativePath);
            $originalName = basename((string) $displayName);
            if ($originalName === '' || $originalName === '.') {
                $originalName = basename($relativePath);
            }
            $originalBaseName = $this->sanitizeFilePart(pathinfo($originalName, PATHINFO_FILENAME));
            $originalExtension = $this->sanitizeFilePart(pathinfo($originalName, PATHINFO_EXTENSION));
            $safeOriginalName = $originalBaseName . ($originalExtension !== 'dokumen' ? '.' . $originalExtension : '');
            $targetName = 'edit_' . $patientName . '_' . $birthDate . '_' . $safeOriginalName;
            $targetRelativePath = ($directory === '.' ? '' : $directory . '/') . $targetName;
            $targetPath = FCPATH . $targetRelativePath;
            $counter = 1;
            while (isset($usedTargets[strtolower($targetRelativePath)]) || is_file($targetPath)) {
                $extension = pathinfo($targetName, PATHINFO_EXTENSION);
                $baseName = pathinfo($targetName, PATHINFO_FILENAME);
                $candidate = $baseName . '_' . $counter . ($extension !== '' ? '.' . $extension : '');
                $targetRelativePath = ($directory === '.' ? '' : $directory . '/') . $candidate;
                $targetPath = FCPATH . $targetRelativePath;
                $counter++;
            }

            if (!rename($sourcePath, $targetPath)) {
                return false;
            }

            $result = [
                'file_name' => basename($targetRelativePath),
                'file_path' => $targetRelativePath
            ];
            $renamedByPath[$sourceKey] = $result;
            $usedTargets[strtolower($targetRelativePath)] = true;
            $moves[] = [
                'old' => $sourcePath,
                'new' => $targetPath
            ];
            return $result;
        };

        foreach ($documents as $document) {
            $result = $rename($document['file_path'] ?? '', $document['file_name'] ?? 'document', $document['id_dokumen'] ?? 0);
            if ($result === false) {
                $this->restoreSptHistoryFiles($moves);
                return false;
            }
            if ($result !== null) {
                $result['id_dokumen'] = (int) $document['id_dokumen'];
                $renamedDocuments[] = $result;
            }
        }

        $legacy = $rename($spt['file_path'] ?? '', $spt['file_name'] ?? 'document');
        if ($legacy === false) {
            $this->restoreSptHistoryFiles($moves);
            return false;
        }

        return [
            'documents' => $renamedDocuments ?? [],
            'legacy' => $legacy,
            'moves' => $moves
        ];
    }

    private function restoreSptHistoryFiles(array $moves)
    {
        for ($index = count($moves) - 1; $index >= 0; $index--) {
            $move = $moves[$index];
            if (is_file($move['new']) && !is_file($move['old'])) {
                @rename($move['new'], $move['old']);
            }
        }
    }

    private function sanitizeFilePart($value)
    {
        $value = trim((string) $value);
        $value = preg_replace('/[^A-Za-z0-9_-]+/', '_', $value);
        $value = trim((string) $value, '_');
        return $value !== '' ? $value : 'dokumen';
    }

    public function cleanup_old_spt()
    {
        $this->output->set_content_type('application/json');

        if ($this->input->method() !== 'post') {
            return $this->output
                ->set_status_header(405)
                ->set_output(json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan.']));
        }

        $lockPath = APPPATH . 'cache/spt_cleanup.lock';
        $lockExisted = is_file($lockPath);
        $lastRunAt = $lockExisted ? @filemtime($lockPath) : false;
        $lockHandle = @fopen($lockPath, 'c+');

        if (!$lockHandle) {
            log_message('error', 'SPT cleanup gagal membuka lock file.');
            return $this->output
                ->set_status_header(500)
                ->set_output(json_encode(['success' => false, 'message' => 'Cleanup SPT tidak dapat dijalankan.']));
        }

        if (!@flock($lockHandle, LOCK_EX | LOCK_NB)) {
            fclose($lockHandle);
            return $this->output->set_output(json_encode([
                'success' => true,
                'status' => 'skipped',
                'has_more' => false,
                'deleted_count' => 0
            ]));
        }

        try {
            if ($lastRunAt !== false && (time() - $lastRunAt) < 86400) {
                return $this->output->set_output(json_encode([
                    'success' => true,
                    'status' => 'throttled',
                    'has_more' => false,
                    'deleted_count' => 0
                ]));
            }

            $result = $this->M_spt->cleanupOldSpt(
                date('Y-m-d H:i:s', strtotime('-90 days')),
                date('Y-m-d H:i:s', strtotime('-14 days')),
                50
            );

            if (empty($result['success'])) {
                log_message('error', 'SPT cleanup gagal saat menghapus data database.');
                return $this->output
                    ->set_status_header(500)
                    ->set_output(json_encode(['success' => false, 'message' => 'Cleanup SPT gagal.']));
            }

            $uploadRoot = realpath(FCPATH . 'assets/app-assets/uploads');
            $failedFiles = [];
            if ($uploadRoot !== false) {
                $rootPrefix = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $uploadRoot), DIRECTORY_SEPARATOR)
                    . DIRECTORY_SEPARATOR;

                foreach (($result['file_paths'] ?? []) as $relativePath) {
                    $candidate = FCPATH . ltrim((string) $relativePath, '/\\');
                    if (!file_exists($candidate)) {
                        continue;
                    }

                    $resolvedPath = realpath($candidate);
                    $resolvedPrefix = $resolvedPath === false
                        ? ''
                        : rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $resolvedPath), DIRECTORY_SEPARATOR)
                            . DIRECTORY_SEPARATOR;

                    if ($resolvedPath === false || stripos($resolvedPrefix, $rootPrefix) !== 0) {
                        $failedFiles[] = (string) $relativePath;
                        log_message('error', 'SPT cleanup menolak path file di luar folder upload: ' . $relativePath);
                        continue;
                    }

                    if (is_file($resolvedPath) && !@unlink($resolvedPath)) {
                        $failedFiles[] = (string) $relativePath;
                        log_message('error', 'SPT cleanup gagal menghapus file: ' . $relativePath);
                    }
                }
            } elseif (!empty($result['file_paths'])) {
                $failedFiles = array_values(array_unique(array_map('strval', $result['file_paths'])));
                log_message('error', 'SPT cleanup tidak dapat menemukan folder upload untuk penghapusan file.');
            }

            if (empty($result['has_more'])) {
                @touch($lockPath);
            }

            if (!empty($result['spt_ids'])) {
                log_message('info', 'SPT cleanup menghapus ' . count($result['spt_ids']) . ' record SPT beserta data terkait.');
            }

            return $this->output->set_output(json_encode([
                'success' => true,
                'status' => 'completed',
                'has_more' => !empty($result['has_more']),
                'deleted_count' => count($result['spt_ids'] ?? []),
                'failed_files' => $failedFiles
            ]));
        } finally {
            @flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    public function simpan()
    {
        $this->output->set_content_type('application/json');

        if ($this->input->method() !== 'post') {
            return $this->output
                ->set_status_header(405)
                ->set_output(json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan.']));
        }

        if (!in_array((int) $this->session->userdata('is_role'), [1, 3], true)) {
            return $this->output
                ->set_status_header(403)
                 ->set_output(json_encode(['success' => false, 'message' => 'Hanya Perawat atau Superadmin yang dapat membuat SPT.']));
        }

        $idPasien = (int) $this->input->post('id_pasien');
        $noRekamMedis = trim((string) $this->input->post('no_rekam_medis', true));
        $namaKaryawan = trim((string) $this->input->post('nama_karyawan', true));
        $noPegawai = trim((string) $this->input->post('no_pegawai', true));
        $statusKaryawan = trim((string) $this->input->post('status_karyawan', true));
        $jaminan = trim((string) $this->input->post('jaminan', true));
        $diagnosa = trim((string) $this->input->post('diagnosa', true));
        $dpjp = trim((string) $this->input->post('dpjp', true));
        $namaPembuat = trim((string) $this->input->post('nama_pembuat', true));
        $action = trim((string) $this->input->post('spt_action', true));
        $pemeriksaan = $this->input->post('pemeriksaan');
        $indikasi = $this->input->post('indikasi');
        $allowedStatuses = ['', 'Karyawan', 'Istri', 'Suami', 'Anak'];

        if ($idPasien < 1 || !$this->M_pasien->get_pasien_by_id($idPasien)) {
            return $this->output->set_status_header(422)->set_output(json_encode([
                'success' => false,
                'message' => 'Nama pasien wajib dipilih.'
            ]));
        }

        if (!preg_match('/^\d{1,8}$/', $noRekamMedis)) {
            return $this->output->set_status_header(422)->set_output(json_encode([
                'success' => false,
                'message' => 'No. Rekam Medis wajib berupa angka maksimal 8 digit.'
            ]));
        }

        if ($jaminan === '' || strlen($jaminan) > 100 || $diagnosa === '' || strlen($diagnosa) > 65535 || $dpjp === '' || strlen($dpjp) > 150) {
            return $this->output->set_status_header(422)->set_output(json_encode([
                'success' => false,
                'message' => 'Jaminan, Diagnosa, dan DPJP wajib diisi sesuai batas karakter.'
            ]));
        }

        if ($namaPembuat === '' || strlen($namaPembuat) > 100) {
            return $this->output->set_status_header(422)->set_output(json_encode([
                'success' => false,
                'message' => 'Nama Pembuat SPT wajib diisi maksimal 100 karakter.'
            ]));
        }

        if (!in_array($statusKaryawan, $allowedStatuses, true) || strlen($namaKaryawan) > 150 || strlen($noPegawai) > 100) {
            return $this->output->set_status_header(422)->set_output(json_encode([
                'success' => false,
                'message' => 'Data karyawan tidak valid.'
            ]));
        }

        if (!in_array($action, ['draft', 'submit'], true) || !is_array($pemeriksaan) || !is_array($indikasi) || count($pemeriksaan) < 1 || count($pemeriksaan) !== count($indikasi)) {
            return $this->output->set_status_header(422)->set_output(json_encode([
                'success' => false,
                'message' => 'Minimal satu baris Pemeriksaan/Tindakan dan Indikasi wajib diisi.'
            ]));
        }

        $details = [];
        foreach ($pemeriksaan as $index => $value) {
            $pemeriksaanValue = trim((string) $this->security->xss_clean($value));
            $indikasiValue = trim((string) $this->security->xss_clean($indikasi[$index] ?? ''));
            if ($pemeriksaanValue === '' || $indikasiValue === '' || strlen($pemeriksaanValue) > 65535 || strlen($indikasiValue) > 65535) {
                return $this->output->set_status_header(422)->set_output(json_encode([
                    'success' => false,
                    'message' => 'Setiap baris Pemeriksaan/Tindakan dan Indikasi wajib diisi.'
                ]));
            }
            $details[] = [
                'pemeriksaan_tindakan' => $pemeriksaanValue,
                'indikasi' => $indikasiValue,
                'urutan' => count($details) + 1
            ];
        }

        $sptData = [
            'id_pasien' => $idPasien,
            'no_rekam_medis' => $noRekamMedis,
            'nama_karyawan' => $namaKaryawan !== '' ? $namaKaryawan : null,
            'no_pegawai' => $noPegawai !== '' ? $noPegawai : null,
            'status_karyawan' => $statusKaryawan !== '' ? $statusKaryawan : null,
            'jaminan' => $jaminan,
            'diagnosa' => $diagnosa,
            'dpjp' => $dpjp,
            'nama_pembuat' => $namaPembuat,
            'status_spt' => $action === 'submit' ? 'Menunggu' : 'Draft',
            'status_biaya' => 'Belum Diisi',
            'perkiraan_biaya_total' => 0,
            'NA' => 'N',
            'file_name' => null,
            'file_path' => null,
            'file_extension' => null,
            'file_mime_type' => null,
            'file_size' => null,
            'created_by' => (int) $this->session->userdata('id_user')
        ];

        $idSpt = $this->M_spt->insertStructuredSpt($sptData, $details);
        if (!$idSpt) {
            return $this->output->set_status_header(500)->set_output(json_encode([
                'success' => false,
                'message' => 'Data SPT gagal disimpan.'
            ]));
        }

        if ($action === 'submit') {
            $this->notifySptChange($idSpt, 'spt_baru', 'SPT baru', 'Data SPT baru menunggu diproses Admin.', 'spt:' . $idSpt . ':spt_baru');
        }

        return $this->output->set_output(json_encode([
            'success' => true,
            'message' => $action === 'submit' ? 'SPT berhasil diajukan ke Admin.' : 'SPT berhasil disimpan sebagai Draft.',
            'id_spt' => $idSpt,
            'status_spt' => $sptData['status_spt']
        ]));
    }

    public function update_draft()
    {
        $this->output->set_content_type('application/json');

        if ($this->input->method() !== 'post') {
            return $this->output->set_status_header(405)->set_output(json_encode([
                'success' => false,
                'message' => 'Metode request tidak diizinkan.'
            ]));
        }

        $role = (int) $this->session->userdata('is_role');
        $userId = (int) $this->session->userdata('id_user');
        if (!in_array($role, [1, 3], true)) {
            return $this->output->set_status_header(403)->set_output(json_encode([
                'success' => false,
                'message' => 'Hanya Perawat atau Superadmin yang dapat mengedit Draft SPT.'
            ]));
        }

        $idSpt = (int) $this->input->post('id_spt');
        $spt = $idSpt > 0 ? $this->M_spt->getActiveSptById($idSpt) : null;
        if (!$spt || (int) ($spt['created_by'] ?? 0) !== $userId || ($spt['status_spt'] ?? '') !== 'Draft') {
            return $this->output->set_status_header(422)->set_output(json_encode([
                'success' => false,
                'message' => 'SPT Draft tidak ditemukan atau tidak dapat diedit.'
            ]));
        }

        $idPasien = (int) $this->input->post('id_pasien');
        $noRekamMedis = trim((string) $this->input->post('no_rekam_medis', true));
        $namaKaryawan = trim((string) $this->input->post('nama_karyawan', true));
        $noPegawai = trim((string) $this->input->post('no_pegawai', true));
        $statusKaryawan = trim((string) $this->input->post('status_karyawan', true));
        $jaminan = trim((string) $this->input->post('jaminan', true));
        $diagnosa = trim((string) $this->input->post('diagnosa', true));
        $dpjp = trim((string) $this->input->post('dpjp', true));
        $namaPembuat = trim((string) $this->input->post('nama_pembuat', true));
        $pemeriksaan = $this->input->post('pemeriksaan');
        $indikasi = $this->input->post('indikasi');
        $allowedStatuses = ['', 'Karyawan', 'Istri', 'Suami', 'Anak'];

        if ($idPasien < 1 || !$this->M_pasien->get_pasien_by_id($idPasien)) {
            return $this->output->set_status_header(422)->set_output(json_encode(['success' => false, 'message' => 'Nama pasien wajib dipilih.']));
        }
        if (!preg_match('/^\d{1,8}$/', $noRekamMedis)) {
            return $this->output->set_status_header(422)->set_output(json_encode(['success' => false, 'message' => 'No. Rekam Medis wajib berupa angka maksimal 8 digit.']));
        }
        if ($jaminan === '' || strlen($jaminan) > 100 || $diagnosa === '' || strlen($diagnosa) > 65535 || $dpjp === '' || strlen($dpjp) > 150) {
            return $this->output->set_status_header(422)->set_output(json_encode(['success' => false, 'message' => 'Jaminan, Diagnosa, dan DPJP wajib diisi sesuai batas karakter.']));
        }
        if ($namaPembuat === '' || strlen($namaPembuat) > 100) {
            return $this->output->set_status_header(422)->set_output(json_encode(['success' => false, 'message' => 'Nama Pembuat SPT wajib diisi maksimal 100 karakter.']));
        }
        if (!in_array($statusKaryawan, $allowedStatuses, true) || strlen($namaKaryawan) > 150 || strlen($noPegawai) > 100) {
            return $this->output->set_status_header(422)->set_output(json_encode(['success' => false, 'message' => 'Data karyawan tidak valid.']));
        }
        if (!is_array($pemeriksaan) || !is_array($indikasi) || count($pemeriksaan) < 1 || count($pemeriksaan) !== count($indikasi)) {
            return $this->output->set_status_header(422)->set_output(json_encode(['success' => false, 'message' => 'Minimal satu baris Pemeriksaan/Tindakan dan Indikasi wajib diisi.']));
        }

        $details = [];
        foreach ($pemeriksaan as $index => $value) {
            $pemeriksaanValue = trim((string) $this->security->xss_clean($value));
            $indikasiValue = trim((string) $this->security->xss_clean($indikasi[$index] ?? ''));
            if ($pemeriksaanValue === '' || $indikasiValue === '' || strlen($pemeriksaanValue) > 65535 || strlen($indikasiValue) > 65535) {
                return $this->output->set_status_header(422)->set_output(json_encode(['success' => false, 'message' => 'Setiap baris Pemeriksaan/Tindakan dan Indikasi wajib diisi.']));
            }
            $details[] = ['pemeriksaan_tindakan' => $pemeriksaanValue, 'indikasi' => $indikasiValue, 'urutan' => count($details) + 1];
        }

        $updated = $this->M_spt->updateDraftSpt($idSpt, $userId, [
            'id_pasien' => $idPasien,
            'no_rekam_medis' => $noRekamMedis,
            'nama_karyawan' => $namaKaryawan !== '' ? $namaKaryawan : null,
            'no_pegawai' => $noPegawai !== '' ? $noPegawai : null,
            'status_karyawan' => $statusKaryawan !== '' ? $statusKaryawan : null,
            'jaminan' => $jaminan,
            'diagnosa' => $diagnosa,
            'dpjp' => $dpjp,
            'nama_pembuat' => $namaPembuat
        ], $details);

        if (!$updated) {
            return $this->output->set_status_header(500)->set_output(json_encode(['success' => false, 'message' => 'Perubahan Draft SPT gagal disimpan.']));
        }

        return $this->output->set_output(json_encode(['success' => true, 'message' => 'Draft SPT berhasil diperbarui.', 'id_spt' => $idSpt]));
    }

    public function tambah_catatan()
    {
        $this->output->set_content_type('application/json');

        $idSpt = (int) $this->input->post('id_spt');
        $noteName = trim((string) $this->input->post('nama_catatan', true));
        $note = trim((string) $this->input->post('catatan', true));
        $userId = (int) $this->session->userdata('id_user');

        if ($idSpt < 1 || $noteName === '' || $note === '') {
            return $this->output
                ->set_status_header(400)
                ->set_output(json_encode(['success' => false, 'message' => 'SPT, nama catatan, dan isi catatan wajib diisi.']));
        }

        if (!$this->M_spt->activeSptExists($idSpt, $this->getSptOwnerFilter())) {
            return $this->output
                ->set_status_header(404)
                ->set_output(json_encode(['success' => false, 'message' => 'Data SPT tidak ditemukan.']));
        }

        $idCatatan = $this->M_spt->insertNote($idSpt, $noteName, $note, $userId);
        if (!$idCatatan) {
            return $this->output
                ->set_status_header(500)
                ->set_output(json_encode(['success' => false, 'message' => 'Catatan gagal disimpan.']));
        }

        $this->notifySptChange(
            $idSpt,
            'catatan_baru',
            'Catatan SPT baru',
            'Catatan baru ditambahkan pada SPT dengan Nama Pasien.',
            'spt:' . $idSpt . ':catatan_baru:' . $idCatatan
        );

        return $this->output->set_output(json_encode([
            'success' => true,
            'message' => 'Catatan berhasil disimpan.'
        ]));
    }

    public function submit_draft()
    {
        $this->output->set_content_type('application/json');

        if ($this->input->method() !== 'post') {
            return $this->output
                ->set_status_header(405)
                ->set_output(json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan.']));
        }

        $userId = (int) $this->session->userdata('id_user');
        if (!in_array((int) $this->session->userdata('is_role'), [1, 3], true)) {
            return $this->output
                ->set_status_header(403)
                 ->set_output(json_encode(['success' => false, 'message' => 'Hanya Perawat atau Superadmin yang dapat mengajukan SPT.']));
        }

        $idSpt = (int) $this->input->post('id_spt');
        if ($idSpt < 1 || !$this->M_spt->activeSptExists($idSpt, $userId)) {
            return $this->output
                ->set_status_header(404)
                ->set_output(json_encode(['success' => false, 'message' => 'Data SPT tidak ditemukan.']));
        }

        if (!$this->M_spt->submitDraft($idSpt, $userId)) {
            return $this->output
                ->set_status_header(409)
                ->set_output(json_encode(['success' => false, 'message' => 'SPT sudah diajukan atau tidak dapat diajukan.']));
        }

        $this->notifySptChange(
            $idSpt,
            'spt_baru',
            'SPT baru',
            'Data SPT draft telah diajukan dan menunggu diproses Admin.',
            'spt:' . $idSpt . ':spt_baru'
        );

        return $this->output->set_output(json_encode([
            'success' => true,
            'message' => 'SPT berhasil diajukan ke Admin.'
        ]));
    }

    public function get_catatan()
    {
        $this->output->set_content_type('application/json');

        $idSpt = (int) $this->input->get_post('id_spt');
        if ($idSpt < 1 || !$this->M_spt->activeSptExists($idSpt, $this->getSptOwnerFilter())) {
            return $this->output
                ->set_status_header(404)
                ->set_output(json_encode(['success' => false, 'message' => 'Data SPT tidak ditemukan.']));
        }

        return $this->output->set_output(json_encode([
            'success' => true,
            'notes'   => $this->serializeNotes($this->M_spt->getNotesBySptIds([$idSpt]))
        ]));
    }

    private function serializeNotes(array $notes)
    {
        return array_map(static function ($note) {
            $updatedAt = !empty($note['updated_at']) ? $note['updated_at'] : ($note['created_at'] ?? null);
            $edited = !empty($note['updated_at'])
                && (string) $note['updated_at'] !== (string) ($note['created_at'] ?? '');

            return [
                'id'      => (int) $note['id_catatan'],
                'userId'  => (int) $note['created_by'],
                'user'    => $note['username'] ?? 'User',
                'name'    => $note['nama_catatan'] ?? '',
                'text'    => $note['catatan'],
                'createdAt' => $note['created_at'] ?? null,
                'date'    => !empty($updatedAt) ? date('d-m-Y H:i', strtotime($updatedAt)) : '-',
                'edited'  => $edited,
                'deleted' => ($note['NA'] ?? 'N') === 'Y'
            ];
        }, $notes);
    }

    public function update_catatan()
    {
        $this->output->set_content_type('application/json');

        $idCatatan = (int) $this->input->post('id_catatan');
        $note = trim((string) $this->input->post('catatan', true));
        $userId = (int) $this->session->userdata('id_user');

        if ($idCatatan < 1 || $note === '') {
            return $this->output
                ->set_status_header(400)
                ->set_output(json_encode(['success' => false, 'message' => 'Data catatan tidak valid.']));
        }

        if (!$this->M_spt->ownedActiveNoteExists($idCatatan, $userId)) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'message' => 'Anda tidak memiliki akses ke catatan ini.']));
        }

        $updated = $this->M_spt->updateNote($idCatatan, $note, $userId);
        if ($updated) {
            $noteName = $this->M_spt->getNoteNameById($idCatatan);
            $username = trim((string) $this->session->userdata('username'));
            $this->notifySptChange(
                $this->M_spt->getSptIdByNoteId($idCatatan),
                'catatan_diubah',
                'Catatan SPT diubah',
                'Catatan SPT diubah oleh ' . ($noteName !== '' ? $noteName : 'tidak diketahui')
                    . ' - ' . ($username !== '' ? $username : 'user'),
                'spt:catatan:' . $idCatatan . ':diubah:' . date('YmdHis')
            );
        }
        return $this->output
            ->set_status_header($updated ? 200 : 500)
            ->set_output(json_encode([
                'success' => (bool) $updated,
                'message' => $updated ? 'Catatan berhasil diubah.' : 'Catatan gagal diubah.'
            ]));
    }

    public function hapus_catatan()
    {
        $this->output->set_content_type('application/json');

        $idCatatan = (int) $this->input->post('id_catatan');
        $userId = (int) $this->session->userdata('id_user');

        if ($idCatatan < 1) {
            return $this->output
                ->set_status_header(400)
                ->set_output(json_encode(['success' => false, 'message' => 'Data catatan tidak valid.']));
        }

        if (!$this->M_spt->ownedActiveNoteExists($idCatatan, $userId)) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'message' => 'Anda tidak memiliki akses ke catatan ini.']));
        }

        $deleted = $this->M_spt->deleteNote($idCatatan, $userId);
        if ($deleted) {
            $noteName = $this->M_spt->getNoteNameById($idCatatan);
            $username = trim((string) $this->session->userdata('username'));
            $this->notifySptChange(
                $this->M_spt->getSptIdByNoteId($idCatatan),
                'catatan_dihapus',
                'Catatan SPT dihapus',
                'Catatan SPT dihapus oleh ' . ($noteName !== '' ? $noteName : 'tidak diketahui')
                    . ' - ' . ($username !== '' ? $username : 'user'),
                'spt:catatan:' . $idCatatan . ':dihapus:' . date('YmdHis')
            );
        }
        return $this->output
            ->set_status_header($deleted ? 200 : 500)
            ->set_output(json_encode([
                'success' => (bool) $deleted,
                'message' => $deleted ? 'Catatan berhasil dihapus.' : 'Catatan gagal dihapus.'
            ]));
    }

    public function update_status()
    {
        $this->output->set_content_type('application/json');

        if (!in_array((int) $this->session->userdata('is_role'), [1, 2, 5], true)) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengubah status SPT.'
                ]));
        }

        $idSpt = (int) $this->input->post('id_spt');
        $action = $this->input->post('action', true);
        $nama = trim((string) $this->input->post('nama', true));
        $allowedActions = ['follow-up', 'acc', 'not-acc'];

        if ($idSpt < 1 || !in_array($action, $allowedActions, true)) {
            return $this->output
                ->set_status_header(400)
                ->set_output(json_encode([
                    'success' => false,
                    'message' => 'Data aksi SPT tidak valid.'
                ]));
        }

        if ($action === 'not-acc' && (int) $this->session->userdata('is_role') !== 2) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode([
                    'success' => false,
                    'message' => 'Hanya Admin role 2 yang dapat memberikan status Tidak ACC.'
                ]));
        }

        if ($nama === '') {
            return $this->output
                ->set_status_header(400)
                ->set_output(json_encode([
                    'success' => false,
                    'message' => 'Nama wajib diisi.'
                ]));
        }

        if (!$this->M_spt->isReadyForAdminAction($idSpt)) {
            return $this->output
                ->set_status_header(409)
                ->set_output(json_encode([
                    'success' => false,
                    'message' => 'Aksi Admin belum dapat dilakukan. Dokumen SPT dan perkiraan biaya harus lengkap terlebih dahulu.'
                ]));
        }

        $updated = $this->M_spt->updateStatus(
            $idSpt,
            $action,
            (int) $this->session->userdata('id_user'),
            $nama
        );

        if (!$updated) {
            return $this->output
                ->set_status_header(404)
                ->set_output(json_encode([
                    'success' => false,
                    'message' => 'Data SPT tidak ditemukan atau gagal diperbarui.'
                ]));
        }

        $this->notifySptChange(
            $idSpt,
            $action === 'follow-up' ? 'spt_follow_up' : ($action === 'not-acc' ? 'spt_not_acc' : 'spt_acc'),
            $action === 'follow-up' ? 'SPT di-follow up' : ($action === 'not-acc' ? 'SPT tidak di-ACC' : 'SPT di-ACC'),
            $action === 'follow-up'
                ? 'Status follow-up SPT diperbarui pada pasien.'
                : ($action === 'not-acc' ? 'Status Tidak ACC SPT diperbarui pada pasien.' : 'Status ACC SPT diperbarui pada pasien.'),
            'spt:' . $idSpt . ':' . $action
        );

        return $this->output->set_output(json_encode([
            'success' => true,
            'message' => $action === 'follow-up'
                ? 'Data berhasil di-follow up.'
                : ($action === 'not-acc' ? 'Data berhasil diberi status Tidak ACC.' : 'Data berhasil di-ACC.')
        ]));
    }

    public function cancel_spt()
    {
        $this->output->set_content_type('application/json');

        if ($this->input->method() !== 'post') {
            return $this->output
                ->set_status_header(405)
                ->set_output(json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan.']));
        }

        if ((int) $this->session->userdata('is_role') !== 2) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'message' => 'Hanya Admin yang dapat membatalkan SPT.']));
        }

        $idSpt = (int) $this->input->post('id_spt');
        $namaPjPembatalan = trim((string) $this->input->post('nama_pj_pembatalan', true));
        $alasanPembatalan = trim((string) $this->input->post('alasan_pembatalan', true));

        if ($idSpt < 1 || $namaPjPembatalan === '' || $alasanPembatalan === '') {
            return $this->output
                ->set_status_header(422)
                ->set_output(json_encode(['success' => false, 'message' => 'Nama PJ dan alasan pembatalan wajib diisi.']));
        }

        $spt = $this->M_spt->getActiveSptById($idSpt);
        if (!$spt) {
            return $this->output
                ->set_status_header(404)
                ->set_output(json_encode(['success' => false, 'message' => 'Data SPT tidak ditemukan.']));
        }

        if (($spt['status_spt'] ?? '') === 'Dibatalkan') {
            return $this->output
                ->set_status_header(409)
                ->set_output(json_encode(['success' => false, 'message' => 'SPT sudah dibatalkan sebelumnya.']));
        }

        $updated = $this->M_spt->cancelSpt(
            $idSpt,
            $namaPjPembatalan,
            $alasanPembatalan,
            (int) $this->session->userdata('id_user')
        );

        if (!$updated) {
            return $this->output
                ->set_status_header(409)
                ->set_output(json_encode(['success' => false, 'message' => 'SPT gagal dibatalkan atau sudah dibatalkan sebelumnya.']));
        }

        $this->notifySptChange(
            $idSpt,
            'spt_dibatalkan',
            'SPT dibatalkan',
            'SPT dibatalkan oleh Admin.',
            'spt:' . $idSpt . ':dibatalkan'
        );

        return $this->output->set_output(json_encode([
            'success' => true,
            'message' => 'SPT berhasil dibatalkan.'
        ]));
    }

    public function update_admin_cost()
    {
        $this->output->set_content_type('application/json');

        if ($this->input->method() !== 'post') {
            return $this->output
                ->set_status_header(405)
                ->set_output(json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan.']));
        }

        if (!in_array((int) $this->session->userdata('is_role'), [1, 2, 5], true)) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'message' => 'Hanya Admin atau Superadmin yang dapat mengisi perkiraan biaya.']));
        }

        $idSpt = (int) $this->input->post('id_spt');
        $costs = $this->input->post('biaya');
        $namaBiaya = trim((string) $this->input->post('nama_biaya', true));
        if ($idSpt < 1 || !is_array($costs)) {
            return $this->output
                ->set_status_header(400)
                ->set_output(json_encode(['success' => false, 'message' => 'Data perkiraan biaya tidak valid.']));
        }

        $result = $this->M_spt->saveAdminCost(
            $idSpt,
            (int) $this->session->userdata('id_user'),
            $costs,
            $namaBiaya
        );

        if (!$result['success']) {
            return $this->output
                ->set_status_header(409)
                ->set_output(json_encode($result));
        }

        $pdfSptId = (int) ($result['new_spt_id'] ?? $idSpt);
        $sptForPdf = $this->M_spt->getSptDetailById($pdfSptId);
        $pdfReady = $this->generateSptPdf($pdfSptId, $sptForPdf);
        $result['pdf_ready'] = $pdfReady;
        $result['new_spt_id'] = $pdfSptId;
        if ($pdfReady) {
            $result['pdf_url'] = base_url('spt/pdf?id_spt=' . $pdfSptId);
            $result['pdf_download_url'] = base_url('spt/pdf?id_spt=' . $pdfSptId . '&download=1');
            $this->M_spt_notifications->notifySptOwner(
                $pdfSptId,
                (int) $this->session->userdata('id_user'),
                'spt_biaya_selesai',
                'Perkiraan biaya SPT selesai',
                'Perkiraan biaya SPT telah selesai diisi oleh Admin dan PDF SPT sudah tersedia.',
                'spt:' . $pdfSptId . ':biaya_selesai'
            );
        } else {
            $result['message'] = 'Perkiraan biaya berhasil disimpan, tetapi PDF SPT gagal dibuat.';
        }

        return $this->output->set_output(json_encode($result));
    }

    public function grant_edit_access()
    {
        $this->output->set_content_type('application/json');

        // Alur edit dokumen lama sudah dihentikan. Revisi data pasien memakai endpoint terpisah.
        return $this->output
            ->set_status_header(410)
            ->set_output(json_encode(['success' => false, 'message' => 'Alur edit dokumen lama sudah tidak tersedia.']));

        if (!in_array((int) $this->session->userdata('is_role'), [1, 2, 5], true)) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'message' => 'Anda tidak memiliki akses untuk memberikan izin edit.']));
        }

        $idSpt = (int) $this->input->post('id_spt');
        if ($idSpt < 1) {
            return $this->output
                ->set_status_header(400)
                ->set_output(json_encode(['success' => false, 'message' => 'Data SPT tidak valid.']));
        }

        $result = $this->M_spt->grantEditAccess(
            $idSpt,
            (int) $this->session->userdata('id_user'),
            'dokumen'
        );

        if (!empty($result['success'])) {
            $this->notifySptChange(
                $idSpt,
                'spt_edit_access',
                'Akses edit SPT',
                'Admin atau Superadmin memberikan akses edit dokumen SPT pada pasien.',
                'spt:' . $idSpt . ':edit_access:' . date('YmdHis')
            );
        }

        return $this->output
            ->set_status_header(!empty($result['success']) ? 200 : 400)
            ->set_output(json_encode($result));
    }

    public function grant_patient_revision_access()
    {
        $this->output->set_content_type('application/json');
        if (!in_array((int) $this->session->userdata('is_role'), [1, 2, 5], true)) {
            return $this->output->set_status_header(403)->set_output(json_encode([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk memberikan izin revisi data.'
            ]));
        }

        $idSpt = (int) $this->input->post('id_spt');
        if ($idSpt < 1) {
            return $this->output->set_status_header(400)->set_output(json_encode([
                'success' => false,
                'message' => 'Data SPT tidak valid.'
            ]));
        }

        $result = $this->M_spt->grantEditAccess(
            $idSpt,
            (int) $this->session->userdata('id_user'),
            'data_pasien'
        );
        if (!empty($result['success'])) {
            $this->notifySptChange(
                $idSpt,
                'spt_patient_revision_access',
                'Akses revisi data pasien',
                'Admin atau Superadmin memberikan akses revisi data pasien kepada Perawat.',
                'spt:' . $idSpt . ':patient_revision_access:' . date('YmdHis')
            );
        }

        return $this->output
            ->set_status_header(!empty($result['success']) ? 200 : 400)
            ->set_output(json_encode($result));
    }

    public function edit_access_status()
    {
        $this->output->set_content_type('application/json');

        if (!in_array((int) $this->session->userdata('is_role'), [1, 3], true)) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'message' => 'Anda tidak memiliki akses untuk melihat izin edit.']));
        }

        $idSpt = (int) $this->input->get('id_spt');
        $userId = (int) $this->session->userdata('id_user');
        $access = $this->M_spt->getEditAccessOwner($idSpt, $userId);

        return $this->output->set_output(json_encode([
            'success' => true,
            'active' => !empty($access)
        ]));
    }

    public function patient_revision_detail()
    {
        $this->output->set_content_type('application/json');
        $role = (int) $this->session->userdata('is_role');
        if (!in_array($role, [1, 2, 3, 5], true)) {
            return $this->output->set_status_header(403)->set_output(json_encode([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk melihat histori revisi.'
            ]));
        }

        $idSpt = (int) $this->input->get('id_spt');
        $comparison = $idSpt > 0 ? $this->M_spt->getPatientRevisionComparison($idSpt) : null;
        if (!$comparison) {
            return $this->output->set_status_header(404)->set_output(json_encode([
                'success' => false,
                'message' => 'Histori revisi data pasien tidak ditemukan.'
            ]));
        }

        $newSpt = $comparison['new'];
        if ($role === 3 && (int) ($newSpt['created_by'] ?? 0) !== (int) $this->session->userdata('id_user')) {
            return $this->output->set_status_header(403)->set_output(json_encode([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke histori revisi ini.'
            ]));
        }

        return $this->output->set_output(json_encode(['success' => true, 'data' => $comparison]));
    }

    public function save_patient_revision()
    {
        $this->output->set_content_type('application/json');
        $userId = (int) $this->session->userdata('id_user');
        if (!in_array((int) $this->session->userdata('is_role'), [1, 2, 3, 5], true)) {
            return $this->output->set_status_header(403)->set_output(json_encode([
                'success' => false,
                'message' => 'Hanya Perawat atau pembuat SPT Admin/Superadmin yang dapat menyimpan revisi data pasien.'
            ]));
        }

        $idSpt = (int) $this->input->post('id_spt');
        $access = $this->M_spt->getEditAccessOwner($idSpt, $userId);
        if ($idSpt < 1 || !$access || ($access['edit_type'] ?? '') !== 'data_pasien') {
            return $this->output->set_status_header(403)->set_output(json_encode([
                'success' => false,
                'message' => 'Akses revisi data pasien tidak tersedia atau sudah digunakan.'
            ]));
        }

        $oldSpt = $this->M_spt->getEditSourceByAccess((int) $access['id_akses_edit'], $userId);
        if (!$oldSpt) {
            return $this->output->set_status_header(404)->set_output(json_encode([
                'success' => false,
                'message' => 'Data SPT yang akan direvisi tidak ditemukan.'
            ]));
        }

        // Tanggal lahir adalah data master dari m_pasien dan tidak boleh diubah melalui revisi SPT.
        $fields = ['no_rekam_medis', 'nama_karyawan', 'no_pegawai', 'status_karyawan', 'jaminan', 'diagnosa', 'dpjp'];
        $newSptData = [];
        foreach ($fields as $field) {
            $newSptData[$field] = trim((string) $this->input->post($field, true));
        }
        $allowedStatuses = ['', 'Karyawan', 'Istri', 'Suami', 'Anak'];
        if (!in_array($newSptData['status_karyawan'], $allowedStatuses, true)) {
            return $this->output->set_status_header(422)->set_output(json_encode([
                'success' => false,
                'message' => 'Status karyawan tidak valid.'
            ]));
        }
        $newSptData['status_karyawan'] = $newSptData['status_karyawan'] !== ''
            ? $newSptData['status_karyawan']
            : null;

        $pemeriksaan = $this->input->post('pemeriksaan_tindakan');
        $indikasi = $this->input->post('indikasi');
        if (!is_array($pemeriksaan) || !is_array($indikasi) || count($pemeriksaan) < 1 || count($pemeriksaan) !== count($indikasi)) {
            return $this->output->set_status_header(422)->set_output(json_encode([
                'success' => false,
                'message' => 'Minimal satu detail pemeriksaan wajib diisi.'
            ]));
        }

        $details = [];
        foreach ($pemeriksaan as $index => $value) {
            $pemeriksaanValue = trim((string) $this->security->xss_clean($value));
            $indikasiValue = trim((string) $this->security->xss_clean($indikasi[$index] ?? ''));
            if ($pemeriksaanValue === '' || $indikasiValue === '' || strlen($pemeriksaanValue) > 65535 || strlen($indikasiValue) > 65535) {
                return $this->output->set_status_header(422)->set_output(json_encode([
                    'success' => false,
                    'message' => 'Setiap detail pemeriksaan dan indikasi wajib diisi.'
                ]));
            }
            $details[] = [
                'pemeriksaan_tindakan' => $pemeriksaanValue,
                'indikasi' => $indikasiValue,
                'urutan' => count($details) + 1
            ];
        }

        $newSptId = $this->M_spt->completePatientRevision(
            (int) $idSpt,
            (int) $access['new_spt_id'],
            (int) $access['id_akses_edit'],
            $userId,
            $newSptData,
            $details
        );
        if (!$newSptId) {
            return $this->output->set_status_header(500)->set_output(json_encode([
                'success' => false,
                'message' => 'Revisi data pasien gagal disimpan.'
            ]));
        }

        $revisedSpt = $this->M_spt->getSptDetailById($newSptId);
        $pdfReady = $revisedSpt && ($revisedSpt['status_biaya'] ?? '') === 'Selesai'
            ? $this->generateSptPdf($newSptId, $revisedSpt)
            : false;
        if ($revisedSpt && ($revisedSpt['status_biaya'] ?? '') === 'Selesai' && !$pdfReady) {
            log_message('error', 'Revisi data pasien tersimpan, tetapi PDF SPT gagal diperbarui untuk id_spt: ' . (int) $newSptId);
        }

        $this->notifySptChange(
            $newSptId,
            'spt_patient_revision_completed',
            'Revisi data pasien selesai',
            'Revisi data pasien telah disimpan oleh Perawat.',
            'spt:' . $newSptId . ':patient_revision_completed:' . date('YmdHis')
        );

        return $this->output->set_output(json_encode([
            'success' => true,
            'message' => $pdfReady
                ? 'Revisi data pasien dan PDF berhasil diperbarui.'
                : 'Revisi data pasien berhasil disimpan.' . ($revisedSpt && ($revisedSpt['status_biaya'] ?? '') === 'Selesai' ? ' Namun PDF gagal diperbarui.' : ''),
            'pdf_ready' => (bool) $pdfReady,
            'new_spt_id' => $newSptId
        ]));
    }

    public function get_documents()
    {
        $this->output->set_content_type('application/json');

        $idSpt = (int) $this->input->get('id_spt');
        if ($idSpt < 1 || !$this->M_spt->activeSptExists($idSpt, $this->getSptOwnerFilter())) {
            return $this->output
                ->set_status_header(404)
                ->set_output(json_encode(['success' => false, 'message' => 'Data SPT tidak ditemukan.']));
        }

        return $this->output->set_output(json_encode([
            'success' => true,
            'documents' => $this->M_spt->getDocumentsBySptIds([$idSpt])
        ]));
    }

    public function update_documents()
    {
        $this->output->set_content_type('application/json');

        // Penggantian/penghapusan dokumen lama sudah dihentikan.
        return $this->output
            ->set_status_header(410)
            ->set_output(json_encode(['success' => false, 'message' => 'Perubahan dokumen lama sudah tidak tersedia.']));

        $userId = (int) $this->session->userdata('id_user');
        $idSpt = (int) $this->input->post('id_spt');
        $access = $this->M_spt->getEditAccessOwner($idSpt, $userId);

        if ($idSpt < 1 || !$access) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'message' => 'Akses edit SPT tidak tersedia atau sudah digunakan.']));
        }

        $files = $_FILES['sptDokumenEdit'] ?? null;
        $fileCount = ($files && isset($files['name']) && is_array($files['name']))
            ? count(array_filter($files['name'], static function ($name) { return trim((string) $name) !== ''; }))
            : 0;

        if ($fileCount < 1) {
            return $this->output
                ->set_status_header(400)
                ->set_output(json_encode(['success' => false, 'message' => 'Tambahkan minimal satu dokumen baru untuk proses edit.']));
        }

        if ($fileCount > 5) {
            return $this->output
                ->set_status_header(400)
                ->set_output(json_encode(['success' => false, 'message' => 'Maksimal lima dokumen baru diperbolehkan.']));
        }

        $oldSpt = $this->M_spt->getEditSourceByAccess((int) $access['id_akses_edit'], $userId);
        if (!$oldSpt) {
            return $this->output
                ->set_status_header(404)
                ->set_output(json_encode(['success' => false, 'message' => 'Data SPT yang akan diedit tidak ditemukan.']));
        }
        $oldDocuments = $this->M_spt->getDocumentsBySptIds([$idSpt]);

        $uploadDirectory = FCPATH . 'assets/app-assets/uploads/';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
            return $this->output
                ->set_status_header(500)
                ->set_output(json_encode(['success' => false, 'message' => 'Folder upload dokumen tidak dapat dibuat.']));
        }

        $documents = [];
        $uploadedPaths = [];
        $uploadError = null;
        $maxFileSize = 10 * 1024 * 1024;

        for ($index = 0; $files && isset($files['name'][$index]); $index++) {
            $fileName = trim((string) $files['name'][$index]);
            if ($fileName === '') {
                continue;
            }

            if (($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $uploadError = 'Upload dokumen gagal: ' . $fileName;
                break;
            }

            if ((int) ($files['size'][$index] ?? 0) > $maxFileSize) {
                $uploadError = 'Ukuran dokumen ' . $fileName . ' melebihi 10 MB.';
                break;
            }

            $_FILES['sptDokumenEdit'] = [
                'name'     => $files['name'][$index],
                'type'     => $files['type'][$index],
                'tmp_name' => $files['tmp_name'][$index],
                'error'    => $files['error'][$index],
                'size'     => $files['size'][$index]
            ];
            $this->upload->initialize([
                'upload_path' => $uploadDirectory,
                'allowed_types' => 'pdf|doc|docx',
                'max_size' => 10240,
                'encrypt_name' => true,
                'remove_spaces' => true
            ]);

            if (!$this->upload->do_upload('sptDokumenEdit')) {
                $uploadError = strip_tags($this->upload->display_errors('', ''));
                break;
            }

            $uploadData = $this->upload->data();
            $relativePath = 'assets/app-assets/uploads/' . $uploadData['file_name'];
            $uploadedPaths[] = FCPATH . $relativePath;
            $documents[] = [
                'NA' => 'N',
                'file_name' => $uploadData['orig_name'],
                'file_path' => $relativePath,
                'file_extension' => ltrim($uploadData['file_ext'], '.'),
                'file_mime_type' => $uploadData['file_type'],
                'file_size' => $uploadData['file_size'] * 1024,
                'created_by' => $userId
            ];
        }

        if ($uploadError !== null || count($documents) !== $fileCount) {
            foreach ($uploadedPaths as $uploadedPath) {
                if (is_file($uploadedPath)) { unlink($uploadedPath); }
            }
            return $this->output
                ->set_status_header(400)
                ->set_output(json_encode(['success' => false, 'message' => $uploadError ?: 'Semua dokumen gagal diunggah.']));
        }

        $renamedFiles = $this->renameSptHistoryFiles($oldSpt, $oldDocuments);
        if ($renamedFiles === false) {
            foreach ($uploadedPaths as $uploadedPath) {
                if (is_file($uploadedPath)) { unlink($uploadedPath); }
            }
            return $this->output
                ->set_status_header(500)
                ->set_output(json_encode(['success' => false, 'message' => 'File lama gagal disimpan sebagai histori edit.']));
        }

        $firstDocument = $documents[0];
        $newSptData = [
            'id_pasien' => (int) $oldSpt['id_pasien'],
            'NA' => 'N',
            'file_name' => $firstDocument['file_name'],
            'file_path' => $firstDocument['file_path'],
            'file_extension' => $firstDocument['file_extension'],
            'file_mime_type' => $firstDocument['file_mime_type'],
            'file_size' => $firstDocument['file_size'],
            'jaminan' => $oldSpt['jaminan'],
            'nama_pembuat' => $oldSpt['nama_pembuat'] ?? null,
            'created_by' => (int) $oldSpt['created_by'],
            'status_follow_up' => 0,
            'follow_up_at' => null,
            'follow_up_by' => null,
            'status_acc' => 0,
            'acc_at' => null,
            'acc_by' => null
        ];

        $newSptId = $this->M_spt->completeEditedSpt(
            $idSpt,
            (int) $access['new_spt_id'],
            (int) $access['id_akses_edit'],
            $userId,
            $newSptData,
            $documents,
            $renamedFiles['documents'],
            $renamedFiles['legacy']
        );

        if (!$newSptId) {
            $this->restoreSptHistoryFiles($renamedFiles['moves']);
            foreach ($uploadedPaths as $uploadedPath) {
                if (is_file($uploadedPath)) { unlink($uploadedPath); }
            }
            return $this->output
                ->set_status_header(500)
                ->set_output(json_encode(['success' => false, 'message' => 'Perubahan dokumen gagal disimpan.']));
        }

        $revisedSpt = $this->M_spt->getSptDetailById($newSptId);
        $pdfReady = $revisedSpt && ($revisedSpt['status_biaya'] ?? '') === 'Selesai'
            ? $this->generateSptPdf($newSptId, $revisedSpt)
            : false;

        $this->notifySptChange(
            $newSptId,
            'spt_dokumen_diubah',
            'Dokumen SPT diubah',
            $pdfReady
                ? 'Dokumen SPT dan PDF versi revisi berhasil disimpan.'
                : 'Dokumen SPT baru berhasil dibuat dari proses edit.',
            'spt:' . $newSptId . ':dokumen_diubah:' . date('YmdHis')
        );

        return $this->output->set_output(json_encode([
            'success' => true,
            'pdf_ready' => $pdfReady,
            'message' => $pdfReady
                ? 'Dokumen SPT dan PDF versi revisi berhasil disimpan.'
                : 'Dokumen SPT berhasil diperbarui.'
        ]));
    }

    public function pending_status()
    {
        $this->output->set_content_type('application/json');

        if (!in_array((int) $this->session->userdata('is_role'), [1, 2, 5], true)) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk melihat status pending SPT.'
                ]));
        }

        return $this->output->set_output(json_encode([
            'success'   => true,
            'total_spt' => $this->M_spt->countPendingFollowUpAndAcc()
        ]));
    }

    public function pending_cost_status()
    {
        $this->output->set_content_type('application/json');

        if (!in_array((int) $this->session->userdata('is_role'), [1, 2, 5], true)) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk melihat status biaya pending.'
                ]));
        }

        return $this->output->set_output(json_encode([
            'success'   => true,
            'total_spt' => $this->M_spt->countPendingCostSpt()
        ]));
    }
}
