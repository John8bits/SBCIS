<?php
use App\Controllers\MapController;
use App\Support\AdminSession;
use App\Support\View;

require_once __DIR__ . '/../../config/bootstrap.php';

AdminSession::requireLogin();

// Boreholes are embedded in this page as JSON. Never serve a stale page after
// an administrator saves or edits a record.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$mapData = (new MapController())->data('Admin map', true);
$boreholes = $mapData['boreholes'];
$recordsAvailable = $mapData['recordsAvailable'];
$catalogueTruncated = $mapData['catalogueTruncated'];
$escape = [View::class, 'escape'];
$title = 'GIS Map';
$activePage = 'admin_gis.php';
$gisCssVersion = filemtime(__DIR__ . '/../../src/css/gis.css');
$gisJsVersion = filemtime(__DIR__ . '/../../src/js/gis.js');
$interpolationAdmin = true;
$_SESSION['interpolation_csrf'] = $_SESSION['interpolation_csrf'] ?? bin2hex(random_bytes(32));
$interpolationVersion = filemtime(__DIR__ . '/../../src/js/interpolation.js');
$mapThemeVersion = filemtime(__DIR__ . '/../../src/css/map-theme.css');
$extraHead = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><link rel="stylesheet" href="../../src/css/gis.css?v=' . $gisCssVersion . '"><link rel="stylesheet" href="../../src/css/map-theme.css?v=' . $mapThemeVersion . '"><script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><script defer src="https://cdn.jsdelivr.net/npm/d3@7.9.0/dist/d3.min.js"></script><script defer src="../../src/js/interpolation.js?v=' . $interpolationVersion . '"></script><script defer src="../../src/js/gis.js?v=' . $gisJsVersion . '"></script>';
$sourcePoints = [];
if ($recordsAvailable) {
    $sourcePoints = App\Database\Connection::get()->query("SELECT DISTINCT b.borehole_id,b.borehole_depth_m,b.source_project AS project_name,r.source_sheet,r.barangay,
        r.borehole_label,r.latitude_raw,r.longitude_raw FROM municipality_dataset_rows r
        JOIN boreholes b ON b.borehole_id=r.borehole_id AND b.source_dataset_id=r.import_id
        WHERE r.is_current=1 AND b.archived_at IS NULL AND b.latitude IS NULL
        ORDER BY r.source_sheet,b.borehole_id")->fetchAll(PDO::FETCH_ASSOC);
    $layers = App\Database\Connection::get()->query("SELECT sl.borehole_id,sl.soil_layer_id,sl.layer_number,
        sl.soil_type,sl.soil_classification,sl.soil_description,sl.depth_from_m,sl.depth_to_m,
        sl.spt_n_value,sl.bearing_capacity_kpa FROM soil_layers sl JOIN boreholes b USING(borehole_id)
        WHERE b.archived_at IS NULL AND b.latitude IS NULL ORDER BY sl.borehole_id,sl.layer_number")
        ->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
    foreach ($sourcePoints as &$point) {
        $point['layers'] = $layers[$point['borehole_id']] ?? [];
    }
    unset($point);
}
$extraHead .= '<script defer src="../../src/js/workbook-points.js?v=sites3-' . filemtime(__DIR__ . '/../../src/js/workbook-points.js') . '"></script>';
require __DIR__ . '/overview_shell.php';
?>
<script>window.SBCIS_SOURCE_POINTS = <?= json_encode($sourcePoints, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>; window.SBCIS_MAP_BASE = '../../'; window.SBCIS_BOREHOLES = <?= json_encode($boreholes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>; window.SBCIS_RECORDS_AVAILABLE = <?= $recordsAvailable ? 'true' : 'false' ?>; window.SBCIS_CATALOGUE_TRUNCATED = <?= $catalogueTruncated ? 'true' : 'false' ?>; window.SBCIS_BOREHOLE_ENDPOINT = '../../app/Controllers/boreholes.php';</script>
<div class="admin-map-workspace"><?php require __DIR__ . '/../partials/map_explorer.php'; ?></div>
</main>
</div>
</body>

</html>
