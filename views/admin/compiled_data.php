<?php

use App\Database\Connection;
use App\Services\CompiledDataService;
use App\Support\AdminSession;
use App\Support\View;

require_once __DIR__ . '/../../config/bootstrap.php';
AdminSession::requireLogin();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$escape = [View::class, 'escape'];
$title = 'Compiled Data';
$subtitle = 'Validated Excel records / Administration';
$activePage = 'compiled_data.php';
$extraHead = '<link rel="stylesheet" href="../../src/css/compiled-data.css?v=' . filemtime(__DIR__ . '/../../src/css/compiled-data.css') . '">';
$data = ['sheet' => ($_GET['sheet'] ?? '') === 'dp 1' ? 'dp 1' : 'Sheet3', 'search' => '', 'municipality' => '', 'sort' => 'municipality', 'direction' => 'ASC', 'pageSize' => 25, 'page' => 1, 'pages' => 1, 'total' => 0, 'rows' => []];
$municipalities = [];
$detail = null;
$error = null;
try {
    $service = new CompiledDataService(Connection::get());
    $data = $service->page($_GET);
    $municipalities = $service->municipalities($data['sheet']);
    $detailId = filter_var($_GET['record'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($detailId) $detail = $service->detail($data['sheet'], $detailId);
} catch (Throwable $exception) {
    error_log('Compiled data page: ' . $exception->getMessage());
    $error = 'Compiled records could not be loaded. Apply database/compiled_data_import.sql and retry.';
}
$query = static function (array $overrides = []) use ($data): string {
    return '?' . http_build_query(array_merge([
        'sheet' => $data['sheet'], 'search' => $data['search'], 'municipality' => $data['municipality'],
        'sort' => $data['sort'], 'dir' => $data['direction'], 'page_size' => $data['pageSize'], 'page' => $data['page'],
    ], $overrides));
};
$headings = [
    'municipality' => 'Municipality', 'barangay' => 'Barangay', 'borehole_id' => 'Borehole ID',
    'latitude' => 'Latitude', 'longitude' => 'Longitude', 'depth_m' => 'Depth (m)', 'soil_classification' => 'Soil Classification',
    'spt_n_value' => 'SPT N-Value', 'bearing_capacity_kpa' => 'Soil Bearing Capacity (kPa)',
    'foundation_condition' => 'Foundation Condition / Type',
];
require __DIR__ . '/overview_shell.php';
?>
<section class="compiled-page" aria-label="Compiled Excel data">
    <div class="compiled-intro">
        <div><span class="ov-eyebrow">REFERENCE DATA</span><h2>Compiled Data</h2><p>Complete records from the two selected workbook sheets, stored separately from map records.</p></div>
        <span class="compiled-count"><?= number_format($data['total']) ?> records</span>
    </div>
    <nav class="compiled-tabs" aria-label="Workbook sheets">
        <a href="<?= $escape($query(['sheet' => 'Sheet3', 'municipality' => '', 'page' => 1, 'record' => null])) ?>" class="<?= $data['sheet'] === 'Sheet3' ? 'active' : '' ?>" <?= $data['sheet'] === 'Sheet3' ? 'aria-current="page"' : '' ?>>Sheet 3</a>
        <a href="<?= $escape($query(['sheet' => 'dp 1', 'municipality' => '', 'page' => 1, 'record' => null])) ?>" class="<?= $data['sheet'] === 'dp 1' ? 'active' : '' ?>" <?= $data['sheet'] === 'dp 1' ? 'aria-current="page"' : '' ?>>DP1</a>
    </nav>
    <?php if ($error): ?><div class="ov-alert" role="alert"><?= $escape($error) ?></div><?php endif; ?>
    <?php if ($detail): ?>
    <section class="compiled-detail" aria-labelledby="compiled-detail-title">
        <div class="compiled-detail-head"><div><span class="ov-eyebrow"><?= $escape($data['sheet']) ?> · Excel row <?= $escape($detail['source_row']) ?></span><h3 id="compiled-detail-title"><?= $escape($detail['borehole_id']) ?> · <?= $escape($detail['barangay']) ?></h3></div><a href="<?= $escape($query(['record' => null])) ?>">Close details</a></div>
        <dl><?php foreach ($headings as $key => $heading): ?>
            <div><dt><?= $escape($heading) ?></dt><dd><?= $escape($detail[$key]) ?></dd></div>
        <?php endforeach; ?></dl>
    </section>
    <?php endif; ?>
    <section class="compiled-table-card" aria-label="<?= $escape($data['sheet']) ?> records">
        <form class="compiled-filters" method="get" role="search">
            <input type="hidden" name="sheet" value="<?= $escape($data['sheet']) ?>">
            <label>Search municipality, barangay, or borehole ID<input type="search" name="search" maxlength="100" value="<?= $escape($data['search']) ?>" placeholder="Search records"></label>
            <label>Municipality<select name="municipality"><option value="">All municipalities</option><?php foreach ($municipalities as $name): ?><option value="<?= $escape($name) ?>" <?= $data['municipality'] === $name ? 'selected' : '' ?>><?= $escape($name) ?></option><?php endforeach; ?></select></label>
            <label>Rows<select name="page_size"><?php foreach ([10, 25, 50, 100] as $size): ?><option value="<?= $size ?>" <?= $data['pageSize'] === $size ? 'selected' : '' ?>><?= $size ?></option><?php endforeach; ?></select></label>
            <button type="submit" class="ov-button">Apply</button>
            <?php if ($data['search'] !== '' || $data['municipality'] !== ''): ?><a class="ov-button secondary" href="<?= $escape($query(['search' => '', 'municipality' => '', 'page' => 1])) ?>">Clear</a><?php endif; ?>
        </form>
        <div class="compiled-scroll"><table class="ov-table">
            <thead><tr><?php foreach ($headings as $key => $heading): ?>
                <?php $nextDir = $data['sort'] === $key && $data['direction'] === 'ASC' ? 'DESC' : 'ASC'; ?>
                <th scope="col" <?= $data['sort'] === $key ? 'aria-sort="' . ($data['direction'] === 'ASC' ? 'ascending' : 'descending') . '"' : '' ?>><a href="<?= $escape($query(['sort' => $key, 'dir' => $nextDir, 'page' => 1, 'record' => null])) ?>"><?= $escape($heading) ?><span aria-hidden="true"><?= $data['sort'] === $key ? ($data['direction'] === 'ASC' ? ' ↑' : ' ↓') : ' ↕' ?></span></a></th>
            <?php endforeach; ?><th scope="col">Details</th></tr></thead>
            <tbody><?php foreach ($data['rows'] as $row): ?><tr>
                <td><?= $escape($row['municipality']) ?></td><td><?= $escape($row['barangay']) ?></td><td><strong><?= $escape($row['borehole_id']) ?></strong></td>
                <td><?= $escape($row['latitude']) ?></td><td><?= $escape($row['longitude']) ?></td>
                <td><?= $escape($row['depth_m']) ?></td><td><?= $escape($row['soil_classification']) ?></td><td><?= $escape($row['spt_n_value']) ?></td>
                <td><?= $escape($row['bearing_capacity_kpa']) ?></td><td class="compiled-foundation"><?= $escape($row['foundation_condition']) ?></td>
                <td><a class="compiled-view" href="<?= $escape($query(['record' => $row['compiled_id']])) ?>#compiled-detail-title">View Details</a></td>
            </tr><?php endforeach; ?></tbody>
        </table></div>
        <?php if (!$error && !$data['rows']): ?><p class="compiled-empty">No complete compiled records match these filters.</p><?php endif; ?>
        <div class="compiled-pagination"><span>Page <?= $data['page'] ?> of <?= $data['pages'] ?></span><div><?php if ($data['page'] > 1): ?><a href="<?= $escape($query(['page' => $data['page'] - 1])) ?>">Previous</a><?php endif; ?><?php if ($data['page'] < $data['pages']): ?><a href="<?= $escape($query(['page' => $data['page'] + 1])) ?>">Next</a><?php endif; ?></div></div>
    </section>
</section>
</main></div></body></html>
