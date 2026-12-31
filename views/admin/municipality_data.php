<?php

use App\Database\Connection;
use App\Services\MunicipalityDatasetService;
use App\Services\MunicipalityImportService;
use App\Services\MunicipalityWorkbook;
use App\Services\AdminNotificationService;
use App\Support\AdminSession;
use App\Support\View;

require_once __DIR__ . '/../../config/bootstrap.php';
AdminSession::requireLogin();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$escape = [View::class, 'escape'];
$title = 'Municipality Data';
$subtitle = 'Import workbooks and review records by municipality';
$activePage = 'municipality_data.php';
$bodyClass = 'compiled-data-page municipality-data-screen';
$extraHead = '<link rel="stylesheet" href="../../src/css/compiled-data.css?v=' . filemtime(__DIR__ . '/../../src/css/compiled-data.css') . '">' .
    '<link rel="stylesheet" href="../../src/css/municipality-data.css?v=' . filemtime(__DIR__ . '/../../src/css/municipality-data.css') . '">' .
    '<script src="../../src/js/compiled-data.js?v=' . filemtime(__DIR__ . '/../../src/js/compiled-data.js') . '" defer></script>' .
    '<script src="../../src/js/municipality-data.js?v=' . filemtime(__DIR__ . '/../../src/js/municipality-data.js') . '" defer></script>';
$service = null;
$state = $counts = $history = $data = [];
$error = $loadError = null;
$notice = $_SESSION['municipality_notice'] ?? null;
unset($_SESSION['municipality_notice']);
$_SESSION['municipality_csrf'] ??= bin2hex(random_bytes(32));
$selection = is_string($_GET['municipality'] ?? null) ? trim($_GET['municipality']) : 'Bontoc';
if (!in_array($selection, MunicipalityWorkbook::SHEETS, true)) $selection = 'Bontoc';
$search = is_string($_GET['search'] ?? null) ? mb_substr(trim($_GET['search']), 0, 100) : '';
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$perPage = filter_var($_GET['rows'] ?? 25, FILTER_VALIDATE_INT) ?: 25;
if (!in_array($perPage, [10, 25, 50, 100], true)) $perPage = 25;
$preview = $_SESSION['municipality_preview'] ?? null;
if ($preview && (($preview['expires'] ?? 0) < time() || !isset($preview['fingerprint']) ||
    ($preview['storage_format'] ?? '') !== 'xlsx')) {
    if (is_file($preview['path'] ?? '')) @unlink($preview['path']);
    unset($_SESSION['municipality_preview']);
    $preview = null;
}
if (($_GET['download'] ?? '') === 'validation' && $preview &&
    is_string($_GET['token'] ?? null) && hash_equals($preview['token'], $_GET['token']) &&
    $preview['admin_id'] === (int) $_SESSION['admin_id']) {
    $sha = is_file($preview['path']) ? hash_file('sha256', $preview['path']) : false;
    if ($sha === false || !hash_equals($preview['source_sha256'], $sha)) {
        http_response_code(410);
        exit('The validation preview is no longer available.');
    }
    $report = (new MunicipalityWorkbook())->parseFile($preview['path']);
    $plan = (new MunicipalityImportService(Connection::get()))->preview($report,
        $preview['mode'], $preview['selected'], $preview['options']);
    if (!hash_equals($preview['fingerprint'], $plan['fingerprint'])) {
        http_response_code(409);
        exit('The import preview changed. Upload the workbook again.');
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="municipality-validation-report.csv"');
    header('X-Content-Type-Options: nosniff');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Worksheet', 'Source row', 'Municipality', 'Barangay', 'Project', 'Borehole ID',
        'Latitude', 'Longitude', 'Coordinate status', 'Depth', 'Soil classification', 'SPT N-value',
        'SBC (kPa)', 'Foundation condition', 'Import action', 'Issues'], ',', '"', '');
    $safe = static function ($value): string {
        $text = (string) ($value ?? '');
        return preg_match('/^\s*[=+@-]/u', $text) ? "'" . $text : $text;
    };
    foreach ($report['rows'] as $index => $row) {
        if (!in_array($row['sheet'], $plan['selected'], true)) continue;
        $decision = $plan['actions'][$index] ?? ['type' => 'ignored', 'reason' => ''];
        fputcsv($output, array_map($safe, [$row['source_tab'] ?? $row['sheet'], $row['physical_row'] ?? $row['source_row'], $row['municipality'], $row['barangay'],
            $row['project'], $row['borehole'], $row['latitude_raw'], $row['longitude_raw'],
            $report['groups'][$row['group_key']]['coordinate_status'] ?? 'missing', $row['depth_raw'],
            $row['soil'], $row['spt_raw'], $row['sbc_raw'], $row['foundation'],
            $decision['type'], trim(implode('; ', $row['issues']) . '; ' . ($decision['reason'] ?? ''), '; ')]), ',', '"', '');
    }
    foreach ($plan['removed'] as $row) {
        fputcsv($output, array_map($safe, [$row['source_sheet'], $row['source_row'], $row['municipality'],
            $row['barangay'], $row['project'], $row['borehole_label'], $row['latitude_raw'],
            $row['longitude_raw'], $row['coordinate_status'], $row['depth_raw'],
            $row['soil_classification'], $row['spt_raw'], $row['bearing_capacity_raw'],
            $row['foundation_condition'], 'remove', 'Absent from the selected replacement worksheet.']), ',', '"', '');
    }
    foreach ($report['source_issues'] ?? [] as $issue) {
        fputcsv($output, ['', '', '', '', '', '', '', '', '', '', '', '', '', '', 'review', $safe($issue)], ',', '"', '');
    }
    fclose($output);
    exit;
}
try {
    $service = new MunicipalityDatasetService(Connection::get());
    $state = $service->state();
    if (($_GET['download'] ?? '') === 'source_image') {
        $image = filter_var($_GET['image'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $import = filter_var($_GET['import'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $picture = $image && $import ? $service->sourceImage($image, $import) : null;
        if (!$picture) {
            http_response_code(404);
            exit('No image available.');
        }
        header('Content-Type: ' . $picture['mime']);
        header('X-Content-Type-Options: nosniff');
        echo $picture['image_bytes'];
        exit;
    }
    $reviewPictures = empty($state['active_import_id']) ? [] : $service->reviewPictures((int) $state['active_import_id']);
    if (($_GET['download'] ?? '') === 'municipality_xlsx') {
        $path = tempnam(sys_get_temp_dir(), 'sbcis-municipality-export-');
        if ($path === false) throw new RuntimeException('Unable to prepare the Excel export.');
        try {
            $service->exportWorkbook($path);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="municipality-data.xlsx"');
            header('X-Content-Type-Options: nosniff');
            readfile($path);
        } finally {
            unlink($path);
        }
        exit;
    }
    if (($_GET['download'] ?? '') === 'active_validation') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="active-municipality-validation.csv"');
        header('X-Content-Type-Options: nosniff');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Worksheet', 'Source row', 'Barangay', 'Project', 'Borehole ID',
            'Latitude', 'Longitude', 'Coordinate status', 'Depth', 'Soil classification',
            'SPT N-value', 'SBC (kPa)', 'Foundation condition', 'Active eligible', 'Issues'], ',', '"', '');
        $safe = static function ($value): string {
            $text = (string) ($value ?? '');
            return preg_match('/^\s*[=+@-]/u', $text) ? "'" . $text : $text;
        };
        foreach ($service->validationRows() as $row) {
            $issues = json_decode($row['issue_json'], true) ?: [];
            fputcsv($output, array_map($safe, [$row['source_sheet'], $row['source_row'],
                $row['barangay'], $row['project'], $row['borehole_label'], $row['latitude_raw'],
                $row['longitude_raw'], $row['coordinate_status'], $row['depth_raw'],
                $row['soil_classification'], $row['spt_raw'], $row['bearing_capacity_raw'],
                $row['foundation_condition'], $row['active_eligible'] ? 'Yes' : 'No',
                implode('; ', $issues)]), ',', '"', '');
        }
        fclose($output);
        exit;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $postLimit = ini_parse_quantity((string) ini_get('post_max_size'));
        if ($postLimit > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $postLimit) {
            throw new DomainException('The request exceeds the server upload limit. Set PHP post_max_size to at least 54 MB for DATA.xlsx.');
        }
        $csrf = $_POST['csrf'] ?? null;
        if (!is_string($csrf) || !hash_equals($_SESSION['municipality_csrf'], $csrf)) {
            throw new DomainException('The form expired. Reload the page and try again.');
        }
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        if ($action === 'upload') {
            $file = $_FILES['workbook'] ?? [];
            $parts = null;
            if (isset($_POST['upload_token'])) {
                $parts = $_SESSION['municipality_chunk_upload'] ?? null;
                if (!$parts || $parts['expires'] < time() || !is_string($_POST['upload_token']) ||
                    !hash_equals($parts['token'], $_POST['upload_token']) ||
                    $parts['offset'] !== $parts['total'] || !is_file($parts['path']) ||
                    filesize($parts['path']) !== $parts['total']) {
                    throw new DomainException('The workbook upload is incomplete. Try again.');
                }
                $file = ['error' => UPLOAD_ERR_OK, 'tmp_name' => $parts['path'], 'name' => $parts['name']];
            }

            if (in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                throw new DomainException('The workbook exceeds the upload limit. Set PHP upload_max_filesize to at least 64 MB for DATA.xlsx.');
            }
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
                !is_string($file['tmp_name'] ?? null) || (!$parts && !is_uploaded_file($file['tmp_name']))) {
                throw new DomainException('Choose a completed .xlsx upload.');
            }
            $filename = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
            if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'xlsx') {
                throw new DomainException('Only .xlsx workbooks are accepted.');
            }
            $parsed = (new MunicipalityWorkbook())->parseFile($file['tmp_name']);
            $mode = is_string($_POST['import_mode'] ?? null) ? $_POST['import_mode'] : 'merge';
            $selected = is_array($_POST['selected_municipalities'] ?? null) ?
                array_values(array_filter($_POST['selected_municipalities'], 'is_string')) : [];
            $options = ['finalized' => isset($_POST['finalized']), 'allow_empty' => isset($_POST['allow_empty']),
                'restore_archived' => $mode === 'merge' && isset($_POST['restore_archived'])];
            $plan = (new MunicipalityImportService(Connection::get()))->preview($parsed, $mode, $selected, $options);
            $sourceSha = hash_file('sha256', $file['tmp_name']);
            if ($sourceSha === false) throw new DomainException('The uploaded workbook could not be read. Try again.');
            $staged = tempnam(sys_get_temp_dir(), 'sbcis-municipality-');
            if ($staged === false) throw new DomainException('The validated workbook could not be staged. Try again.');
            if (!($parts ? rename($file['tmp_name'], $staged) : move_uploaded_file($file['tmp_name'], $staged))) {
                @unlink($staged);
                throw new DomainException('The validated workbook could not be staged. Try again.');
            }
            if ($parts) unset($_SESSION['municipality_chunk_upload']);
            @chmod($staged, 0600);
            if ($preview && is_file($preview['path'])) @unlink($preview['path']);
            $preview = ['token' => bin2hex(random_bytes(32)), 'expires' => time() + 1800,
                'admin_id' => (int) $_SESSION['admin_id'], 'path' => $staged,
                'storage_format' => 'xlsx', 'source_sha256' => $sourceSha,
                'filename' => mb_substr($filename, 0, 255), 'revision' => (int) $state['revision'],
                'mode' => $mode, 'selected' => $plan['selected'], 'options' => $options,
                'fingerprint' => $plan['fingerprint'], 'per_sheet' => $plan['per_sheet'],
                'totals' => $plan['totals'], 'blockers' => $plan['blockers'],
                'source_warnings' => $plan['source_warnings'],
                'retain_source_rows' => !empty($parsed['retain_source_rows']),
                'can_apply' => $plan['can_apply'], 'review' => $plan['review'], 'restore_count' => count($plan['restore']),
                'removal_preview' => array_map(static fn(array $row): array => [
                    'sheet' => $row['source_sheet'], 'row' => $row['source_row'],
                    'borehole' => $row['borehole_label'], 'depth' => $row['depth_raw']],
                    array_slice($plan['removed'], 0, 100))];
            $_SESSION['municipality_preview'] = $preview;
            $flagged = (int) ($preview['totals']['invalid'] ?? 0) + (int) ($preview['totals']['ambiguous'] ?? 0);
            if ($flagged > 0) {
                AdminNotificationService::emit(Connection::get(), 'data_validation',
                    'municipality-validation-' . $sourceSha, 'Municipality workbook needs review',
                    "$flagged rows in $filename were flagged during import validation.", $filename);
            }
            unset($parsed, $plan);
        } elseif ($action === 'cancel' || $action === 'confirm') {
            $token = $_POST['preview'] ?? null;
            if (!$preview || !is_string($token) || !hash_equals($preview['token'], $token) ||
                $preview['admin_id'] !== (int) $_SESSION['admin_id']) {
                throw new DomainException('This preview expired. Upload the workbook again.');
            }
            if ($action === 'cancel') {
                if (is_file($preview['path'])) @unlink($preview['path']);
                unset($_SESSION['municipality_preview']);
                $_SESSION['municipality_notice'] = 'Import canceled. Active records were not changed.';
                header('Location: municipality_data.php', true, 303);
                exit;
            }
            $sha = is_file($preview['path']) ? hash_file('sha256', $preview['path']) : false;
            if ($sha === false || !hash_equals($preview['source_sha256'], $sha)) {
                throw new DomainException('The staged preview is unavailable or changed. Upload the workbook again.');
            }
            $parsed = (new MunicipalityWorkbook())->parseFile($preview['path']);
            $result = (new MunicipalityImportService(Connection::get()))->apply($parsed,
                $preview['filename'], $preview['source_sha256'], (int) $_SESSION['admin_id'],
                (int) $preview['revision'], $preview['fingerprint'], $preview['mode'],
                $preview['selected'], $preview['options']);
            AdminNotificationService::emit(Connection::get(), 'import_success',
                'municipality-import-' . $result['import_id'], 'Municipality workbook imported',
                $preview['filename'] . ' was imported using ' . $preview['mode'] . ' mode.',
                'Import #' . $result['import_id']);
            if (array_sum(array_map('intval', array_intersect_key($result['totals'],
                array_flip(['new', 'updated', 'removed'])))) > 0 || !empty($result['restored_boreholes'])) {
                AdminNotificationService::emit(Connection::get(), 'gis_update',
                    'municipality-gis-update-' . $result['import_id'], 'GIS source data updated',
                    'Municipality import #' . $result['import_id'] . ' changed the active GIS source records.',
                    'Import #' . $result['import_id']);
            }
            unset($parsed);
            @unlink($preview['path']);
            unset($_SESSION['municipality_preview']);
            try {
                (new App\Controllers\InterpolationController())->publication()->regenerate();
            } catch (Throwable $generationError) {
                error_log('Municipality interpolation refresh: ' . $generationError->getMessage());
            }
            $change = $result['totals'];
            $flagged = $change['invalid'] + $change['ambiguous'];
            $flaggedResult = $result['retained_source_rows'] ? 'retained for review' : 'skipped';
            $_SESSION['municipality_notice'] = "Import complete: {$change['new']} new, {$change['updated']} updated, " .
                "{$change['unchanged']} unchanged, {$change['removed']} removed, $flagged flagged rows $flaggedResult. " .
                ($result['restored_boreholes'] ? "{$result['restored_boreholes']} archived boreholes restored. " : '') .
                ($change['archived'] ? "{$change['archived']} rows excluded because the matching boreholes remain archived. " : '') .
                "{$result['gis_boreholes']} boreholes currently have verified GIS coordinates.";
            header('Location: municipality_data.php', true, 303);
            exit;
        } else throw new DomainException('Choose an available Municipality Data action.');
    }
} catch (DomainException $failure) {
    $error = $failure->getMessage();
    if (in_array($action ?? '', ['upload', 'confirm'], true)) {
        try {
            AdminNotificationService::emit(Connection::get(), 'import_failure',
                'municipality-import-failed-' . bin2hex(random_bytes(12)),
                'Municipality workbook import failed', 'An attempted workbook import could not be completed. ' . $error,
                'Municipality Data');
        } catch (Throwable $notificationError) { /* Keep the import error visible. */ }
    }
} catch (Throwable $failure) {
    error_log('Municipality Data: ' . $failure->getMessage());
    if (($action ?? null) === 'confirm' || ($action ?? null) === 'upload') {
        try {
            AdminNotificationService::emit(Connection::get(), 'import_failure',
                'municipality-import-failed-' . bin2hex(random_bytes(12)),
                'Municipality workbook import failed',
                'An attempted workbook import could not be completed. Review the import page and server log.',
                'Municipality Data');
        } catch (Throwable $notificationError) { /* The original error remains authoritative. */ }
        $error = 'The workbook could not be imported. Review the preview or upload the workbook again.';
    } else {
        $loadError = 'Municipality Data could not be loaded. Reload the page and try again.';
    }
}
if ($service && $state && !$loadError) {
    try {
        $counts = $service->counts();
        $history = $service->history();
        $data = $service->page($selection, $search, $page, $perPage);
    } catch (Throwable $failure) {
        error_log('Municipality Data display: ' . $failure->getMessage());
        $loadError = 'Municipality Data could not be loaded. Reload the page and try again.';
    }
}
$topbarActions = $loadError || empty($state['active_import_id']) ? [] : [['href' => '#municipality-upload', 'label' => 'Import workbook',
    'icon' => 'fa-arrow-up-from-bracket', 'primary' => true, 'dialog' => 'municipality-upload']];
$url = static fn(array $change = []): string => '?' . http_build_query(array_merge([
    'municipality' => $selection, 'search' => $search, 'rows' => $perPage, 'page' => $data['page'] ?? 1,
], $change));
require __DIR__ . '/overview_shell.php';
?>
<section class="compiled-page municipality-page" aria-label="Municipality Data">
    <?php if ($loadError || $error): ?><div class="ov-alert" role="alert"><?= $escape($loadError ?? $error) ?></div><?php endif; ?>
    <?php if ($notice): ?><div class="compiled-notice" role="status"><?= $escape($notice) ?></div><?php endif; ?>
    <?php if (!$loadError): ?>
    <?php if (empty($state['active_import_id'])): ?>
        <div class="admin-empty">
            <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
            <h2>Import municipality data</h2>
            <p>Choose an Excel workbook (.xlsx, up to 64 MB) with municipality tabs or the municipal data headers.</p>
            <button type="button" class="admin-action" data-open-dialog="municipality-upload"><i class="fa-solid fa-upload" aria-hidden="true"></i>Import workbook</button>
            <p>Review the validation results before confirming any changes.</p>
        </div>
    <?php else: ?>
    <?php
        $totalBoreholes = (int) ($state['borehole_count'] ?? 0);
        $gisBoreholes = (int) ($state['gis_borehole_count'] ?? 0);
        $gisPct = $totalBoreholes > 0 ? (int) round(100 * $gisBoreholes / $totalBoreholes) : 0;
    ?>
    <div class="municipality-summary" aria-label="Dataset statistics">
        <div class="mun-stat mun-stat-emerald">
            <div class="mun-stat-head">
                <span>Depth Records</span>
                <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
            </div>
            <strong><?= number_format((int) ($state['active_rows'] ?? 0)) ?></strong>
            <small>Active workbook rows</small>
        </div>
        <div class="mun-stat mun-stat-teal">
            <div class="mun-stat-head">
                <span>Boreholes</span>
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
            </div>
            <strong><?= number_format($totalBoreholes) ?></strong>
            <small>Distinct borehole logs</small>
        </div>
        <div class="mun-stat mun-stat-verified">
            <div class="mun-stat-head">
                <span>GIS Verified</span>
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            </div>
            <strong><?= number_format($gisBoreholes) ?></strong>
            <small><?= $gisPct ?>% plotted on GIS map</small>
        </div>
        <div class="mun-stat mun-stat-amber">
            <div class="mun-stat-head">
                <span>Review Rows</span>
                <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
            </div>
            <strong><?= number_format((int) ($state['review_rows'] ?? 0)) ?></strong>
            <small>Flagged for verification</small>
        </div>
    </div>
    <section class="municipality-dataset-info" aria-label="Active dataset information">
        <div class="mun-dataset-meta">
            <span class="mun-dataset-icon" aria-hidden="true"><i class="fa-solid fa-file-excel"></i></span>
            <div class="mun-dataset-copy">
                <div class="mun-dataset-title-row">
                    <span class="mun-dataset-kicker">Active dataset</span>
                    <strong><?= $escape($state['source_file'] ?? 'No dataset imported') ?></strong>
                </div>
                <?php if (!empty($state['imported_at'])): ?><small><i class="fa-regular fa-clock" aria-hidden="true"></i> Last uploaded <time datetime="<?= $escape(str_replace(' ', 'T', $state['imported_at'])) ?>"><?= $escape(date('M j, Y · g:i A', strtotime($state['imported_at']))) ?></time></small><?php endif; ?>
            </div>
        </div>
        <?php if ($state['active_import_id'] ?? null): ?>
        <div class="mun-dataset-actions">
            <a class="mun-export-btn" href="?download=municipality_xlsx"><i class="fa-solid fa-file-excel" aria-hidden="true"></i><span>Download Municipality Excel</span></a>
            <a class="mun-export-btn" href="?download=active_validation"><i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i><span>Download Active Validation Report</span></a>
        </div>
        <?php endif; ?>
    </section>
    <section class="compiled-table-card" aria-label="<?= $escape($selection) ?> records">
        <div class="compiled-table-head municipality-table-head">
            <div class="mun-table-title-group">
                <span class="mun-table-icon" aria-hidden="true"><i class="fa-solid fa-map-location-dot"></i></span>
                <div class="mun-table-title-copy">
                    <h2><?= $escape($selection) ?></h2>
                    <div class="mun-table-badges">
                        <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i><?= number_format((int) ($counts[$selection]['boreholes'] ?? 0)) ?> boreholes</span>
                        <span class="is-verified"><i class="fa-solid fa-check" aria-hidden="true"></i><?= number_format((int) ($counts[$selection]['gis_boreholes'] ?? 0)) ?> GIS verified</span>
                    </div>
                </div>
            </div>
            <strong class="municipality-table-count"><?= number_format((int) ($data['total'] ?? 0)) ?> records</strong>
        </div>
        <form class="compiled-filters municipality-filters" method="get" role="search">
            <label class="municipality-select"><span>Municipality</span><select name="municipality">
                <?php $townNames = MunicipalityWorkbook::SHEETS; sort($townNames); foreach ($townNames as $name): ?>
                    <option value="<?= $escape($name) ?>"<?= $name === $selection ? ' selected' : '' ?>><?= $escape($name) ?> (<?= number_format($counts[$name]['records'] ?? 0) ?>)</option>
                <?php endforeach; ?>
            </select></label>
            <label class="compiled-search-field"><span>Search records</span><span class="mun-search-wrap"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input type="search" name="search" value="<?= $escape($search) ?>" maxlength="100" placeholder="Barangay, project, or borehole ID"></span></label>
            <label class="compiled-rows-field"><span>Rows</span><select name="rows"><?php foreach ([10,25,50,100] as $size): ?><option value="<?= $size ?>"<?= $perPage === $size ? ' selected' : '' ?>><?= $size ?></option><?php endforeach; ?></select></label>
            <div class="mun-filter-actions">
                <button class="ov-button" type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i>Apply</button><?php if ($search !== '' || $perPage !== 25): ?><a class="ov-button secondary" href="<?= $escape($url(['search' => '', 'rows' => 25, 'page' => 1])) ?>">Reset</a><?php endif; ?>
            </div>
        </form>
        <div class="compiled-scroll municipality-table-scroll"><table class="ov-table municipality-table"><thead><tr><th>Source row</th><th>Barangay</th><th>Project</th><th>Borehole ID</th><th>Latitude</th><th>Longitude</th><th>Depth (m)</th><th>Soil classification</th><th>SPT N-value</th><th>SBC (kPa)</th><th>Foundation condition</th><th>Image</th><th>Status</th></tr></thead><tbody>
            <?php foreach (($data['rows'] ?? []) as $row): ?>
                <?php $status = !$row['active_eligible'] ? 'invalid' : ($row['coordinate_status'] === 'verified' ? 'verified' : 'review'); ?>
                <tr>
                    <td class="municipality-number municipality-row-num"><?= (int) $row['source_row'] ?></td>
                    <td class="municipality-barangay"><?= $escape($row['barangay']) ?></td>
                    <td class="municipality-text"><?= $escape($row['project']) ?></td>
                    <td class="municipality-id"><strong><?= $escape($row['borehole_label']) ?></strong></td>
                    <td class="municipality-number municipality-coord"><?= $row['latitude_raw'] !== null && $row['latitude_raw'] !== '' ? $escape($row['latitude_raw']) : '<span class="mun-empty-cell">&mdash;</span>' ?></td>
                    <td class="municipality-number municipality-coord"><?= $row['longitude_raw'] !== null && $row['longitude_raw'] !== '' ? $escape($row['longitude_raw']) : '<span class="mun-empty-cell">&mdash;</span>' ?></td>
                    <td class="municipality-number"><?= $row['depth_raw'] !== null && $row['depth_raw'] !== '' ? $escape($row['depth_raw']) : '<span class="mun-empty-cell">&mdash;</span>' ?></td>
                    <td class="municipality-text"><?= $row['soil_classification'] !== null && $row['soil_classification'] !== '' ? $escape($row['soil_classification']) : '<span class="mun-empty-cell">&mdash;</span>' ?></td>
                    <td class="municipality-number"><?= $row['spt_raw'] !== null && $row['spt_raw'] !== '' ? $escape($row['spt_raw']) : '<span class="mun-empty-cell">&mdash;</span>' ?></td>
                    <td class="municipality-number"><?= $row['bearing_capacity_raw'] !== null && $row['bearing_capacity_raw'] !== '' ? $escape($row['bearing_capacity_raw']) : '<span class="mun-empty-cell">&mdash;</span>' ?></td>
                    <td class="municipality-text"><?= $row['foundation_condition'] !== null && $row['foundation_condition'] !== '' ? $escape($row['foundation_condition']) : '<span class="mun-empty-cell">&mdash;</span>' ?></td>
                    <td>
                        <?php if (empty($row['images'])): ?><span class="mun-no-image">No image</span><?php else: ?>
                            <div class="municipality-images">
                                <?php foreach ($row['images'] as $index => $image):
                                    $imageUrl = isset($image['import_id']) ? '?' . http_build_query([
                                        'download' => 'source_image', 'import' => $image['import_id'], 'image' => $image['image_id']]) :
                                        '../../app/Controllers/sbc.php?' . http_build_query([
                                            'action' => 'workbook_image', 'borehole' => $row['borehole_id'], 'page' => $image['image_id']]);
                                ?>
                                    <a href="<?= $escape($imageUrl) ?>" data-municipality-image>
                                        <img src="<?= $escape($imageUrl) ?>" loading="lazy" width="76" height="52"
                                            alt="<?= $escape($row['borehole_label'] . ' image ' . ($index + 1)) ?>">
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><span class="municipality-status <?= $status ?>"><i class="mun-status-dot" aria-hidden="true"></i><?= $status === 'verified' ? 'GIS verified' : ($status === 'review' ? 'Record only · coordinates need review' : 'Needs review') ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody></table></div>
        <?php if (empty($data['rows'])): ?><div class="compiled-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><strong>No records found</strong><p><?= $search !== '' ? 'Try a different search term or reset filters.' : 'Select another municipality to view its records.' ?></p></div><?php endif; ?>
        <div class="compiled-pagination">
            <span class="mun-page-total">Showing <?= number_format(count($data['rows'] ?? [])) ?> of <?= number_format((int) ($data['total'] ?? 0)) ?> records</span>
            <div class="mun-page-nav">
                <span class="mun-page-indicator">Page <?= $data['page'] ?? 1 ?> of <?= $data['pages'] ?? 1 ?></span>
                <?php if (($data['page'] ?? 1) > 1): ?><a class="mun-page-btn" href="<?= $escape($url(['page' => $data['page'] - 1])) ?>"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i>Previous</a><?php endif; ?>
                <?php if (($data['page'] ?? 1) < ($data['pages'] ?? 1)): ?><a class="mun-page-btn" href="<?= $escape($url(['page' => $data['page'] + 1])) ?>">Next<i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a><?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
    <?php if (!empty($reviewPictures)): ?>
        <details class="municipality-history"><summary>Unassigned workbook pictures <span><?= count($reviewPictures) ?> for review</span></summary>
            <div class="municipality-images">
                <?php foreach ($reviewPictures as $index => $picture):
                    $imageUrl = '?' . http_build_query(['download' => 'source_image',
                        'import' => $state['active_import_id'], 'image' => $picture['image_id']]);
                ?>
                    <a href="<?= $escape($imageUrl) ?>" data-municipality-image>
                        <img src="<?= $escape($imageUrl) ?>" loading="lazy" width="76" height="52"
                            alt="Unassigned picture <?= $index + 1 ?>, source row <?= (int) $picture['source_row'] ?>">
                    </a>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endif; ?>
    <details class="municipality-history"><summary>Import history <span><?= number_format(count($history)) ?> recent upload<?= count($history) === 1 ? '' : 's' ?></span></summary>
        <?php if (!$history): ?><p>No municipality workbook has been imported yet.</p><?php else: ?>
            <div class="compiled-scroll"><table class="ov-table"><thead><tr><th>Imported</th><th>Workbook</th><th>Mode</th><th>Source rows</th><th>Active rows</th><th>GIS boreholes</th><th>Issues</th><th>Status</th></tr></thead><tbody>
                <?php foreach ($history as $item): ?><tr><td><?= $escape($item['imported_at']) ?> UTC</td><td><?= $escape($item['source_file']) ?></td><td><?= $escape(str_replace('_', ' ', $item['import_mode'])) ?></td><td><?= number_format((int) $item['source_rows']) ?></td><td><?= number_format((int) $item['active_rows']) ?></td><td><?= number_format((int) $item['gis_borehole_count']) ?></td><td><?= number_format((int) $item['issue_count']) ?></td><td><?= $escape($item['status']) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </details>
    <dialog class="compiled-dialog municipality-upload-dialog" id="municipality-upload" aria-labelledby="municipality-upload-title"<?= !$preview && ($error || ($_GET['upload'] ?? '') === '1') ? ' open data-initial-open' : '' ?>>
        <div class="compiled-dialog-head"><h2 id="municipality-upload-title">Upload Municipality Dataset</h2><button type="button" class="compiled-dialog-close" data-close-dialog aria-label="Close upload">&times;</button></div>
        <p>Upload municipality worksheets or the source workbook with municipal data headers. Review the preview before applying changes.</p>
        <form method="post" enctype="multipart/form-data" class="compiled-manage-form" data-compiled-submit>
            <input type="hidden" name="csrf" value="<?= $escape($_SESSION['municipality_csrf']) ?>">
            <label>Excel workbook<input type="file" name="workbook" accept=".xlsx" required></label>
            <label>Import mode<select name="import_mode" id="municipality-import-mode">
                <option value="merge" selected>Update / Merge Records (default)</option>
                <option value="replace_selected">Replace Selected Municipality</option>
                <option value="replace_all">Replace Entire Dataset</option>
            </select></label>
            <p class="municipality-mode-note">Merge inserts new records, updates matched records, and keeps records missing from this upload.</p>
            <label class="municipality-mode-options municipality-confirm-option" data-mode="merge"><input type="checkbox" name="restore_archived" value="1"> Restore matching archived boreholes with verified coordinates</label>
            <fieldset class="municipality-mode-options" data-mode="replace_selected" hidden><legend>Municipalities to replace</legend>
                <div class="municipality-check-grid"><?php foreach (MunicipalityWorkbook::SHEETS as $name): ?><label><input type="checkbox" name="selected_municipalities[]" value="<?= $escape($name) ?>"> <?= $escape($name) ?></label><?php endforeach; ?></div>
                <label class="municipality-confirm-option"><input type="checkbox" name="allow_empty" value="1"> I understand that replacing an empty selected worksheet can remove its existing records.</label>
            </fieldset>
            <label class="municipality-mode-options municipality-confirm-option" data-mode="replace_all" hidden><input type="checkbox" name="finalized" value="1"> I confirm that this workbook is complete and finalized for all 19 municipalities.</label>
            <div class="compiled-dialog-actions"><button type="button" class="ov-button secondary" data-close-dialog>Cancel</button><button class="ov-button" type="submit" name="action" value="upload" data-loading-label="Validating workbook…">Validate and Preview</button></div>
        </form>
    </dialog>
    <?php if ($preview): ?><dialog class="compiled-dialog compiled-preview-dialog municipality-preview-dialog" id="compiled-preview-dialog" aria-labelledby="municipality-preview-title" open data-initial-open>
        <div class="compiled-dialog-head"><div><span class="ov-eyebrow">IMPORT PREVIEW · <?= $escape(str_replace('_', ' ', strtoupper($preview['mode']))) ?></span><h2 id="municipality-preview-title"><?= $escape($preview['filename']) ?></h2></div><button type="button" class="compiled-dialog-close" data-close-dialog aria-label="Close preview">&times;</button></div>
        <div class="municipality-preview-content">
        <p>Affected boreholes and layers are backed up when you confirm. <?= $preview['mode'] === 'merge' ? 'Merge keeps records missing from the workbook.' : 'Replacement removes existing records in scope that have no accepted replacement row.' ?></p>
        <div class="compiled-preview-counts municipality-preview-counts">
            <?php foreach (['new' => 'New', 'updated' => 'Updated', 'unchanged' => 'Unchanged', 'invalid' => 'Invalid', 'ambiguous' => 'Ambiguous', 'archived' => 'Archived rows excluded', 'removed' => 'Would remove'] as $key => $label): ?><span><strong><?= number_format($preview['totals'][$key] ?? 0) ?></strong> <?= $label ?></span><?php endforeach; ?>
        </div>
        <?php if (!empty($preview['restore_count'])): ?><p><?= number_format($preview['restore_count']) ?> matching archived boreholes will be restored.</p><?php endif; ?>
        <div class="municipality-preview-list"><table class="ov-table"><thead><tr><th>Municipality</th><th>Existing</th><th>Incoming</th><th>New</th><th>Updated</th><th>Unchanged</th><th>Invalid</th><th>Ambiguous</th><th>Would remove</th></tr></thead><tbody>
            <?php foreach ($preview['per_sheet'] as $name => $item): ?><tr><td><?= $escape($name) ?></td><?php foreach (['existing','incoming','new','updated','unchanged','invalid','ambiguous','removed'] as $key): ?><td><?= number_format($item[$key]) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
        </tbody></table></div>
        <p><a href="?download=validation&amp;token=<?= $escape($preview['token']) ?>">Download row-by-row import report (CSV)</a></p>
        <?php $skipped = $preview['totals']['invalid'] + $preview['totals']['ambiguous']; ?>
        <?php if ($skipped || !empty($preview['source_warnings'])): ?>
            <div class="municipality-import-warning" role="status">
                <strong>Import warnings</strong>
                <p><?php if ($skipped): ?><?= number_format($skipped) ?> flagged rows will be <?= !empty($preview['retain_source_rows']) ? 'kept for review in Municipality Data' : 'skipped' ?>. <?php endif; ?><?php if (!empty($preview['source_warnings'])): ?>Review the source warnings for pictures without a confirmed borehole and any unreadable entries. <?php endif; ?>You can confirm once the import requirements are met.</p>
            </div>
        <?php endif; ?>
        <?php if (!empty($preview['source_warnings'])): ?>
            <details class="municipality-issues"><summary>Review <?= count($preview['source_warnings']) ?> source warnings</summary>
                <ul><?php foreach ($preview['source_warnings'] as $warning): ?><li><?= $escape($warning) ?></li><?php endforeach; ?></ul>
            </details>
        <?php endif; ?>
        <?php if ($preview['review']): ?><details class="municipality-issues"><summary>Review <?= min(100, count($preview['review'])) ?> flagged records</summary><ul><?php foreach (array_slice($preview['review'], 0, 100) as $item): ?><li><?= $escape($item['sheet']) ?> row <?= (int) $item['row'] ?>, <?= $escape($item['borehole']) ?> at <?= $escape($item['depth']) ?> m: <?= $escape($item['reason']) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
        <?php if ($preview['removal_preview'] ?? []): ?><details class="municipality-issues"><summary>Review <?= number_format($preview['totals']['removed']) ?> records that would be removed</summary><ul><?php foreach ($preview['removal_preview'] as $item): ?><li><?= $escape($item['sheet']) ?> row <?= (int) $item['row'] ?>: <?= $escape($item['borehole']) ?> at <?= $escape($item['depth']) ?> m</li><?php endforeach; ?></ul><p>The CSV report lists every removal.</p></details><?php endif; ?>
        <?php if ($preview['blockers']): ?><div class="ov-alert" role="alert"><strong>Import requirements</strong><ul><?php foreach ($preview['blockers'] as $blocker): ?><li><?= $escape($blocker) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        </div>
        <form method="post" class="compiled-manage-form" data-compiled-submit><input type="hidden" name="csrf" value="<?= $escape($_SESSION['municipality_csrf']) ?>"><input type="hidden" name="preview" value="<?= $escape($preview['token']) ?>"><div class="compiled-dialog-actions"><button class="ov-button secondary" type="submit" name="action" value="cancel">Cancel Import</button><?php if ($preview['can_apply']): ?><button class="ov-button" type="submit" name="action" value="confirm" data-loading-label="Applying import…">Confirm <?= $escape($preview['mode'] === 'merge' ? 'Update / Merge' : 'Replacement') ?></button><?php endif; ?></div></form>
    </dialog><?php endif; ?>
    <dialog class="compiled-dialog municipality-image-dialog" id="municipality-image-dialog" aria-labelledby="municipality-image-title">
        <div class="compiled-dialog-head">
            <h2 id="municipality-image-title">Borehole image</h2>
            <form method="dialog"><button type="submit" class="compiled-dialog-close" aria-label="Close image" autofocus>&times;</button></form>
        </div>
        <div class="municipality-image-preview" aria-live="polite"></div>
    </dialog>
    <?php endif; ?>
</section>
</main></div></body></html>
