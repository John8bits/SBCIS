<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Services\CompiledDataImport;
use App\Services\CompiledDataService;
use DomainException;

final class CompiledDataController
{
    private const LIFETIME = 900;

    public function __construct(private CompiledDataService $sheets) {}

    public function downloadTemplate(): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sbcis-compiled-data-template.csv"');
        header('X-Content-Type-Options: nosniff');
        $out = fopen('php://output', 'w');
        fputcsv($out, CompiledDataImport::COLUMNS, ',', '"', '');
        fclose($out);
        exit;
    }

    public function submit(array $post, array $files, ?array $sheet): array
    {
        $token = $post['csrf'] ?? null;
        if (!is_string($token) || !hash_equals($_SESSION['compiled_csrf'], $token)) {
            http_response_code(403);
            throw new DomainException('The form expired. Reload the page and try again.');
        }

        $action = self::text($post, 'action');
        $adminId = (int) $_SESSION['admin_id'];
        if ($action === 'rename') {
            if (!$sheet) throw new DomainException('Choose a sheet to rename.');
            $this->sheets->rename((int) $sheet['sheet_id'], self::text($post, 'label'));
            return ['redirect' => (int) $sheet['sheet_id'], 'notice' => 'Sheet renamed.'];
        }
        if ($action === 'upload') return $this->upload($post, $files, $sheet, $adminId);

        $preview = $_SESSION['compiled_preview'] ?? null;
        if (!$preview || $preview['expires'] < time() || $preview['admin_id'] !== $adminId ||
            !hash_equals($preview['token'], self::text($post, 'preview'))) {
            throw new DomainException('This import preview expired or was already used. Upload the file again if needed.');
        }
        if ($action === 'cancel') {
            unset($_SESSION['compiled_preview']);
            return ['redirect' => $preview['sheet_id'], 'notice' => 'Import canceled.'];
        }
        if ($action === 'worksheet') return $this->selectWorksheet($preview, self::text($post, 'worksheet'));
        if ($action !== 'confirm' || ($preview['stage'] ?? '') !== 'confirm') {
            throw new DomainException('Review a valid file before confirming an import.');
        }

        // PHP's session lock serializes duplicate submits. Consume the token before writing.
        unset($_SESSION['compiled_preview']);
        $id = $this->sheets->import($preview, $adminId);
        $verb = $preview['sheet_id'] === null ? 'imported into' : 'saved in';
        return ['redirect' => $id, 'notice' => count($preview['rows']) . " records $verb {$preview['label']}."];
    }

    private function upload(array $post, array $files, ?array $sheet, int $adminId): array
    {
        unset($_SESSION['compiled_preview']);
        $mode = self::text($post, 'mode');
        if ($mode === 'new') {
            $sheet = null;
            $label = CompiledDataService::sheetLabel(self::text($post, 'label'));
            $this->sheets->assertAvailableLabel($label);
        } elseif ($mode === 'replace' && $sheet !== null) {
            $label = $sheet['sheet_label'];
        } else {
            throw new DomainException('Choose New Sheet or select the sheet to replace.');
        }

        $file = $files['data_file'] ?? [];
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new DomainException('The upload exceeds the server’s file size limit. Use a file up to 5 MB.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
            throw new DomainException('Choose a CSV or .xlsx file and wait for the upload to finish.');
        }

        $path = $file['tmp_name'];
        $size = filesize($path);
        if (!$size || $size > CompiledDataImport::MAX_BYTES) throw new DomainException('Choose a non-empty file up to 5 MB.');
        $originalName = basename(str_replace('\\', '/', self::text($file, 'name')));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($extension, ['csv', 'xlsx'], true)) throw new DomainException('Upload a .csv or .xlsx file.');

        $name = mb_scrub($originalName, 'UTF-8');
        $preview = [
            'token' => bin2hex(random_bytes(32)),
            'expires' => time() + self::LIFETIME,
            'admin_id' => $adminId,
            'sheet_id' => $sheet === null ? null : (int) $sheet['sheet_id'],
            'revision' => $sheet === null ? null : (int) $sheet['revision'],
            'label' => $label,
            'current_count' => (int) ($sheet['record_count'] ?? 0),
            'filename' => mb_substr($name, 0, 255, 'UTF-8'),
            'worksheet' => null,
        ];
        $reader = new CompiledDataImport();
        if ($extension === 'csv') return $this->validated($preview, $reader->parse($path, 'csv'));

        $worksheets = $reader->worksheets($path);
        if (count($worksheets) === 1) {
            $preview['worksheet'] = $worksheets[0];
            return $this->validated($preview, $reader->parse($path, 'xlsx', $worksheets[0]));
        }
        $bytes = file_get_contents($path);
        if ($bytes === false) throw new DomainException('The workbook upload could not be read.');
        $preview['stage'] = 'worksheet';
        $_SESSION['compiled_preview'] = $preview + ['worksheets' => $worksheets, 'file' => $bytes];
        return ['preview' => $preview + ['worksheets' => $worksheets]];
    }

    private function selectWorksheet(array $preview, string $worksheet): array
    {
        if ($preview['stage'] !== 'worksheet' || !in_array($worksheet, $preview['worksheets'], true)) {
            throw new DomainException('Choose one worksheet from the uploaded file.');
        }
        $file = $preview['file'];
        unset($preview['file'], $preview['worksheets'], $_SESSION['compiled_preview']);
        $path = tempnam(sys_get_temp_dir(), 'sbcis-compiled-');
        if ($path === false) throw new DomainException('The workbook could not be staged. Try uploading again.');
        try {
            if (file_put_contents($path, $file) !== strlen($file)) {
                throw new DomainException('The workbook could not be staged. Try uploading again.');
            }
            $preview['worksheet'] = $worksheet;
            return $this->validated($preview, (new CompiledDataImport())->parse($path, 'xlsx', $worksheet));
        } finally {
            unlink($path);
        }
    }

    private function validated(array $preview, array $result): array
    {
        if (strlen(serialize($result['rows'])) > CompiledDataImport::MAX_BYTES) {
            throw new DomainException('The validated data exceeds 5 MB. Split the data into smaller sheets.');
        }
        $preview['stage'] = $result['errors'] ? 'invalid' : 'confirm';
        if (!$result['errors']) $_SESSION['compiled_preview'] = $preview + ['rows' => $result['rows']];
        return ['preview' => $preview + [
            'count' => count($result['rows']),
            'sample' => array_slice($result['rows'], 0, 5),
            'errors' => $result['errors'],
        ]];
    }

    private static function text(array $input, string $key): string
    {
        return is_string($input[$key] ?? null) ? $input[$key] : '';
    }
}
