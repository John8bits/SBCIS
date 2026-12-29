<?php
use App\Database\Connection;
use App\Models\GeotechnicalRepository;
use App\Models\LocationDirectory;
use App\Support\AdminSession;
use App\Support\View;

require_once __DIR__ . '/../../config/bootstrap.php';

AdminSession::requireLogin();
$_SESSION['record_csrf'] = $_SESSION['record_csrf'] ?? bin2hex(random_bytes(32));
$dashboardMessage = $_SESSION['dashboard_message'] ?? null;
unset($_SESSION['dashboard_message']);
$loginSuccess = ($_GET['login'] ?? '') === 'success';
$dashboardError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['record_csrf'], $_POST['csrf']))
            throw new InvalidArgumentException('Your session expired. Reload the dashboard and try again.');
        if (($_POST['action'] ?? '') !== 'archive')
            throw new InvalidArgumentException('Unknown record action.');
        $recordId = filter_var($_POST['record_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $deleteDb = Connection::get();
        if (!$deleteDb || !(new GeotechnicalRepository($deleteDb))->archive($recordId, (int)$_SESSION['admin_id']))
            throw new InvalidArgumentException('This record no longer exists.');
        $_SESSION['dashboard_message'] = 'The borehole was archived and removed from public data.';
        header('Location: admin_dashboard.php');
        exit;
    } catch (InvalidArgumentException $error) {
        $dashboardError = $error->getMessage();
    } catch (Throwable $error) {
        error_log('Dashboard archive: ' . $error->getMessage());
        $dashboardError = 'The record could not be archived. Please try again.';
    }
}
$directory = null;
try {
    $directory = (new LocationDirectory())->all();
} catch (Throwable $error) {
    error_log('Dashboard locations: ' . $error->getMessage());
}
$escape = [View::class, 'escape'];
$available = false;
$stats = [];
$coverage = [];
$soils = [];
$capacities = [];
$recent = [];
$monthStart = new DateTimeImmutable('first day of this month');
$activity = ['labels' => [], 'boreholes' => [], 'layers' => []];
$activityBuckets = [];
for ($monthsAgo = 11; $monthsAgo >= 0; $monthsAgo--) {
    $month = $monthStart->modify('-' . $monthsAgo . ' months');
    $key = $month->format('Y-m');
    $activity['labels'][] = $month->format('M Y');
    $activityBuckets[$key] = ['boreholes' => 0, 'layers' => 0];
}
try {
    $db = Connection::get();
    if (!$db)
        throw new RuntimeException('Database unavailable.');
    $stats = $db->query('SELECT
        (SELECT COUNT(*) FROM boreholes WHERE archived_at IS NULL) AS boreholes,
        (SELECT COUNT(*) FROM soil_layers sl JOIN boreholes b ON b.borehole_id=sl.borehole_id WHERE b.archived_at IS NULL) AS layers,
        (SELECT COUNT(*) FROM municipalities) AS municipalities,
        (SELECT COUNT(*) FROM barangays) AS barangays,
        (SELECT COUNT(DISTINCT municipality_id) FROM boreholes WHERE archived_at IS NULL) AS covered,
        (SELECT COUNT(*) FROM soil_layers sl JOIN boreholes b ON b.borehole_id=sl.borehole_id WHERE b.archived_at IS NULL AND sl.bearing_capacity_kpa IS NOT NULL) AS capacity_count,
        (SELECT AVG(sl.bearing_capacity_kpa) FROM soil_layers sl JOIN boreholes b ON b.borehole_id=sl.borehole_id WHERE b.archived_at IS NULL) AS average_capacity,
        (SELECT COUNT(*) FROM soil_layers sl JOIN boreholes b ON b.borehole_id=sl.borehole_id WHERE b.archived_at IS NULL AND sl.spt_n_value IS NOT NULL) AS spt_count,
        (SELECT COUNT(*) FROM boreholes b WHERE b.archived_at IS NULL AND NOT EXISTS (SELECT 1 FROM soil_layers s WHERE s.borehole_id = b.borehole_id)) AS without_layers')->fetch();
    $coverage = $db->query('SELECT m.municipality_name AS label, COUNT(b.borehole_id) AS value FROM municipalities m
        LEFT JOIN boreholes b ON b.municipality_id = m.municipality_id AND b.archived_at IS NULL GROUP BY m.municipality_id, m.municipality_name
        HAVING value > 0 ORDER BY value DESC, label ASC LIMIT 8')->fetchAll();
    $soils = $db->query("SELECT COALESCE(NULLIF(TRIM(sl.soil_type), ''), 'Not recorded') AS label, COUNT(*) AS value FROM soil_layers sl JOIN boreholes b ON b.borehole_id=sl.borehole_id WHERE b.archived_at IS NULL GROUP BY label ORDER BY value DESC, label ASC")->fetchAll();
    if (count($soils) > 6) {
        $other = array_sum(array_column(array_slice($soils, 5), 'value'));
        $soils = array_slice($soils, 0, 5);
        $soils[] = ['label' => 'Other soil types', 'value' => $other];
    }
    $capacities = $db->query("SELECT CASE WHEN bearing_capacity_kpa IS NULL THEN 'Not recorded'
        WHEN bearing_capacity_kpa < 50 THEN 'Below 50 kPa' WHEN bearing_capacity_kpa < 100 THEN '50-99 kPa'
        WHEN bearing_capacity_kpa < 200 THEN '100-199 kPa' WHEN bearing_capacity_kpa <= 300 THEN '200-300 kPa'
        ELSE 'Above 300 kPa' END AS label, COUNT(*) AS value,
        MIN(CASE WHEN bearing_capacity_kpa IS NULL THEN 6 WHEN bearing_capacity_kpa < 50 THEN 1
        WHEN bearing_capacity_kpa < 100 THEN 2 WHEN bearing_capacity_kpa < 200 THEN 3 WHEN bearing_capacity_kpa <= 300 THEN 4 ELSE 5 END) AS position
        FROM soil_layers sl JOIN boreholes b ON b.borehole_id=sl.borehole_id WHERE b.archived_at IS NULL GROUP BY label ORDER BY position")->fetchAll();
    $activityStatement = $db->prepare("SELECT source, DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS value
        FROM (
            SELECT 'boreholes' AS source, created_at FROM boreholes WHERE archived_at IS NULL AND created_at >= ?
            UNION ALL
            SELECT 'layers' AS source, sl.created_at FROM soil_layers sl JOIN boreholes b ON b.borehole_id=sl.borehole_id WHERE b.archived_at IS NULL AND sl.created_at >= ?
        ) AS monthly_activity
        GROUP BY source, month_key ORDER BY month_key");
    $activityStart = $monthStart->modify('-11 months')->format('Y-m-01 00:00:00');
    $activityStatement->execute([$activityStart, $activityStart]);
    foreach ($activityStatement->fetchAll() as $row) {
        if (isset($activityBuckets[$row['month_key']][$row['source']]))
            $activityBuckets[$row['month_key']][$row['source']] = (int) $row['value'];
    }
    foreach ($activityBuckets as $bucket) {
        $activity['boreholes'][] = $bucket['boreholes'];
        $activity['layers'][] = $bucket['layers'];
    }
    $recent = (new GeotechnicalRepository($db))->recentBoreholes(5);
    $available = true;
} catch (Throwable $error) {
    error_log('Dashboard: ' . $error->getMessage());
}
$metric = static function ($key) use ($available, $stats, $directory) {
    if (in_array($key, ['municipalities', 'barangays'], true))
        return $directory ? number_format(count($directory[$key])) : '—';
    return $available ? number_format((int) $stats[$key]) : '—';
};
$rowChart = static fn(array $rows) => ['labels' => array_column($rows, 'label'), 'values' => array_map('intval', array_column($rows, 'value'))];
$chartData = ['coverage' => $rowChart($coverage), 'soils' => $rowChart($soils), 'capacities' => $rowChart($capacities), 'activity' => $activity];
$hasChartValues = static fn(array $values) => $available && array_sum(array_map('intval', $values)) > 0;
$title = 'Dashboard';
$subtitle = 'Soil records and location overview';
$activePage = 'admin_dashboard.php';
$bodyClass = 'dashboard-page';
$chartScriptVersion = filemtime(__DIR__ . '/../../src/js/dashboard_charts.js');
$dashboardStyleVersion = filemtime(__DIR__ . '/../../src/css/dashboard.css');
$extraHead = '<link rel="stylesheet" href="../../src/css/dashboard.css?v=' . $dashboardStyleVersion . '"><script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script><script defer src="../../src/js/dashboard_charts.js?v=' . $chartScriptVersion . '"></script>';
require __DIR__ . '/overview_shell.php';
?>
<script type="application/json"
    id="dashboard-chart-data"><?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php if ($dashboardMessage): ?>
    <div hidden data-toast data-icon="success" data-title="Archived"><?= $escape($dashboardMessage) ?></div><?php endif; ?>
<?php if ($loginSuccess): ?>
    <div hidden data-toast data-icon="success" data-title="Login successful">Welcome back.</div>
<?php endif; ?>
<?php if ($dashboardError): ?>
    <div hidden data-toast data-icon="error" data-title="Unable to delete"><?= $escape($dashboardError) ?></div>
<?php endif; ?>
<?php if (!$available): ?>
    <div hidden data-toast data-icon="error" data-title="Database unavailable">Statistics and downloads will be available
        when the connection is restored.</div><?php endif; ?>
<?php
$emptyDashboard = $available && (int) $stats['boreholes'] === 0;
$capacityPct = $available && !empty($stats['layers']) ? (int) round(100 * $stats['capacity_count'] / $stats['layers']) : null;
$sptPct = $available && !empty($stats['layers']) ? (int) round(100 * $stats['spt_count'] / $stats['layers']) : null;
$missingLayers = $available ? (int) ($stats['without_layers'] ?? 0) : null;
?>
<?php if ($available): ?>
<section class="start-panel<?= $emptyDashboard ? '' : ' has-records' ?>" aria-labelledby="start-title">
    <div class="start-panel-copy">
        <p class="start-label"><span class="start-label-dot" aria-hidden="true"></span>Southern Leyte &middot; Geotechnical Workspace</p>
        <h2 id="start-title"><?= $emptyDashboard ? 'Add your first soil records' : 'Manage soil records' ?></h2>
        <p class="start-subtitle"><?= $emptyDashboard ? 'Import an Excel workbook for multiple locations or enter one borehole and its soil layers.' : 'Review a municipality workbook before importing, log a new borehole, or inspect coverage on the GIS map.' ?></p>
        <div class="start-actions">
            <a href="municipality_data.php?upload=1" class="admin-action"><i class="fa-solid fa-arrow-up-from-bracket" aria-hidden="true"></i><span>Import workbook</span></a>
            <a href="soil_records.php?new=1" class="admin-action alternate"><i class="fa-solid fa-plus" aria-hidden="true"></i><span>Add borehole</span></a>
            <a href="admin_gis.php" class="admin-action ghost"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i><span>Open GIS Map</span></a>
        </div>
    </div>
    <?php if (!$emptyDashboard): ?>
    <div class="start-panel-badge" aria-label="Provincial coverage status">
        <span class="start-badge-dot" aria-hidden="true"></span>
        <span><strong><?= $metric('covered') ?> / <?= $metric('municipalities') ?></strong> municipalities mapped</span>
    </div>
    <?php endif; ?>
</section>
<?php else: ?>
<p class="ov-alert" role="alert">Unable to load soil records. <a href="admin_dashboard.php">Try again</a></p>
<?php endif; ?>
<section class="admin-metrics" aria-label="Location and soil record totals">
    <?php
    $metricCards = [
        ['boreholes', 'Boreholes', 'fa-location-dot', 'boreholes.php', $available ? $metric('covered') . ' municipalities mapped' : 'Geotechnical points', 'kpi-emerald'],
        ['layers', 'Soil layers', 'fa-layer-group', 'soil_layers.php', $capacityPct !== null ? $capacityPct . '% with bearing capacity' : 'Stratigraphy profiles', 'kpi-teal'],
        ['municipalities', 'Municipalities', 'fa-city', 'municipalities.php', 'Southern Leyte LGUs', 'kpi-slate'],
        ['barangays', 'Barangays', 'fa-map-pin', 'barangays.php', 'Indexed boundaries', 'kpi-earth'],
    ];
    foreach ($metricCards as [$key, $label, $icon, $href, $subtext, $tone]):
    ?>
        <a href="<?= $href ?>" class="kpi-card <?= $tone ?>">
            <div class="kpi-top">
                <span class="kpi-icon" aria-hidden="true"><i class="fa-solid <?= $icon ?>"></i></span>
                <span class="kpi-arrow" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
            </div>
            <div class="kpi-body">
                <strong><?= $metric($key) ?></strong>
                <span class="kpi-label"><?= $label ?></span>
                <small class="kpi-sub"><?= $escape($subtext) ?></small>
            </div>
        </a>
    <?php endforeach; ?>
</section>
<?php if ($emptyDashboard): ?>
<section class="admin-shortcuts" aria-labelledby="shortcuts-title">
    <h2 id="shortcuts-title">Quick access</h2>
    <div>
        <?php foreach ([
            ['admin_gis', 'GIS Map', 'Explore locations and measure distances', 'fa-map'],
            ['soil_records', 'Soil Records', 'Edit boreholes and layers or restore records', 'fa-database'],
            ['bearing_capacity', 'Bearing Capacity', 'Manage projects and SBC recommendations', 'fa-chart-column'],
            ['data_export', 'Export & Backup', 'Download datasets or a database backup', 'fa-download'],
        ] as [$dest, $label, $description, $icon]): ?>
            <a href="<?= $dest ?>.php">
                <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i>
                <div><strong><?= $label ?></strong><span><?= $description ?></span></div>
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php elseif ($available): ?>
<div class="dashboard-tabs-bar">
    <nav class="dashboard-links" aria-label="Dashboard sections">
        <a href="#recent"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i><span>Recent records</span><?php if ($recent): ?><em class="tab-count"><?= count($recent) ?></em><?php endif; ?></a>
        <a href="#insights"><i class="fa-solid fa-chart-line" aria-hidden="true"></i><span>Data insights</span></a>
        <a href="#quality"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i><span>Completeness</span></a>
    </nav>
    <span class="dashboard-live-chip"><span class="live-chip-dot" aria-hidden="true"></span>Live database</span>
</div>
<div class="dashboard-view" id="recent">
<section class="ov-card recent-card">
    <div class="ov-card-head">
        <div class="card-heading-group">
            <span class="chart-title-icon" aria-hidden="true"><i class="fa-solid fa-location-crosshairs"></i></span>
            <div>
                <h3>Recently added boreholes</h3>
                <p>Review, edit, or archive your latest investigation records</p>
            </div>
        </div>
        <a class="ov-button secondary" href="soil_records.php">View all <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
    </div>
    <?php if ($available && $recent): ?>
        <div class="ov-table-scroll">
            <table class="ov-table">
                <thead>
                    <tr>
                        <th>Borehole</th>
                        <th>Location</th>
                        <th>Depth</th>
                        <th>Soil layers</th>
                        <th>Coordinates</th>
                        <th class="record-actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $row): ?>
                        <tr>
                            <td><span class="bh-code"><?= $escape($row['display_borehole_id']) ?></span></td>
                            <td><strong class="loc-primary"><?= $escape($row['municipality_name'] ?: 'Unassigned') ?></strong><small><?= $escape($row['barangay_name'] ?: 'Barangay not recorded') ?></small>
                            </td>
                            <td><span class="meta-num"><?= $escape($row['borehole_depth_m']) ?> m</span></td>
                            <td><span class="layer-pill"><?= (int) $row['layer_count'] ?> <?= (int) $row['layer_count'] === 1 ? 'layer' : 'layers' ?></span></td>
                            <td><?php if ($row['latitude'] !== null && $row['longitude'] !== null): ?><span class="coord-chip"><?= $escape($row['latitude'] . ', ' . $row['longitude']) ?></span><?php else: ?><span class="coord-empty">Unavailable</span><?php endif; ?></td>
                            <td class="record-actions"><a class="table-action"
                                    href="soil_records.php?edit=<?= (int) $row['borehole_id'] ?>"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>Edit</a>
                                <form method="POST" class="archive-record-form"
                                    data-record-name="<?= $escape($row['borehole_code']) ?>"><input type="hidden" name="csrf"
                                        value="<?= $escape($_SESSION['record_csrf']) ?>"><input type="hidden" name="action"
                                        value="archive"><input type="hidden" name="record_id"
                                        value="<?= (int) $row['borehole_id'] ?>"><button class="table-action danger"
                                        type="submit"><i class="fa-solid fa-box-archive" aria-hidden="true"></i>Archive</button></form>
                            </td>
                        </tr><?php endforeach; ?>
                </tbody>
            </table>
        </div><?php else: ?>
        <div class="ov-empty">
            <?= $available ? 'No boreholes yet. Add one to get started.' : 'Recent records are unavailable while the database is disconnected.' ?>
        </div><?php endif; ?>
</section>
</div>
<div class="dashboard-view" id="insights">
<div class="ov-grid">
    <section class="ov-card chart-card">
        <div class="ov-card-head">
            <div class="chart-heading"><span class="chart-title-icon"><i class="fa-solid fa-chart-line" aria-hidden="true"></i></span><div>
                <h3>Monthly record activity</h3>
                <p>New boreholes and soil layers saved over time</p>
            </div></div>
            <div class="chart-range" aria-label="Activity chart period"><button type="button" data-chart-months="6"
                    aria-pressed="false">6M</button><button type="button" data-chart-months="12" class="active"
                    aria-pressed="true">12M</button></div>
        </div><?php if ($hasChartValues(array_merge($activity['boreholes'], $activity['layers']))): ?>
            <div class="chart-canvas-wrap chart-wide"><canvas id="activityChart" role="img"
                    aria-label="Monthly borehole and soil layer activity chart"></canvas></div>
            <p class="chart-hint"><i class="fa-regular fa-hand-pointer" aria-hidden="true"></i> Hover for exact totals. Click a series to open its records.</p><?php else: ?>
            <div class="ov-empty">
                <?= $available ? 'No activity recorded in the last 12 months.' : 'Chart unavailable.<br>Reconnect the database to view your data.' ?>
            </div><?php endif; ?>
    </section>
    <section class="ov-card chart-card">
        <div class="ov-card-head">
            <div class="chart-heading"><span class="chart-title-icon"><i class="fa-solid fa-chart-bar" aria-hidden="true"></i></span><div>
                <h3>Boreholes by municipality</h3>
                <p>Municipalities with the most investigation locations</p>
            </div></div>
            <div class="chart-summary">
                <strong><?= number_format(array_sum($chartData['coverage']['values'])) ?></strong><span>boreholes shown</span>
            </div>
        </div><?php if ($hasChartValues($chartData['coverage']['values'])): ?>
            <div class="chart-canvas-wrap chart-tall"><canvas id="coverageChart" role="img"
                    aria-label="Boreholes by municipality chart"></canvas></div>
            <p class="chart-hint"><i class="fa-regular fa-hand-pointer" aria-hidden="true"></i> Click a bar to view matching borehole records.</p><?php else: ?>
            <div class="ov-empty">
                <?= $available ? 'No municipality coverage data yet.' : 'Chart unavailable.<br>Reconnect the database to view your data.' ?>
            </div><?php endif; ?>
        <p class="ov-note"><?= $metric('covered') ?> municipalities have borehole records. Unassigned locations are
            excluded.</p>
    </section>
    <section class="ov-card chart-card">
        <div class="ov-card-head">
            <div class="chart-heading"><span class="chart-title-icon"><i class="fa-solid fa-chart-pie" aria-hidden="true"></i></span><div>
                <h3>Soil composition</h3>
                <p>Share of layers by recorded soil type</p>
            </div></div>
            <div class="chart-summary">
                <strong><?= number_format(array_sum($chartData['soils']['values'])) ?></strong><span>layers</span></div>
        </div><?php if ($hasChartValues($chartData['soils']['values'])): ?>
            <div class="chart-canvas-wrap chart-doughnut"><canvas id="soilChart" role="img"
                    aria-label="Soil composition chart"></canvas></div>
            <p class="chart-hint"><i class="fa-regular fa-hand-pointer" aria-hidden="true"></i> Select a legend item to compare categories, or click a segment to inspect layers.</p>
        <?php else: ?>
            <div class="ov-empty">
                <?= $available ? 'No soil layers recorded yet.' : 'Chart unavailable.<br>Reconnect the database to view your data.' ?>
            </div><?php endif; ?>
    </section>
    <section class="ov-card chart-card">
        <div class="ov-card-head">
            <div class="chart-heading"><span class="chart-title-icon"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></span><div>
                <h3>Bearing capacity distribution</h3>
                <p>Layers grouped by recorded bearing capacity</p>
            </div></div>
            <div class="chart-summary">
                <strong><?= number_format(array_sum($chartData['capacities']['values'])) ?></strong><span>layers</span>
            </div>
        </div><?php if ($hasChartValues($chartData['capacities']['values'])): ?>
            <div class="chart-canvas-wrap"><canvas id="capacityChart" role="img"
                    aria-label="Bearing capacity distribution chart"></canvas></div>
            <p class="chart-hint"><i class="fa-regular fa-hand-pointer" aria-hidden="true"></i> Hover for exact totals. Click a bar to open capacity records.</p><?php else: ?>
            <div class="ov-empty">
                <?= $available ? 'No soil layers recorded yet.' : 'Chart unavailable.<br>Reconnect the database to view your data.' ?>
            </div><?php endif; ?>
        <p class="ov-note">Stored measurements only; no design rating is assigned.</p>
    </section>
</div>
</div>
<div class="dashboard-view" id="quality">
<section class="ov-card quality-card">
    <div class="ov-card-head">
        <div class="card-heading-group">
            <span class="chart-title-icon" aria-hidden="true"><i class="fa-solid fa-clipboard-check"></i></span>
            <div>
                <h3>Record completeness</h3>
                <p>Measurement coverage and fields that may need follow-up</p>
            </div>
        </div>
        <span class="ov-status<?= !$available ? ' offline' : '' ?>"><?= $available ? 'Live database' : 'Unavailable' ?></span>
    </div>
    <div class="ov-quality">
        <div class="quality-tile">
            <div class="quality-tile-head">
                <span>Layers with bearing capacity</span>
                <i class="fa-solid fa-gauge-high" aria-hidden="true"></i>
            </div>
            <strong><?= $capacityPct !== null ? $capacityPct . '%' : '—' ?></strong>
            <div class="quality-meter" aria-hidden="true"><span style="width:<?= $capacityPct ?? 0 ?>%"></span></div>
            <small><?= $available ? number_format((int) $stats['capacity_count']) . ' of ' . number_format((int) $stats['layers']) . ' layers recorded' : 'Unavailable' ?></small>
        </div>
        <div class="quality-tile">
            <div class="quality-tile-head">
                <span>Layers with SPT values</span>
                <i class="fa-solid fa-vial-circle-check" aria-hidden="true"></i>
            </div>
            <strong><?= $sptPct !== null ? $sptPct . '%' : '—' ?></strong>
            <div class="quality-meter" aria-hidden="true"><span style="width:<?= $sptPct ?? 0 ?>%"></span></div>
            <small><?= $available ? number_format((int) $stats['spt_count']) . ' of ' . number_format((int) $stats['layers']) . ' layers recorded' : 'Unavailable' ?></small>
        </div>
        <div class="quality-tile<?= $missingLayers > 0 ? ' is-warn' : ' is-healthy' ?>">
            <div class="quality-tile-head">
                <span>Boreholes without layers</span>
                <i class="fa-solid <?= $missingLayers > 0 ? 'fa-triangle-exclamation' : 'fa-circle-check' ?>" aria-hidden="true"></i>
            </div>
            <strong><?= $metric('without_layers') ?></strong>
            <small><?= $missingLayers === 0 ? 'All boreholes have soil layer profiles' : 'Boreholes pending soil layer entry' ?></small>
        </div>
        <div class="quality-tile">
            <div class="quality-tile-head">
                <span>Mean recorded capacity</span>
                <i class="fa-solid fa-weight-scale" aria-hidden="true"></i>
            </div>
            <strong><?= $available && $stats['average_capacity'] !== null ? number_format((float) $stats['average_capacity'], 1) . ' <em>kPa</em>' : '—' ?></strong>
            <small>Average across measured soil layers</small>
        </div>
    </div>
    <div class="ov-callout">
        <div class="callout-copy">
            <span class="callout-icon" aria-hidden="true"><i class="fa-solid fa-cloud-arrow-down"></i></span>
            <div>
                <strong>Keep a copy of your records</strong>
                <p>Export datasets as CSV or download a full SQL backup anytime.</p>
            </div>
        </div>
        <a class="ov-button" href="data_export.php"><i class="fa-solid fa-download" aria-hidden="true"></i>Download backup</a>
    </div>
</section>
</div>
<?php endif; ?>
</main>
</div>
</body>

</html>
