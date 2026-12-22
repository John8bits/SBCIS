<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/config/bootstrap.php';

use App\Database\Connection;
use App\Services\MunicipalityDatasetService;
use App\Services\MunicipalityWorkbook;

$path = $argv[1] ?? '';
if ($path === '' || !is_file($path)) {
    fwrite(STDERR, "Usage: php -d extension=zip tools/import-municipality-dataset.php workbook.xlsx [--confirm=SHA256]\n");
    exit(2);
}

$sha = hash_file('sha256', $path);
$confirm = null;
foreach (array_slice($argv, 2) as $argument) {
    if (str_starts_with($argument, '--confirm=')) $confirm = substr($argument, 10);
}
$parsed = (new MunicipalityWorkbook())->parseFile($path);
$service = new MunicipalityDatasetService(Connection::get());
$state = $service->state();
$eligible = array_filter($parsed['rows'], static fn(array $row): bool => $row['eligible']);
$groups = [];
foreach ($eligible as $row) $groups[$row['group_key']] = true;
$gis = array_filter($parsed['groups'], static fn(array $group, string $key): bool =>
    isset($groups[$key]) && $group['coordinate_status'] === 'verified', ARRAY_FILTER_USE_BOTH);
$preview = [
    'workbook' => basename($path), 'sha256' => $sha,
    'source_rows' => count($parsed['rows']), 'active_depth_rows' => count($eligible),
    'boreholes' => count($groups), 'gis_boreholes' => count($gis),
    'validation_issues' => array_sum(array_column($parsed['sheets'], 'issues')),
    'previous_imported_boreholes' => $service->legacyCount(),
    'municipalities' => $parsed['sheets'],
];
echo json_encode($preview, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
if ($confirm === null) {
    echo "Preview only. Pass --confirm=$sha to replace the active imported dataset.\n";
    exit;
}
if (!hash_equals($sha, $confirm)) {
    fwrite(STDERR, "Confirmation hash does not match the workbook. Active data was not changed.\n");
    exit(2);
}
$result = $service->replace($parsed, basename($path), $sha, null, (int) $state['revision']);
try {
    $publication = (new App\Controllers\InterpolationController())->publication()->regenerate();
    echo "Interpolation refresh: ", json_encode($publication, JSON_THROW_ON_ERROR), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, "Interpolation regeneration needs attention: {$error->getMessage()}\n");
}
echo "Replacement complete: ", json_encode($result, JSON_THROW_ON_ERROR), PHP_EOL;
