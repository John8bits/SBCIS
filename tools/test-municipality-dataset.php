<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/config/bootstrap.php';

use App\Database\Connection;
use App\Services\MunicipalityDatasetService;
use App\Services\MunicipalityWorkbook;
use App\Services\BoundaryService;
use App\Services\InterpolationDataService;
use App\Models\GeotechnicalRepository;
use App\Models\InterpolationRepository;
use Config\InterpolationConfig;

$database = Connection::get();
$source = (string) $database->query('SELECT DATABASE()')->fetchColumn();
$scratch = 'sbcis_municipality_test_' . bin2hex(random_bytes(5));
$workbook = getenv('SBCIS_MUNICIPALITY_TEST_WORKBOOK') ?: getenv('USERPROFILE') . '/Downloads/COMPILED DATA.xlsx';
$staged = getenv('TEMP') . '/sbcis-municipality-source.json';
$reader = new MunicipalityWorkbook();
if (is_file($workbook)) {
    $parsed = $reader->parseFile($workbook);
} elseif (!getenv('SBCIS_MUNICIPALITY_TEST_WORKBOOK') && is_file($staged)) {
    $parsed = $reader->parseSheets(json_decode((string) file_get_contents($staged), true, 512, JSON_THROW_ON_ERROR));
} else {
    throw new RuntimeException('Set SBCIS_MUNICIPALITY_TEST_WORKBOOK to the official workbook path.');
}
$rawDepths = array_column($parsed['rows'], 'depth_raw');
$rawSpt = array_column($parsed['rows'], 'spt_raw');
if (!in_array('1.05-1.50', $rawDepths, true) || !in_array('50/15', $rawSpt, true) ||
    !in_array('CORING', $rawSpt, true) ||
    !in_array('invalid', array_column($parsed['groups'], 'coordinate_status'), true)) {
    throw new RuntimeException('Workbook text values or coordinate validation were lost.');
}
$oldCounts = $database->query('SELECT (SELECT COUNT(*) FROM boreholes) b,(SELECT COUNT(*) FROM soil_layers) l')
    ->fetch(PDO::FETCH_ASSOC);
$previousCache = getenv('SBCIS_INTERPOLATION_CACHE_DIR');
$cache = sys_get_temp_dir() . '/sbcis-municipality-test-cache-' . bin2hex(random_bytes(5));
putenv('SBCIS_INTERPOLATION_CACHE_DIR=' . $cache);
$created = false;
try {
    $database->exec("CREATE DATABASE `$scratch` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    foreach (['municipalities', 'barangays', 'boreholes', 'soil_layers', 'sbc_projects', 'sbc_memberships', 'sbc_reports', 'system_revisions'] as $table) {
        $database->exec("CREATE TABLE `$scratch`.`$table` LIKE `$source`.`$table`");
        if (str_starts_with($table, 'sbc_')) continue;
        $database->exec("INSERT INTO `$scratch`.`$table` SELECT * FROM `$source`.`$table`");
    }
    $database->exec("USE `$scratch`");
    if ($database->query('SELECT DATABASE()')->fetchColumn() !== $scratch) throw new RuntimeException('Wrong test database.');
    // Exercise replacement of legacy imports even when local records use municipality codes.
    $database->exec("UPDATE boreholes SET borehole_code = CONCAT('DP1-TEST-', borehole_id)");
    foreach (explode(';', (string) file_get_contents(dirname(__DIR__) . '/database/municipality_dataset_migration.sql')) as $sql) {
        $sql = trim(preg_replace('/^--.*$/m', '', $sql));
        if (str_starts_with($sql, 'ALTER TABLE boreholes') && str_contains($sql, 'MODIFY latitude') &&
            $database->query("SHOW COLUMNS FROM boreholes LIKE 'source_dataset_id'")->fetch()) continue;
        if (str_starts_with($sql, 'ALTER TABLE boreholes') && str_contains($sql, 'fk_borehole_source_dataset') &&
            $database->query("SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='boreholes' AND CONSTRAINT_NAME='fk_borehole_source_dataset'")->fetch()) continue;
        if (str_starts_with($sql, 'ALTER TABLE boreholes') && str_contains($sql, 'fk_borehole_source_dataset') &&
            $database->query("SHOW INDEX FROM boreholes WHERE Key_name='idx_borehole_source_dataset'")->fetch()) {
            $sql = preg_replace('/ADD INDEX idx_borehole_source_dataset \(source_dataset_id\),\s*/', '', $sql);
        }
        if (str_starts_with($sql, 'ALTER TABLE soil_layers') &&
            $database->query("SHOW COLUMNS FROM soil_layers LIKE 'source_depth_text'")->fetch()) continue;
        if ($sql !== '') {
            $database->exec($sql);
            if (str_starts_with($sql, 'CREATE TABLE municipality_dataset_imports') &&
                $database->query("SHOW TABLES FROM `$source` LIKE 'municipality_dataset_imports'")->fetch()) {
                $columns = 'import_id,source_file,source_sha256,imported_at,imported_by,source_sheets,' .
                    'source_rows,active_rows,borehole_count,gis_borehole_count,issue_count,status';
                $database->exec("INSERT INTO municipality_dataset_imports ($columns) SELECT $columns FROM `$source`.municipality_dataset_imports");
            }
        }
    }
    foreach (explode(';', (string) file_get_contents(dirname(__DIR__) . '/database/municipality_import_modes_migration.sql')) as $sql) {
        $sql = trim(preg_replace('/^--.*$/m', '', $sql));
        if ($sql !== '') $database->exec($sql);
    }
    $service = new MunicipalityDatasetService($database);
    $before = $service->state();
    $result = $service->replace($parsed, 'COMPILED DATA.xlsx', str_repeat('a', 64), 1, (int) $before['revision']);
    if ($result['previous_boreholes'] !== (int) $oldCounts['b'] || $service->legacyCount() !== $result['boreholes']) {
        throw new RuntimeException('Legacy record selection or new borehole count is wrong.');
    }
    if ((int) $database->query('SELECT COUNT(*) FROM municipality_dataset_rows')->fetchColumn() !== count($parsed['rows'])) {
        throw new RuntimeException('Source rows were lost.');
    }
    $map = (new GeotechnicalRepository($database))->mapBoreholes();
    if (count($map) !== $result['gis_boreholes'] ||
        array_filter($map, static fn(array $row): bool => !str_starts_with($row['borehole_code'], 'BH-'))) {
        throw new RuntimeException('GIS markers did not use verified municipality boreholes and source IDs.');
    }
    $snapshot = (new InterpolationRepository($database))->snapshot();
    if (array_filter($snapshot, static fn(array $row): bool => !str_starts_with($row['borehole_code'], 'MUN-'))) {
        throw new RuntimeException('Interpolation still contains legacy active records.');
    }
    $surfaceInput = (new InterpolationDataService(new BoundaryService(), new InterpolationConfig()))
        ->build($snapshot, ['scope' => 'province', 'variable' => 'bearing_capacity_kpa']);
    if (($surfaceInput['eligible_count'] ?? 0) < 5) {
        throw new RuntimeException('New municipality observations are unavailable to interpolation.');
    }
    $activeLayerCount = (int) $database->query('SELECT COUNT(*) FROM soil_layers')->fetchColumn();
    if ($activeLayerCount !== $result['active_rows']) {
        throw new RuntimeException("Active depth-level record count differs from preview: $activeLayerCount/{$result['active_rows']}.");
    }
    if ($service->counts()['Limasawa']['records'] !== 0 ||
        (int) $database->query("SELECT COUNT(*) FROM municipality_dataset_rows WHERE source_sheet IN ('Sheet3','dp 1','dp2','Sheet28','DATA CONSOLIDATION','SUMMARY OF BOREHOLE RECORDS')")->fetchColumn() !== 0) {
        throw new RuntimeException('Excluded or empty sheets were handled incorrectly.');
    }
    foreach (['boreholes' => (int) $oldCounts['b'], 'soil_layers' => (int) $oldCounts['l']] as $table => $expected) {
        $count = (int) $database->query("SELECT COUNT(*) FROM municipality_dataset_backups WHERE source_table='$table'")->fetchColumn();
        if ($count !== $expected) throw new RuntimeException("Backup count mismatch for $table: $count/$expected.");
    }
    $current = $service->state();
    try {
        $service->replace($parsed, 'stale.xlsx', str_repeat('b', 64), 1, (int) $before['revision']);
        throw new RuntimeException('Stale preview was accepted.');
    } catch (DomainException $expected) {
        if (!str_contains($expected->getMessage(), 'changed after preview')) throw $expected;
    }
    if ($service->state()['active_import_id'] !== $current['active_import_id']) {
        throw new RuntimeException('Failed replacement changed active dataset.');
    }
    $broken = $parsed;
    $broken['rows'][] = $broken['rows'][0];
    try {
        $service->replace($broken, 'broken.xlsx', str_repeat('c', 64), 1, (int) $current['revision']);
        throw new RuntimeException('Duplicate source row was accepted.');
    } catch (PDOException $expected) {
        // The unique source-row constraint must roll back the prior delete and insert work.
    }
    if ($service->state()['active_import_id'] !== $current['active_import_id'] ||
        (int) $database->query('SELECT COUNT(*) FROM soil_layers')->fetchColumn() !== $result['active_rows']) {
        throw new RuntimeException('A failed replacement did not restore the active dataset.');
    }
    echo json_encode(['source_rows' => count($parsed['rows']), 'active_rows' => $result['active_rows'],
        'boreholes' => $result['boreholes'], 'gis_boreholes' => $result['gis_boreholes'],
        'issues' => array_sum(array_column($parsed['sheets'], 'issues')), 'backed_up_boreholes' => $oldCounts['b'],
        'backed_up_layers' => $oldCounts['l']], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
} finally {
    $database->exec("USE `$source`");
    if ($created) $database->exec("DROP DATABASE `$scratch`");
    if ($previousCache === false) putenv('SBCIS_INTERPOLATION_CACHE_DIR');
    else putenv('SBCIS_INTERPOLATION_CACHE_DIR=' . $previousCache);
    if (is_dir($cache)) {
        foreach (glob($cache . '/*') ?: [] as $file) unlink($file);
        rmdir($cache);
    }
    $currentCounts = $database->query('SELECT (SELECT COUNT(*) FROM boreholes) b,(SELECT COUNT(*) FROM soil_layers) l')
        ->fetch(PDO::FETCH_ASSOC);
    if ($currentCounts !== $oldCounts) throw new RuntimeException('Live borehole or layer counts changed.');
}
