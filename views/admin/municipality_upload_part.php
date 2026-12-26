<?php

declare(strict_types=1);

use App\Support\AdminSession;

require_once __DIR__ . '/../../config/bootstrap.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

try {
    $csrf = $_POST['csrf'] ?? null;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !AdminSession::isLoggedIn() ||
        !is_string($csrf) || !hash_equals($_SESSION['municipality_csrf'] ?? '', $csrf)) {
        http_response_code(403);
        throw new DomainException('The upload session expired. Reload the page and try again.');
    }

    $offset = filter_var($_POST['offset'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $total = filter_var($_POST['total'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 48 * 1024 * 1024]]);
    $name = basename(str_replace('\\', '/', (string) ($_POST['filename'] ?? '')));
    $part = $_FILES['part'] ?? [];
    $size = $part['size'] ?? 0;
    if ($offset === false || !$total || strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'xlsx' ||
        ($part['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($part['tmp_name']) ||
        $size < 1 || $size > 2 * 1024 * 1024 || $offset + $size > $total) {
        throw new DomainException('The workbook upload is incomplete or exceeds 48 MB.');
    }

    $upload = $_SESSION['municipality_chunk_upload'] ?? null;
    if ($offset === 0) {
        if ($upload && is_file($upload['path'])) unlink($upload['path']);
        unset($_SESSION['municipality_chunk_upload']);
        $path = tempnam(sys_get_temp_dir(), 'sbcis-municipality-parts-');
        if ($path === false) throw new DomainException('Unable to stage the workbook.');
        $upload = ['path' => $path, 'token' => bin2hex(random_bytes(24)), 'offset' => 0,
            'total' => $total, 'name' => $name, 'expires' => time() + 900];
    } elseif (!$upload || $upload['expires'] < time() || !is_string($_POST['token'] ?? null) ||
        !hash_equals($upload['token'], $_POST['token']) || $upload['offset'] !== $offset ||
        $upload['total'] !== $total || $upload['name'] !== $name || !is_file($upload['path'])) {
        throw new DomainException('The workbook upload was interrupted. Select the file and try again.');
    }

    $bytes = file_get_contents($part['tmp_name']);
    if ($bytes === false || strlen($bytes) !== $size ||
        file_put_contents($upload['path'], $bytes, FILE_APPEND) !== $size) {
        @unlink($upload['path']);
        unset($_SESSION['municipality_chunk_upload']);
        throw new DomainException('Unable to write the workbook. Try the upload again.');
    }
    $upload['offset'] += $size;
    $_SESSION['municipality_chunk_upload'] = $upload;
    echo json_encode(['token' => $upload['token'], 'offset' => $upload['offset']], JSON_THROW_ON_ERROR);
} catch (DomainException $error) {
    if (http_response_code() !== 403) http_response_code(400);
    echo json_encode(['error' => $error->getMessage()]);
}
