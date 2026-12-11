<?php

use App\Controllers\Admin\CompiledDataController;
use App\Database\Connection;
use App\Services\CompiledDataImport;
use App\Services\CompiledDataService;
use App\Support\AdminSession;
use App\Support\View;

require_once __DIR__ . '/../../config/bootstrap.php';
AdminSession::requireLogin();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$escape = [View::class, 'escape'];
$title = 'Compiled Data';
$subtitle = 'Reference data / Administration';
$activePage = 'compiled_data.php';
$bodyClass = 'compiled-data-page';
$extraHead = '<link rel="stylesheet" href="../../src/css/compiled-data.css?v=' . filemtime(__DIR__ . '/../../src/css/compiled-data.css') . '"><script src="../../src/js/compiled-data.js?v=' . filemtime(__DIR__ . '/../../src/js/compiled-data.js') . '" defer></script>';
$data = ['search' => '', 'municipality' => '', 'sort' => 'municipality', 'direction' => 'ASC', 'pageSize' => 25, 'page' => 1, 'pages' => 1, 'total' => 0, 'rows' => []];
$municipalities = $sheets = [];
$workbookSheets = [];
$navigationSheets = [];
$showWorkbookSummary = false;
$detail = $sheet = $preview = $error = $loadError = null;
$notice = $_SESSION['compiled_notice'] ?? null;
unset($_SESSION['compiled_notice']);
$_SESSION['compiled_csrf'] ??= bin2hex(random_bytes(32));
if (isset($_SESSION['compiled_preview']) && $_SESSION['compiled_preview']['expires'] < time()) {
    unset($_SESSION['compiled_preview']);
}
$mode = in_array($_GET['manage'] ?? null, ['new', 'replace', 'rename'], true) ? $_GET['manage'] : '';
$scope = is_string($_GET['sheet_search'] ?? null) ? mb_substr(trim($_GET['sheet_search']), 0, 80) : '';
try {
    $service = new CompiledDataService(Connection::get());
    $controller = new CompiledDataController($service);
    if (($_GET['download'] ?? '') === 'template') $controller->downloadTemplate();
    $sheets = $service->sheets();
    $id = filter_var($_GET['sheet_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $legacy = is_string($_GET['sheet'] ?? null) ? $_GET['sheet'] : '';
    $workbookSheets = array_filter($sheets, static fn (array $item): bool => str_starts_with($item['sheet_key'], 'muni-'));
    $navigationSheets = $sheets;
    if ($workbookSheets) {
        $navigationSheets = $workbookSheets + array_filter($sheets, static fn (array $item): bool =>
            !in_array($item['sheet_key'], ['Sheet3', 'dp 1', 'Consolidation'], true) &&
            !str_ends_with($item['sheet_label'], ' (previous import)'));
    }
    $showWorkbookSummary = $workbookSheets && !$id && $legacy === '' && $scope === '';
    foreach ($sheets as $candidate) {
        if (($id && (int) $candidate['sheet_id'] === $id) || (!$id && $candidate['sheet_key'] === $legacy)) {
            $sheet = $candidate;
            break;
        }
    }
    if (!$id && !$sheet && !$showWorkbookSummary) $sheet = ($workbookSheets ? reset($workbookSheets) : ($sheets[0] ?? null));
    if ($id && !$sheet) {
        http_response_code(404);
        $error = 'This sheet could not be found. Choose another sheet from the list.';
    }
    if (!$error && $scope !== '' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' &&
        (!$sheet || mb_stripos($sheet['sheet_label'], $scope) === false)) {
        $sheet = null;
        foreach ($navigationSheets as $candidate) {
            if (mb_stripos($candidate['sheet_label'], $scope) !== false) {
                $sheet = $candidate;
                break;
            }
        }
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        try {
            if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                throw new DomainException('The upload exceeds the request size limit. Choose a smaller file.');
            }
            $result = $controller->submit($_POST, $_FILES, $sheet);
            if (array_key_exists('redirect', $result)) {
                $_SESSION['compiled_notice'] = $result['notice'];
                $target = $result['redirect'] ?? ($sheet['sheet_id'] ?? null);
                header('Location: compiled_data.php' . ($target ? '?sheet_id=' . (int) $target : ''), true, 303);
                exit;
            }
            $preview = $result['preview'];
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log('Compiled data update: ' . $exception->getMessage());
            $error = 'The changes could not be saved. Upload the file again to retry.';
        }
    }

    if ($sheet) {
        $data = $service->page($_GET, $sheet['sheet_key']);
        $municipalities = $service->municipalities($sheet['sheet_key']);
        $detailId = filter_var($_GET['record'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($detailId) $detail = $service->detail($sheet['sheet_key'], $detailId);
    }
} catch (Throwable $exception) {
    error_log('Compiled data page: ' . $exception->getMessage());
    $loadError = 'Compiled records could not be loaded. Check the database and apply the Compiled Data migration.';
}
$query = static function (array $overrides = []) use ($data, $sheet, $scope): string {
    return '?' . http_build_query(array_merge([
        'sheet_id' => $sheet['sheet_id'] ?? null, 'sheet_search' => $scope,
        'search' => $data['search'], 'municipality' => $data['municipality'],
        'sort' => $data['sort'], 'dir' => $data['direction'], 'page_size' => $data['pageSize'], 'page' => $data['page'],
    ], $overrides));
};
$workbookSheet = $sheet && str_starts_with($sheet['sheet_key'], 'muni-');
$headings = CompiledDataImport::COLUMNS;
if ($workbookSheet) {
    $allowable = in_array($sheet['source_worksheet'], ['MACROHON', 'MALITBOG'], true);
    $headings['bearing_capacity_kpa'] = $allowable ? 'Allowable SBC (kPa)' : 'SBC (kPa)';
    $headings['foundation_condition'] = $allowable ? 'Foundation Condition' : 'Foundation Condition / Foundation Type';
}
$hasSourceNumber = $workbookSheet && !in_array($sheet['source_worksheet'], ['ANAHAWAN', 'HINUNDAYAN', 'LILOAN', 'PADRE BURGOS', 'SAINT BERNARD', 'SAN FRANCISCO'], true);
$visibleSheets = array_filter($navigationSheets, static fn (array $entry): bool => $scope === '' || mb_stripos($entry['sheet_label'], $scope) !== false);
require __DIR__ . '/overview_shell.php';
?>
<section class="compiled-page" aria-label="Compiled data">
    <div class="compiled-intro">
        <p>Manage and view compiled Excel records.</p>
        <?php if (!$loadError): ?><a class="ov-button" href="<?= $escape($query(['manage' => 'new'])) ?>" data-open-dialog="compiled-new-dialog">+ New Sheet</a><?php endif; ?>
    </div>
    <?php if ($loadError || ($error && ($mode === '' || $preview))): ?><div class="ov-alert" role="alert"><?= $escape($loadError ?? $error) ?></div><?php endif; ?>
    <?php if ($notice): ?><p class="compiled-notice" role="status"><?= $escape($notice) ?></p><?php endif; ?>
    <?php if (!$loadError): ?>
    <section class="compiled-sheets" aria-label="Sheets">
        <div class="compiled-sheet-bar"><nav class="compiled-tabs" aria-label="Compiled data sheets">
            <?php if ($workbookSheets): ?><a href="compiled_data.php"<?= $showWorkbookSummary ? ' class="active" aria-current="page"' : '' ?>>Summary of Borehole Records</a><?php endif; ?>
            <?php foreach ($visibleSheets as $entry): $selected = $sheet && $entry['sheet_id'] === $sheet['sheet_id']; ?>
            <a href="?<?= $escape(http_build_query(['sheet_id' => $entry['sheet_id'], 'sheet_search' => $scope])) ?>"<?= $selected ? ' class="active" aria-current="page"' : '' ?>><?= $escape($entry['sheet_label']) ?></a>
            <?php endforeach; ?>
        </nav><div class="compiled-sheet-tools">
            <form class="compiled-sheet-search" method="get" role="search">
                <?php if ($sheet): ?><input type="hidden" name="sheet_id" value="<?= (int) $sheet['sheet_id'] ?>"><?php endif; ?>
                <label class="compiled-visually-hidden" for="compiled-sheet-search">Find a sheet</label>
                <input id="compiled-sheet-search" type="search" name="sheet_search" maxlength="80" value="<?= $escape($scope) ?>" placeholder="Find a sheet">
                <button type="submit" aria-label="Search sheets"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
                <?php if ($scope !== ''): ?><a href="<?= $escape($query(['sheet_search' => null])) ?>" aria-label="Clear sheet search">&times;</a><?php endif; ?>
            </form>
            <?php if ($sheet): ?><details class="compiled-menu"><summary aria-label="Actions for <?= $escape($sheet['sheet_label']) ?>" title="Sheet actions"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></summary><div class="compiled-menu-list"><a href="<?= $escape($query(['manage' => 'rename'])) ?>" data-open-dialog="compiled-rename-dialog">Rename Sheet</a><a href="<?= $escape($query(['manage' => 'replace'])) ?>" data-open-dialog="compiled-replace-dialog">Replace Data</a></div></details><?php endif; ?>
        </div></div>
        <?php if (!$visibleSheets): ?><p class="compiled-sheet-empty"><?= $scope !== '' ? 'No sheets match your search.' : 'No sheets have been added yet. Create one to get started.' ?></p><?php endif; ?>
    </section>
    <?php require __DIR__ . '/compiled_data_manage.php'; ?>
    <?php endif; ?>
    <?php if ($showWorkbookSummary && !$loadError): ?>
    <section class="compiled-table-card compiled-workbook" aria-label="Summary of Borehole Records">
        <div class="compiled-table-head"><div><strong>Summary of Borehole Records</strong></div></div>
        <p class="compiled-workbook-note">Counts are from the Excel summary. Select a municipality to view its verified imported measurements.</p>
        <div class="compiled-scroll"><table class="ov-table compiled-workbook-summary">
            <thead><tr><th scope="col">Municipality</th><th scope="col">No. of Barangays Covered</th><th scope="col">Total Boreholes</th></tr></thead>
            <tbody><?php foreach ($workbookSheets as $entry): ?><tr>
                <th scope="row"><a href="?sheet_id=<?= (int) $entry['sheet_id'] ?>"><?= $escape($entry['sheet_label']) ?></a></th>
                <td><?= (int) $entry['workbook_barangays'] ?></td><td><?= (int) $entry['workbook_boreholes'] ?></td>
            </tr><?php endforeach; ?></tbody>
            <tfoot><tr><th scope="row">TOTAL</th><td><?= array_sum(array_column($workbookSheets, 'workbook_barangays')) ?></td><td><?= array_sum(array_column($workbookSheets, 'workbook_boreholes')) ?></td></tr></tfoot>
        </table></div>
    </section>
    <?php endif; ?>
    <?php if ($sheet && !$loadError): ?>
    <?php if ($detail): ?>
    <dialog class="compiled-dialog compiled-detail-dialog" aria-labelledby="compiled-detail-title" open data-initial-open>
        <div class="compiled-dialog-head"><div><span class="ov-eyebrow"><?= $escape($sheet['sheet_label']) ?> · Source row <?= $escape($detail['source_row']) ?></span><h2 id="compiled-detail-title"><?= $escape($detail['borehole_id']) ?> · <?= $escape($detail['barangay']) ?></h2></div><a href="<?= $escape($query(['record' => null])) ?>" class="compiled-dialog-close" data-close-dialog aria-label="Close details">&times;</a></div>
        <dl><?php foreach ($headings as $key => $heading): ?>
            <div><dt><?= $escape($heading) ?></dt><dd><?= $escape($detail[$key]) ?></dd></div>
        <?php endforeach; ?></dl>
        <div class="compiled-dialog-actions"><a class="ov-button secondary" href="<?= $escape($query(['record' => null])) ?>" data-close-dialog>Close details</a></div>
    </dialog>
    <?php endif; ?>
    <section class="compiled-table-card<?= $workbookSheet ? ' compiled-workbook' : '' ?>" aria-label="<?= $escape($sheet['sheet_label']) ?> records">
        <div class="compiled-table-head"><div><strong><?= $escape($sheet['sheet_label']) ?> records</strong><?php if ($sheet['imported_at']): ?><span>Last imported <?= $escape(substr($sheet['imported_at'], 0, 16)) ?> UTC</span><?php endif; ?></div><span><?= number_format((int) $sheet['record_count']) ?> total</span></div>
        <form class="compiled-filters" method="get" role="search">
            <input type="hidden" name="sheet_id" value="<?= (int) $sheet['sheet_id'] ?>">
            <input type="hidden" name="sheet_search" value="<?= $escape($scope) ?>">
            <label class="compiled-search-field"><span>Search records</span><input type="search" name="search" maxlength="100" value="<?= $escape($data['search']) ?>" placeholder="Municipality, barangay, or borehole ID"></label>
            <label class="compiled-municipality-field"><span>Municipality</span><select name="municipality"><option value="">All municipalities</option><?php foreach ($municipalities as $name): ?><option value="<?= $escape($name) ?>" <?= $data['municipality'] === $name ? 'selected' : '' ?>><?= $escape($name) ?></option><?php endforeach; ?></select></label>
            <label class="compiled-rows-field"><span>Rows</span><select name="page_size"><?php foreach ([10, 25, 50, 100] as $size): ?><option value="<?= $size ?>" <?= $data['pageSize'] === $size ? 'selected' : '' ?>><?= $size ?></option><?php endforeach; ?></select></label>
            <button type="submit" class="ov-button">Apply</button><a class="ov-button secondary" href="<?= $escape($query(['search' => '', 'municipality' => '', 'page' => 1])) ?>">Reset Filters</a>
        </form>
        <div class="compiled-scroll"><table class="ov-table">
            <thead><tr><?php if ($hasSourceNumber): ?><th scope="col">No.</th><?php endif; ?><?php foreach ($headings as $key => $heading): ?>
                <?php if ($workbookSheet && $key === 'borehole_id'): ?><th scope="col"><?= $allowable ? 'Projects' : 'Project' ?></th><?php endif; ?>
                <?php $nextDir = $data['sort'] === $key && $data['direction'] === 'ASC' ? 'DESC' : 'ASC'; ?>
                <th scope="col" <?= $data['sort'] === $key ? 'aria-sort="' . ($data['direction'] === 'ASC' ? 'ascending' : 'descending') . '"' : '' ?>><a href="<?= $escape($query(['sort' => $key, 'dir' => $nextDir, 'page' => 1, 'record' => null])) ?>"><?= $escape($heading) ?><span aria-hidden="true"><?= $data['sort'] === $key ? ($data['direction'] === 'ASC' ? ' ↑' : ' ↓') : ' ↕' ?></span></a></th>
            <?php endforeach; ?><?php if (!$workbookSheet): ?><th scope="col">Details</th><?php endif; ?></tr></thead>
            <tbody><?php foreach ($data['rows'] as $row): ?><tr>
                <?php if ($hasSourceNumber): ?><td><?= $escape($row['source_number'] ?? '') ?></td><?php endif; ?>
                <td><?= $escape($row['municipality']) ?></td><td><?= $escape($row['barangay']) ?></td><?php if ($workbookSheet): ?><td><?= $escape($row['source_project'] ?? '') ?></td><?php endif; ?><td><?php if ($workbookSheet): ?><a class="compiled-record-link" href="<?= $escape($query(['record' => $row['compiled_id']])) ?>#compiled-detail-title"><?= $escape($row['borehole_id']) ?></a><?php else: ?><strong><?= $escape($row['borehole_id']) ?></strong><?php endif; ?></td>
                <td><?= $escape($row['latitude']) ?></td><td><?= $escape($row['longitude']) ?></td>
                <td><?= $escape($row['depth_m']) ?></td><td><?= $escape($row['soil_classification']) ?></td><td><?= $escape($row['spt_n_value']) ?></td>
                <td><?= $escape($row['bearing_capacity_kpa']) ?></td><td class="compiled-foundation"><?= $escape($row['foundation_condition']) ?></td>
                <?php if (!$workbookSheet): ?><td><a class="compiled-view" href="<?= $escape($query(['record' => $row['compiled_id']])) ?>#compiled-detail-title">View Details</a></td><?php endif; ?>
            </tr><?php endforeach; ?></tbody>
        </table></div>
        <?php if (!$error && !$data['rows']): ?><div class="compiled-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><strong>No records found</strong><p><?= $data['search'] !== '' || $data['municipality'] !== '' ? 'Try another search or reset the filters.' : 'This sheet has no records yet.' ?></p></div><?php endif; ?>
        <div class="compiled-pagination"><span>Showing <?= $data['total'] ? (($data['page'] - 1) * $data['pageSize'] + 1) : 0 ?>–<?= min($data['total'], $data['page'] * $data['pageSize']) ?> of <?= number_format($data['total']) ?> records</span><div><span>Page <?= $data['page'] ?> of <?= $data['pages'] ?></span><?php if ($data['page'] > 1): ?><a href="<?= $escape($query(['page' => $data['page'] - 1])) ?>">Previous</a><?php endif; ?><?php if ($data['page'] < $data['pages']): ?><a href="<?= $escape($query(['page' => $data['page'] + 1])) ?>">Next</a><?php endif; ?></div></div>
    </section>
<?php endif; ?>
</section>
</main></div></body></html>
