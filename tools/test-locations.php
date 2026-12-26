<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../app/Models/locations.php';
$checks = 0;
function locationCheck(bool $ok, string $message): void { global $checks; if (!$ok) throw new RuntimeException($message); $checks++; }
$snapshot = json_decode(file_get_contents(__DIR__ . '/../database/locations_snapshot.json'), true);
locationCheck(sbcis_validate_locations($snapshot), 'Bundled API response must be valid');
$invalid = $snapshot; $invalid['barangays'][0]['municipalityCode'] = '999999999';
locationCheck(!sbcis_validate_locations($invalid), 'Reject barangay outside parent directory');
$invalid = $snapshot; $invalid['municipalities'][0]['provinceCode'] = '000000000';
locationCheck(!sbcis_validate_locations($invalid), 'Reject wrong province');
$invalid = $snapshot; $invalid['barangays'][] = $invalid['barangays'][0];
locationCheck(!sbcis_validate_locations($invalid), 'Reject duplicate codes');
locationCheck(!sbcis_validate_locations([]), 'Reject empty API payload');
locationCheck(sbcis_location_key('City of Maasin') === sbcis_location_key('Maasin'), 'City naming alias');
locationCheck(sbcis_location_key('Iniguihan Pob.') === sbcis_location_key('Iniguihan Poblacion'), 'Poblacion abbreviation');
$fixture = tempnam(sys_get_temp_dir(), 'sbcis-boundaries-');
try {
    file_put_contents($fixture, '{"features":');
    locationCheck(sbcis_location_boundary_features($fixture) === [], 'Truncated boundary file must fall back safely');
    $feature = ['type' => 'Feature', 'properties' => ['NAME_2' => 'Bontoc', 'GID_2' => 'test']];
    file_put_contents($fixture, "\xEF\xBB\xBF" . json_encode(['type' => 'FeatureCollection', 'features' => [$feature]]));
    locationCheck(sbcis_location_boundary_features($fixture) === [$feature], 'Decode a UTF-8 boundary file with a BOM');
} finally {
    unlink($fixture);
}
locationCheck(sbcis_location_boundary_features($fixture) === [], 'Missing boundary file must fall back safely');
$fallback = sbcis_build_locations($snapshot, [], []);
locationCheck(count($fallback['municipalities']) === count($snapshot['municipalities']) &&
    count($fallback['barangays']) === count($snapshot['barangays']), 'Boundary errors must preserve the complete location directory');
locationCheck(!array_filter(array_column($fallback['municipalities'], 'boundaryId')) &&
    !array_filter(array_column($fallback['barangays'], 'boundaryId')), 'Unavailable geometry must not produce boundary IDs');
foreach (\App\Services\BoundaryData::NAMES as $name) {
    $fixtureDirectory = sys_get_temp_dir() . '/sbcis-boundary-' . bin2hex(random_bytes(6));
    mkdir($fixtureDirectory);
    $packaged = __DIR__ . '/../src/qgis/fallback/' . $name . '-*.b64';
    mkdir($fixtureDirectory . '/fallback');
    $copies = [];
    $primary = $fixtureDirectory . '/southern_leyte_' . $name . '.geojson';
    try {
        foreach (glob($packaged) as $part) {
            $copies[] = $copy = $fixtureDirectory . '/fallback/' . basename($part);
            copy($part, $copy);
        }
        $original = file_get_contents(__DIR__ . '/../src/qgis/southern_leyte_' . $name . '.geojson');
        file_put_contents($primary, substr($original, 0, 32768));
        locationCheck(\App\Services\BoundaryData::read($name, $fixtureDirectory) === $original,
            "Recover complete $name geometry after the reported 32,768-byte truncation");
        unlink($primary);
        locationCheck(\App\Services\BoundaryData::read($name, $fixtureDirectory) === $original,
            "Recover complete $name geometry when the deployed GeoJSON is missing");
    } finally {
        if (is_file($primary)) unlink($primary);
        foreach ($copies as $copy) unlink($copy);
        rmdir($fixtureDirectory . '/fallback');
        rmdir($fixtureDirectory);
    }
}
$directory = sbcis_locations();
locationCheck(count($directory['municipalities']) === count($snapshot['municipalities']), 'Municipality list complete');
locationCheck(count($directory['barangays']) === count($snapshot['barangays']), 'Barangay list complete');
$features = json_decode(file_get_contents(__DIR__ . '/../src/qgis/southern_leyte_barangays.geojson'), true)['features'];
$byBoundary = []; foreach ($features as $feature) $byBoundary[$feature['properties']['GID_3']] = $feature;
$parents = array_column($directory['municipalities'], null, 'code');
$matched = [];
foreach ($directory['barangays'] as $row) {
    if (!$row['boundaryId']) continue;
    locationCheck(isset($byBoundary[$row['boundaryId']]), 'Mapped geometry exists');
    locationCheck($byBoundary[$row['boundaryId']]['properties']['GID_2'] === $parents[$row['municipalityCode']]['boundaryId'], 'Barangay stays inside the correct municipality');
    locationCheck(!isset($matched[$row['boundaryId']]), 'No two API locations share one boundary');
    $matched[$row['boundaryId']] = true;
}
echo "$checks location checks passed; " . count($matched) . ' barangay boundaries matched; ' . (count($directory['barangays']) - count($matched)) . " explicitly unavailable.\n";
