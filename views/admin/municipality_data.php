<?php

use App\Database\Connection;
use App\Services\MunicipalityDatasetService;
use App\Services\MunicipalityWorkbook;
use App\Support\AdminSession;
use App\Support\View;

require_once __DIR__ . '/../../config/bootstrap.php';
AdminSession::requireLogin();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$escape = [View::class, 'escape'];
$title = 'Municipality Data';
$subtitle = 'Official soil investigation dataset / Administration';
$activePage = 'municipality_data.php';
$bodyClass = 'compiled-data-page';
$extraHead = '<link rel="stylesheet" href="../../src/css/compiled-data.css?v=' . filemtime(__DIR__ . '/../../src/css/compiled-data.css') . '">' .
    '<link rel="stylesheet" href="../../src/css/municipality-data.css?v=' . filemtime(__DIR__ . '/../../src/css/municipality-data.css') . '">' .
    '<script src="../../src/js/compiled-data.js?v=' . filemtime(__DIR__ . '/../../src/js/compiled-data.js') . '" defer></script>';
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
if ($preview && ($preview['expires'] ?? 0) < time()) {
    if (is_file($preview['path'] ?? '')) @unlink($preview['path']);
    unset($_SESSION['municipality_preview']);
    $preview = null;
}
if (($_GET['download'] ?? '') === 'validation' && $preview &&
    is_string($_GET['token'] ?? null) && hash_equals($preview['token'], $_GET['token']) &&
    $preview['admin_id'] === (int) $_SESSION['admin_id']) {
    $json = file_get_contents($preview['path']);
    if ($json === false || !hash_equals($preview['staged_sha256'], hash('sha256', $json))) {
        http_response_code(410);
        exit('The validation preview is no longer available.');
    }
    $report = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="municipality-validation-report.csv"');
    header('X-Content-Type-Options: nosniff');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Worksheet', 'Source row', 'Municipality', 'Barangay', 'Project', 'Borehole ID',
        'Latitude', 'Longitude', 'Coordinate status', 'Depth', 'Soil classification', 'SPT N-value',
        'SBC (kPa)', 'Foundation condition', 'Active eligible', 'Issues'], ',', '"', '');
    $safe = static function ($value): string {
        $text = (string) ($value ?? '');
        return preg_match('/^\s*[=+@-]/u', $text) ? "'" . $text : $text;
    };
    foreach ($report['rows'] as $row) {
        fputcsv($output, array_map($safe, [$row['sheet'], $row['source_row'], $row['municipality'], $row['barangay'],
            $row['project'], $row['borehole'], $row['latitude_raw'], $row['longitude_raw'],
            $report['groups'][$row['group_key']]['coordinate_status'] ?? 'missing', $row['depth_raw'],
            $row['soil'], $row['spt_raw'], $row['sbc_raw'], $row['foundation'],
            $row['eligible'] ? 'Yes' : 'No', implode('; ', $row['issues'])]), ',', '"', '');
    }
    fclose($output);
    exit;
}
try {
    $service = new MunicipalityDatasetService(Connection::get());
    $state = $service->state();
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
        $csrf = $_POST['csrf'] ?? null;
        if (!is_string($csrf) || !hash_equals($_SESSION['municipality_csrf'], $csrf)) {
            throw new DomainException('The form expired. Reload the page and try again.');
        }
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        if ($action === 'upload') {
            $file = $_FILES['workbook'] ?? [];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
                !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
                throw new DomainException('Choose a completed .xlsx upload.');
            }
            $filename = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
            if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'xlsx') {
                throw new DomainException('Only .xlsx workbooks are accepted.');
            }
            $parsed = (new MunicipalityWorkbook())->parseFile($file['tmp_name']);
            $json = json_encode($parsed, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
            $staged = tempnam(sys_get_temp_dir(), 'sbcis-municipality-');
            if ($staged === false || file_put_contents($staged, $json) !== strlen($json)) {
                throw new DomainException('The validated workbook could not be staged. Try again.');
            }
            @chmod($staged, 0600);
            if ($preview && is_file($preview['path'])) @unlink($preview['path']);
            $eligibleGroups = [];
            foreach ($parsed['rows'] as $row) if ($row['eligible']) $eligibleGroups[$row['group_key']] = true;
            $preview = ['token' => bin2hex(random_bytes(32)), 'expires' => time() + 1800,
                'admin_id' => (int) $_SESSION['admin_id'], 'path' => $staged,
                'staged_sha256' => hash('sha256', $json), 'source_sha256' => hash_file('sha256', $file['tmp_name']),
                'filename' => mb_substr($filename, 0, 255), 'revision' => (int) $state['revision'],
                'sheets' => $parsed['sheets'], 'issues' => $parsed['issues'],
                'source_rows' => count($parsed['rows']),
                'active_rows' => count(array_filter($parsed['rows'], static fn(array $r) => $r['eligible'])),
                'gis_boreholes' => count(array_filter($parsed['groups'], static fn(array $g, string $key) =>
                    isset($eligibleGroups[$key]) && $g['coordinate_status'] === 'verified', ARRAY_FILTER_USE_BOTH)),
                'previous_boreholes' => $service->legacyCount()];
            $_SESSION['municipality_preview'] = $preview;
        } elseif ($action === 'cancel' || $action === 'confirm') {
            $token = $_POST['preview'] ?? null;
            if (!$preview || !is_string($token) || !hash_equals($preview['token'], $token) ||
                $preview['admin_id'] !== (int) $_SESSION['admin_id']) {
                throw new DomainException('This preview expired. Upload the workbook again.');
            }
            if ($action === 'cancel') {
                if (is_file($preview['path'])) @unlink($preview['path']);
                unset($_SESSION['municipality_preview']);
                $_SESSION['municipality_notice'] = 'Dataset replacement canceled. Active records were not changed.';
                header('Location: municipality_data.php', true, 303);
                exit;
            }
            $json = file_get_contents($preview['path']);
            if ($json === false || !hash_equals($preview['staged_sha256'], hash('sha256', $json))) {
                throw new DomainException('The staged preview is unavailable or changed. Upload the workbook again.');
            }
            $parsed = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            $result = $service->replace($parsed, $preview['filename'], $preview['source_sha256'],
                (int) $_SESSION['admin_id'], (int) $preview['revision']);
            @unlink($preview['path']);
            unset($_SESSION['municipality_preview']);
            try {
                (new App\Controllers\InterpolationController())->publication()->regenerate();
            } catch (Throwable $generationError) {
                error_log('Municipality interpolation refresh: ' . $generationError->getMessage());
            }
            $_SESSION['municipality_notice'] = "Imported {$result['active_rows']} depth records and {$result['boreholes']} boreholes; " .
                "{$result['gis_boreholes']} have verified GIS coordinates. Previous imported records were backed up.";
            header('Location: municipality_data.php', true, 303);
            exit;
        } else throw new DomainException('Choose an available Municipality Data action.');
    }
    $counts = $service->counts();
    $history = $service->history();
    $data = $service->page($selection, $search, $page, $perPage);
} catch (DomainException $failure) {
    $error = $failure->getMessage();
} catch (Throwable $failure) {
    error_log('Municipality Data: ' . $failure->getMessage());
    $loadError = 'Municipality Data could not be loaded. Apply database/municipality_dataset_migration.sql before using this page.';
}
$url = static fn(array $change = []): string => '?' . http_build_query(array_merge([
    'municipality' => $selection, 'search' => $search, 'rows' => $perPage, 'page' => $data['page'] ?? 1,
], $change));
require __DIR__ . '/overview_shell.php';
?>
<section class="compiled-page municipality-page" aria-label="Municipality Data">
    <div class="compiled-intro"><p>Official municipality worksheets are the source for active borehole and soil records.</p>
        <?php if (!$loadError): ?><a class="ov-button" href="#municipality-upload" data-open-dialog="municipality-upload">Upload Municipality Dataset</a><?php endif; ?></div>
    <?php if ($loadError || $error): ?><div class="ov-alert" role="alert"><?= $escape($loadError ?? $error) ?></div><?php endif; ?>
    <?php if ($notice): ?><div class="compiled-notice" role="status"><?= $escape($notice) ?></div><?php endif; ?>
    <?php if (!$loadError): ?>
    <div class="municipality-summary">
        <div><span>Active source</span><strong><?= $escape($state['source_file'] ?? 'No municipality dataset imported') ?></strong></div>
        <div><span>Depth records</span><strong><?= number_format((int) ($state['active_rows'] ?? 0)) ?></strong></div>
        <div><span>Boreholes</span><strong><?= number_format((int) ($state['borehole_count'] ?? 0)) ?></strong></div>
        <div><span>GIS verified</span><strong><?= number_format((int) ($state['gis_borehole_count'] ?? 0)) ?></strong></div>
        <div><span>Needs review</span><strong><?= number_format((int) ($state['issue_count'] ?? 0)) ?></strong></div>
    </div>
    <?php if ($state['active_import_id'] ?? null): ?><p class="municipality-validation-link"><a href="?download=active_validation">Download active validation report</a> · Unverified locations stay off GIS until corrected in a replacement workbook.</p><?php endif; ?>
    <section class="compiled-sheets" aria-label="Municipality worksheets"><nav class="compiled-tabs municipality-tabs" aria-label="Municipalities">
        <?php foreach (MunicipalityWorkbook::SHEETS as $name): ?><a href="<?= $escape($url(['municipality' => $name, 'search' => '', 'page' => 1])) ?>"<?= $selection === $name ? ' class="active" aria-current="page"' : '' ?>><?= $escape($name) ?> <span><?= number_format($counts[$name]['records'] ?? 0) ?></span></a><?php endforeach; ?>
    </nav></section>
    <section class="compiled-table-card" aria-label="<?= $escape($selection) ?> records">
        <div class="compiled-table-head"><div><strong><?= $escape($selection) ?></strong><span><?= ($counts[$selection]['records'] ?? 0) ? 'Source worksheet records' : 'No source records in this municipality' ?></span></div><span><?= number_format((int) ($counts[$selection]['boreholes'] ?? 0)) ?> boreholes · <?= number_format((int) ($counts[$selection]['gis_boreholes'] ?? 0)) ?> on GIS</span></div>
        <form class="compiled-filters" method="get" role="search"><label class="compiled-municipality-field"><span>Municipality</span><select name="municipality"><?php foreach (MunicipalityWorkbook::SHEETS as $name): ?><option value="<?= $escape($name) ?>"<?= $selection === $name ? ' selected' : '' ?>><?= $escape($name) ?></option><?php endforeach; ?></select></label>
            <label class="compiled-search-field"><span>Search records</span><input type="search" name="search" value="<?= $escape($search) ?>" maxlength="100" placeholder="Barangay, project, or borehole ID"></label>
            <label class="compiled-rows-field"><span>Rows</span><select name="rows"><?php foreach ([10,25,50,100] as $size): ?><option value="<?= $size ?>"<?= $perPage === $size ? ' selected' : '' ?>><?= $size ?></option><?php endforeach; ?></select></label>
            <button class="ov-button" type="submit">Apply</button><a class="ov-button secondary" href="<?= $escape($url(['search' => '', 'page' => 1])) ?>">Reset</a></form>
        <div class="compiled-scroll"><table class="ov-table"><thead><tr><th>Source row</th><th>Barangay</th><th>Project</th><th>Borehole ID</th><th>Latitude</th><th>Longitude</th><th>Depth (m)</th><th>Soil classification</th><th>SPT N-value</th><th>SBC (kPa)</th><th>Foundation condition</th><th>Status</th></tr></thead><tbody>
            <?php foreach (($data['rows'] ?? []) as $row): ?><tr><td><?= (int) $row['source_row'] ?></td><td><?= $escape($row['barangay']) ?></td><td><?= $escape($row['project']) ?></td><td><strong><?= $escape($row['borehole_label']) ?></strong></td><td><?= $escape($row['latitude_raw']) ?></td><td><?= $escape($row['longitude_raw']) ?></td><td><?= $escape($row['depth_raw']) ?></td><td><?= $escape($row['soil_classification']) ?></td><td><?= $escape($row['spt_raw']) ?></td><td><?= $escape($row['bearing_capacity_raw']) ?></td><td><?= $escape($row['foundation_condition']) ?></td><td><?= $row['active_eligible'] ? ($row['coordinate_status'] === 'verified' ? 'GIS verified' : 'Record only · coordinates need review') : 'Needs review' ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <?php if (empty($data['rows'])): ?><div class="compiled-empty"><strong>No records found</strong><p><?= $search !== '' ? 'Try a different search.' : ($selection === 'Limasawa' ? 'Limasawa has no data in this workbook.' : 'Upload an official municipality workbook to begin.') ?></p></div><?php endif; ?>
        <div class="compiled-pagination"><span><?= number_format((int) ($data['total'] ?? 0)) ?> records</span><div><span>Page <?= $data['page'] ?? 1 ?> of <?= $data['pages'] ?? 1 ?></span><?php if (($data['page'] ?? 1) > 1): ?><a href="<?= $escape($url(['page' => $data['page'] - 1])) ?>">Previous</a><?php endif; ?><?php if (($data['page'] ?? 1) < ($data['pages'] ?? 1)): ?><a href="<?= $escape($url(['page' => $data['page'] + 1])) ?>">Next</a><?php endif; ?></div></div>
    </section>
    <section class="municipality-history" aria-label="Import history"><h2>Import history</h2><?php if (!$history): ?><p>No municipality workbook has been imported yet.</p><?php else: ?><div class="compiled-scroll"><table class="ov-table"><thead><tr><th>Imported</th><th>Workbook</th><th>Source rows</th><th>Active rows</th><th>GIS boreholes</th><th>Issues</th><th>Status</th></tr></thead><tbody><?php foreach ($history as $item): ?><tr><td><?= $escape($item['imported_at']) ?> UTC</td><td><?= $escape($item['source_file']) ?></td><td><?= number_format((int) $item['source_rows']) ?></td><td><?= number_format((int) $item['active_rows']) ?></td><td><?= number_format((int) $item['gis_borehole_count']) ?></td><td><?= number_format((int) $item['issue_count']) ?></td><td><?= $escape($item['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
    <dialog class="compiled-dialog" id="municipality-upload" aria-labelledby="municipality-upload-title"<?= $error && !$preview ? ' open data-initial-open' : '' ?>><div class="compiled-dialog-head"><h2 id="municipality-upload-title">Upload Municipality Dataset</h2><button type="button" class="compiled-dialog-close" data-close-dialog aria-label="Close upload">&times;</button></div><p>Upload the workbook containing the 19 municipality worksheets. Other worksheets are ignored. You will review counts and issues before replacing active data.</p><form method="post" enctype="multipart/form-data" class="compiled-manage-form" data-compiled-submit><input type="hidden" name="csrf" value="<?= $escape($_SESSION['municipality_csrf']) ?>"><label>Excel workbook<input type="file" name="workbook" accept=".xlsx" required></label><div class="compiled-dialog-actions"><button type="button" class="ov-button secondary" data-close-dialog>Cancel</button><button class="ov-button" type="submit" name="action" value="upload" data-loading-label="Validating workbook…">Validate and Preview</button></div></form></dialog>
    <?php if ($preview): ?><dialog class="compiled-dialog compiled-preview-dialog" id="compiled-preview-dialog" aria-labelledby="municipality-preview-title" open data-initial-open><div class="compiled-dialog-head"><div><span class="ov-eyebrow">REPLACEMENT PREVIEW</span><h2 id="municipality-preview-title"><?= $escape($preview['filename']) ?></h2></div><button type="button" class="compiled-dialog-close" data-close-dialog aria-label="Close preview">&times;</button></div>
        <p>The current imported dataset stays active until you confirm. Original boreholes and soil layers are backed up in the database before replacement.</p>
        <div class="compiled-preview-counts"><span><?= number_format($preview['source_rows']) ?> source rows</span><span><?= number_format($preview['active_rows']) ?> valid depth rows</span><span><?= number_format($preview['gis_boreholes']) ?> coordinate candidates</span><span><?= number_format($preview['previous_boreholes']) ?> existing imported boreholes to replace</span></div>
        <div class="municipality-preview-list"><table class="ov-table"><thead><tr><th>Municipality</th><th>Source rows</th><th>Valid rows</th><th>Boreholes</th><th>Issues</th></tr></thead><tbody><?php foreach ($preview['sheets'] as $name => $item): ?><tr><td><?= $escape($name) ?></td><td><?= (int) $item['source_rows'] ?></td><td><?= (int) $item['valid_rows'] ?></td><td><?= (int) $item['mapped_boreholes'] ?></td><td><?= (int) $item['issues'] ?></td></tr><?php endforeach; ?></tbody></table></div>
        <p><a href="?download=validation&amp;token=<?= $escape($preview['token']) ?>">Download full validation report (CSV)</a></p>
        <?php if ($preview['issues']): ?><details class="municipality-issues"><summary>Review <?= min(100, count($preview['issues'])) ?> of <?= count($preview['issues']) ?> validation issues</summary><ul><?php foreach (array_slice($preview['issues'], 0, 100) as $issue): ?><li><?= $escape($issue['sheet']) ?> row <?= (int) $issue['row'] ?>: <?= $escape($issue['message']) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
        <form method="post" class="compiled-manage-form" data-compiled-submit><input type="hidden" name="csrf" value="<?= $escape($_SESSION['municipality_csrf']) ?>"><input type="hidden" name="preview" value="<?= $escape($preview['token']) ?>"><div class="compiled-dialog-actions"><button class="ov-button secondary" type="submit" name="action" value="cancel">Cancel Import</button><button class="ov-button" type="submit" name="action" value="confirm" data-loading-label="Replacing records…">Confirm Dataset Replacement</button></div></form></dialog><?php endif; ?>
    <?php endif; ?>
</section>
</main></div></body></html>
