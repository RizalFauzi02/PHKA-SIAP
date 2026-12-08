<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Spt_public extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('M_spt');
        $this->load->library('spt_document_token');
    }

    public function index()
    {
        $spt = $this->M_spt->getAll(null);
        $sptIds = array_values(array_filter(array_map('intval', array_column($spt, 'id_spt'))));
        $documentsBySpt = [];

        foreach ($this->M_spt->getDocumentsBySptIds($sptIds) as $document) {
            $documentsBySpt[(int) $document['id_spt']][] = $document;
        }

        foreach ($spt as &$row) {
            $idSpt = (int) $row['id_spt'];
            $row['dokumen'] = $documentsBySpt[$idSpt] ?? [];

            if (empty($row['dokumen']) && !empty($row['file_name'])) {
                $row['dokumen'][] = [
                    'file_name' => $row['file_name'],
                    'file_path' => $row['file_path'],
                    'file_extension' => pathinfo($row['file_name'], PATHINFO_EXTENSION)
                ];
            }
        }
        unset($row);

        $this->load->view('spt_public/index', [
            'title' => 'SPT Publik',
            'spt' => $spt
        ]);
    }

    public function document()
    {
        $token = (string) $this->input->get('token', true);
        $payload = $this->spt_document_token->decode($token);
        if (!$payload) {
            $this->renderPublicLinkError(
                'Link Dokumen Tidak Valid',
                'Link dokumen tidak valid atau sudah kedaluwarsa.'
            );
        }

        $spt = $this->M_spt->getActiveSptById($payload['id_spt']);
        if (!$spt) {
            show_error('Data SPT tidak ditemukan.', 404);
        }

        $documents = $this->M_spt->getDocumentsBySptIds([$payload['id_spt']]);
        if (empty($documents) && !empty($spt['file_path'])) {
            $documents[] = [
                'id_dokumen' => 0,
                'file_name' => $spt['file_name'],
                'file_path' => $spt['file_path'],
                'file_mime_type' => $spt['file_mime_type']
            ];
        }

        $this->load->view('spt_public/document', [
            'title' => 'Dokumen SPT',
            'spt' => $spt,
            'documents' => $documents,
            'token' => $token,
            'generatedAt' => date('d-m-Y H:i:s', max(0, (int) $payload['exp'] - 600)),
            'expiresAt' => date('d-m-Y H:i:s', $payload['exp']),
            'expiryDuration' => '10 menit'
        ]);
    }

    public function document_file()
    {
        $token = (string) $this->input->get('token', true);
        $payload = $this->spt_document_token->decode($token);
        if (!$payload) {
            $this->renderPublicLinkError(
                'Link Dokumen Tidak Valid',
                'Link dokumen tidak valid atau sudah kedaluwarsa.'
            );
        }

        $spt = $this->M_spt->getActiveSptById($payload['id_spt']);
        $idDocument = (int) $this->input->get('id_dokumen');
        $document = $idDocument > 0 ? $this->M_spt->getActiveDocumentById($idDocument) : null;

        if ($document && (int) $document['id_spt'] !== (int) $payload['id_spt']) {
            $document = null;
        }
        if (!$document && $spt) {
            $document = [
                'file_name' => $spt['file_name'],
                'file_path' => $spt['file_path'],
                'file_mime_type' => $spt['file_mime_type']
            ];
        }

        if (!$spt || !$document) {
            show_error('Dokumen tidak ditemukan.', 404);
        }

        $relativePath = ltrim((string) ($document['file_path'] ?? ''), '/\\');
        $filePath = FCPATH . $relativePath;
        if ($relativePath === '' || strpos(str_replace('\\', '/', $relativePath), 'assets/app-assets/uploads/') !== 0 || !is_file($filePath)) {
            show_error('Dokumen tidak ditemukan.', 404);
        }

        header('Content-Type: ' . (trim((string) ($document['file_mime_type'] ?? '')) ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($filePath));
        header('Content-Disposition: inline; filename="' . str_replace('"', '', basename((string) ($document['file_name'] ?? 'document'))) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
        exit;
    }

    public function bundle()
    {
        $payload = $this->getBundlePayload();
        [$rows] = $this->getBundleContext($payload);

        $this->load->view('spt_public/bundle', [
            'title' => 'Dokumen SPT',
            'rows' => $rows,
            'token' => (string) $this->input->get('token', true),
            'expiresAt' => date('d-m-Y H:i:s', $payload['exp'])
        ]);
    }

    public function bundle_file()
    {
        $payload = $this->getBundlePayload();
        [$rows, $sptIds] = $this->getBundleContext($payload);
        $idDocument = (int) $this->input->get('id_dokumen');
        $idSpt = (int) $this->input->get('id_spt');
        $document = null;

        foreach ($rows as $row) {
            if ((int) $row['id_spt'] === $idSpt && $idDocument === 0 && !empty($row['dokumen'])) {
                $document = $row['dokumen'][0];
                break;
            }
            foreach (($row['dokumen'] ?? []) as $candidate) {
                if ((int) ($candidate['id_dokumen'] ?? 0) === $idDocument && $idDocument > 0) {
                    $document = $candidate;
                    break 2;
                }
            }
        }

        if (!$document || !in_array((int) ($document['id_spt'] ?? $idSpt), $sptIds, true)) {
            show_error('Dokumen tidak ditemukan dalam bundle ini.', 404);
        }

        $this->streamDocument($document);
    }

    public function bundle_download()
    {
        $payload = $this->getBundlePayload();
        [$rows] = $this->getBundleContext($payload);
        if (!class_exists('ZipArchive')) {
            show_error('Fitur ZIP tidak tersedia di server.', 500);
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'spt_bundle_');
        $zip = new ZipArchive();
        if ($zipPath === false || $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            show_error('File ZIP tidak dapat dibuat.', 500);
        }

        $usedNames = [];
        foreach ($rows as $row) {
            foreach (($row['dokumen'] ?? []) as $document) {
                $filePath = $this->getDocumentFilePath($document);
                if ($filePath === false) {
                    continue;
                }

                $archiveName = $this->buildArchiveName($row, $document, $usedNames);
                $zip->addFile($filePath, $archiveName);
            }
        }
        $zip->close();

        $downloadName = 'Dokumen_SPT_' . $payload['start'] . '_sampai_' . $payload['end'] . '.zip';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/zip');
        header('Content-Length: ' . filesize($zipPath));
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('X-Content-Type-Options: nosniff');

        $handle = fopen($zipPath, 'rb');
        if ($handle !== false) {
            while (!feof($handle)) {
                echo fread($handle, 1024 * 1024);
                flush();
            }
            fclose($handle);
        }
        unlink($zipPath);
        exit;
    }

    private function getBundlePayload()
    {
        $payload = $this->spt_document_token->decodeBundle((string) $this->input->get('token', true));
        if (!$payload) {
            $this->renderPublicLinkError(
                'Link Bundle Tidak Valid',
                'Link tidak valid atau sudah kedaluwarsa.'
            );
        }

        return $payload;
    }

    private function renderPublicLinkError($title, $message)
    {
        $exceptions = load_class('Exceptions', 'core');
        $safeMessage = htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8');
        echo $exceptions->show_error(
            'An Error Was Encountered',
            $safeMessage,
            'error_expired',
            403
        );
        exit;
    }

    private function getBundleContext(array $payload)
    {
        $rows = $this->M_spt->getForExportByCreatedDate($payload['start'], $payload['end']);
        $sptIds = array_values(array_unique(array_map('intval', array_column($rows, 'id_spt'))));
        $documentsBySpt = [];

        foreach ($this->M_spt->getDocumentsBySptIds($sptIds) as $document) {
            $documentsBySpt[(int) $document['id_spt']][] = $document;
        }

        foreach ($rows as &$row) {
            $idSpt = (int) $row['id_spt'];
            $row['dokumen'] = $documentsBySpt[$idSpt] ?? [];
            if (empty($row['dokumen'])) {
                $spt = $this->M_spt->getActiveSptById($idSpt);
                if ($spt && !empty($spt['file_path'])) {
                    $row['dokumen'][] = [
                        'id_spt' => $idSpt,
                        'id_dokumen' => 0,
                        'file_name' => $spt['file_name'],
                        'file_path' => $spt['file_path'],
                        'file_mime_type' => $spt['file_mime_type']
                    ];
                }
            }
        }
        unset($row);

        return [$rows, $sptIds];
    }

    private function getDocumentFilePath(array $document)
    {
        $relativePath = ltrim((string) ($document['file_path'] ?? ''), '/\\');
        $normalizedPath = str_replace('\\', '/', $relativePath);
        $filePath = FCPATH . $relativePath;
        if ($relativePath === '' || strpos($normalizedPath, 'assets/app-assets/uploads/') !== 0 || !is_file($filePath)) {
            return false;
        }

        return $filePath;
    }

    private function streamDocument(array $document)
    {
        $filePath = $this->getDocumentFilePath($document);
        if ($filePath === false) {
            show_error('Dokumen tidak ditemukan.', 404);
        }

        $fileName = basename((string) ($document['file_name'] ?? 'document'));
        $fileName = str_replace(['"', "\r", "\n"], '', $fileName);
        $mimeType = trim((string) ($document['file_mime_type'] ?? '')) ?: 'application/octet-stream';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . filesize($filePath));
        header('Content-Disposition: inline; filename="' . $fileName . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
        exit;
    }

    private function buildArchiveName(array $row, array $document, array &$usedNames)
    {
        $patient = $this->sanitizeFilePart($row['nama_pasien'] ?? 'Pasien');
        $birthDate = !empty($row['tanggal_lahir']) && strtotime($row['tanggal_lahir']) !== false
            ? date('d-m-Y', strtotime($row['tanggal_lahir']))
            : 'TanpaTanggalLahir';
        $originalName = basename((string) ($document['file_name'] ?? 'Dokumen'));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $documentName = pathinfo($originalName, PATHINFO_FILENAME);
        $documentName = $this->sanitizeFilePart($documentName ?: 'Dokumen');
        $baseName = $patient . '_' . $birthDate . '_' . $documentName;
        $extension = $extension !== '' ? '.' . $extension : '';
        $name = $baseName . $extension;
        $counter = 2;

        while (isset($usedNames[strtolower($name)])) {
            $name = $baseName . '_' . $counter . $extension;
            $counter++;
        }
        $usedNames[strtolower($name)] = true;

        return $name;
    }

    private function sanitizeFilePart($value)
    {
        $value = trim((string) $value);
        $value = preg_replace('/[^\pL\pN._-]+/u', '_', $value);
        return trim((string) $value, '._-') ?: 'Dokumen';
    }
}
