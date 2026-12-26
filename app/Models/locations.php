<?php

// Public PSGC reference data; application records remain in the existing database.
function sbcis_location_key(string $name): string
{
    $name = preg_replace('/\([^)]*\)/u', '', $name);
    $name = preg_replace('/\bcity of\b|\bcity\b/iu', '', $name);
    $name = preg_replace('/\bpob\.?\b/iu', 'poblacion', $name);
    $ascii = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) : false;
    return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $ascii === false ? $name : $ascii));
}

function sbcis_validate_locations(array $data): bool
{
    if (empty($data['municipalities']) || empty($data['barangays'])) return false;
    $parents = []; $codes = [];
    foreach ($data['municipalities'] as $row) {
        if (!is_array($row) || !preg_match('/^0864\d{5}$/D', $row['code'] ?? '') || !is_string($row['name'] ?? null) || trim($row['name']) === '' || ($row['provinceCode'] ?? '') !== '086400000' || isset($parents[$row['code']])) return false;
        $parents[$row['code']] = true;
    }
    foreach ($data['barangays'] as $row) {
        $parent = ($row['cityCode'] ?? false) ?: ($row['municipalityCode'] ?? '');
        if (!is_array($row) || !preg_match('/^0864\d{5}$/D', $row['code'] ?? '') || !is_string($row['name'] ?? null) || trim($row['name']) === '' || !isset($parents[$parent]) || ($row['provinceCode'] ?? '') !== '086400000' || isset($codes[$row['code']])) return false;
        $codes[$row['code']] = true;
    }
    return true;
}

function sbcis_location_source(): array
{
    // Some shared hosts report a temporary directory outside their open_basedir.
    // Keep location cache files under the application instead.
    $cacheDirectory = dirname(__DIR__, 2) . '/storage/location-directory';
    if (!is_dir($cacheDirectory)) @mkdir($cacheDirectory, 0755, true);
    $cache = $cacheDirectory . '/psgc.json';
    $cached = json_decode((string)@file_get_contents($cache), true);
    if (is_array($cached) && sbcis_validate_locations($cached) && time() - (int)@filemtime($cache) < 86400) return $cached;
    // Brief backoff prevents a provider outage from slowing down every page request.
    $retry = $cache . '.retry';
    if (!file_exists($retry) || time() - (int)@filemtime($retry) > 300) {
        @touch($retry);
        try {
            $data = ['source' => 'https://psgc.gitlab.io/api/', 'fetchedAt' => gmdate('c'), 'status' => 'live'];
            foreach (['municipalities' => 'cities-municipalities', 'barangays' => 'barangays'] as $key => $path) {
                $context = stream_context_create(['http' => ['timeout' => 4, 'header' => "Accept: application/json\r\nUser-Agent: SBCIS/1.0\r\n", 'follow_location' => 0]]);
                $json = @file_get_contents('https://psgc.gitlab.io/api/provinces/086400000/' . $path . '/', false, $context, 0, 2000000);
                if ($json === false) throw new RuntimeException('PSGC API unavailable.');
                $data[$key] = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            }
            if (!sbcis_validate_locations($data)) throw new RuntimeException('Invalid PSGC response.');
            @file_put_contents($cache, json_encode($data, JSON_THROW_ON_ERROR), LOCK_EX);
            return $data;
        } catch (Throwable $error) { error_log('Location directory: ' . $error->getMessage()); }
    }
    if (is_array($cached) && sbcis_validate_locations($cached)) { $cached['status'] = 'cached'; return $cached; }
    $snapshot = json_decode(file_get_contents(__DIR__ . '/../../database/locations_snapshot.json'), true, 512, JSON_THROW_ON_ERROR);
    if (!sbcis_validate_locations($snapshot)) throw new RuntimeException('Location directory unavailable.');
    $snapshot['status'] = 'snapshot'; return $snapshot;
}

function sbcis_locations(): array
{
    static $catalogue;
    if ($catalogue !== null) return $catalogue;
    $boundaryDirectory = dirname(__DIR__, 2) . '/src/qgis/';
    return $catalogue = sbcis_build_locations(sbcis_location_source(),
        sbcis_location_boundary_features($boundaryDirectory . 'southern_leyte_municipalities.geojson', 'municipalities'),
        sbcis_location_boundary_features($boundaryDirectory . 'southern_leyte_barangays.geojson', 'barangays'));
}

function sbcis_location_boundary_features(string $path, ?string $dataset = null): array
{
    if ($dataset !== null) {
        require_once __DIR__ . '/../Services/BoundaryData.php';
        try {
            $json = \App\Services\BoundaryData::read($dataset, dirname($path));
        } catch (RuntimeException) {
            $json = false;
        }
    } else {
        $json = @file_get_contents($path);
    }
    if ($json !== false && str_starts_with($json, "\xEF\xBB\xBF")) $json = substr($json, 3);
    $collection = $json === false ? null : json_decode($json, true);
    if (!is_array($collection) || ($collection['type'] ?? null) !== 'FeatureCollection' ||
        !is_array($collection['features'] ?? null)) {
        error_log('Location directory: unavailable or invalid boundary file ' . basename($path));
        return [];
    }
    return $collection['features'];
}

function sbcis_build_locations(array $source, array $municipalFeatures, array $barangayFeatures): array
{
    $municipalIndex = []; $barangayIndex = [];
    foreach ($municipalFeatures as $feature) {
        $properties = $feature['properties'] ?? [];
        if (!is_string($properties['NAME_2'] ?? null) || !is_string($properties['GID_2'] ?? null)) continue;
        $municipalIndex[sbcis_location_key($properties['NAME_2'])][] = $properties['GID_2'];
    }
    foreach ($barangayFeatures as $feature) {
        $properties = $feature['properties'] ?? [];
        if (!is_string($properties['NAME_3'] ?? null) || !is_string($properties['GID_2'] ?? null) ||
            !is_string($properties['GID_3'] ?? null)) continue;
        $key = $properties['GID_2'] . ':' . sbcis_location_key($properties['NAME_3']);
        $barangayIndex[$key][] = $properties['GID_3'];
    }
    $municipalities = []; $parents = []; $barangays = [];
    foreach ($source['municipalities'] as $row) {
        $matches = $municipalIndex[sbcis_location_key($row['name'])] ?? [];
        $record = ['code' => $row['code'], 'name' => $row['name'], 'boundaryId' => count($matches) === 1 ? $matches[0] : null];
        $municipalities[] = $record; $parents[$row['code']] = $record;
    }
    foreach ($source['barangays'] as $row) {
        $parent = $parents[($row['cityCode'] ?? false) ?: $row['municipalityCode']];
        $matches = $barangayIndex[$parent['boundaryId'] . ':' . sbcis_location_key($row['name'])] ?? [];
        $barangays[] = ['code' => $row['code'], 'name' => $row['name'], 'municipalityCode' => $parent['code'], 'municipalityName' => $parent['name'], 'boundaryId' => count($matches) === 1 ? $matches[0] : null];
    }
    usort($municipalities, static fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
    usort($barangays, static fn($a, $b) => strnatcasecmp($a['municipalityName'] . ' ' . $a['name'], $b['municipalityName'] . ' ' . $b['name']));
    return ['source' => $source['source'], 'fetchedAt' => $source['fetchedAt'], 'status' => $source['status'] ?? 'cached', 'municipalities' => $municipalities, 'barangays' => $barangays];
}
