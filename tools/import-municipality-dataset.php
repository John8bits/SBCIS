<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/config/bootstrap.php';

use App\Database\Connection;
use App\Services\MunicipalityDatasetService;
use App\Services\MunicipalityImportService;
use App\Services\MunicipalityWorkbook;

$path = $argv[1] ?? '';
if ($path === '' || !is_file($path)) {
    fwrite(STDERR, "Usage: php tools/import-municipality-dataset.php workbook.xlsx [--mode=merge|replace_selected|replace_all] [--municipality=NAME ...] [--finalized] [--allow-empty] [--restore-archived] [--confirm=PREVIEW_HASH]\n");
    exit(2);
}

$sha = hash_file('sha256', $path);
$confirm = null;
$mode = 'merge';
$selected = [];
$options = ['finalized' => false, 'allow_empty' => false];
foreach (array_slice($argv, 2) as $argument) {
    if (str_starts_with($argument, '--confirm=')) $confirm = substr($argument, 10);
    elseif (str_starts_with($argument, '--mode=')) $mode = substr($argument, 7);
    elseif (str_starts_with($argument, '--municipality=')) $selected[] = substr($argument, 15);
    elseif ($argument === '--finalized') $options['finalized'] = true;
    elseif ($argument === '--allow-empty') $options['allow_empty'] = true;
    elseif ($argument === '--restore-archived') $options['restore_archived'] = true;
    else throw new InvalidArgumentException("Unknown option: $argument");
}
$parsed = (new MunicipalityWorkbook())->parseFile($path, true);
$db = Connection::get();
$state = (new MunicipalityDatasetService($db))->state();
$service = new MunicipalityImportService($db);
$plan = $service->preview($parsed, $mode, $selected, $options);
$preview = [
    'workbook' => basename($path), 'sha256' => $sha, 'mode' => $mode,
    'selected_municipalities' => $plan['selected'], 'totals' => $plan['totals'],
    'per_municipality' => $plan['per_sheet'], 'review' => $plan['review'],
    'matched_workbook_pictures' => count(array_filter($parsed['images'] ?? [], static fn(array $image): bool => $image['assigned'])),
    'unassigned_workbook_pictures' => count(array_filter($parsed['images'] ?? [], static fn(array $image): bool => !$image['assigned'])),
    'source_warnings' => $plan['source_warnings'],
    'restorable_boreholes' => array_values($plan['restore']),
    'blockers' => $plan['blockers'], 'can_apply' => $plan['can_apply'],
    'preview_hash' => $plan['fingerprint'],
];
echo json_encode($preview, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
if ($confirm === null) {
    echo "Preview only. Pass --confirm={$plan['fingerprint']} with the same options to apply.\n";
    exit;
}
if (!$plan['can_apply'] || !hash_equals($plan['fingerprint'], $confirm)) {
    fwrite(STDERR, "The preview is blocked or confirmation hash does not match. Active data was not changed.\n");
    exit(2);
}
$result = $service->apply($parsed, basename($path), $sha, null, (int) $state['revision'],
    $plan['fingerprint'], $mode, $selected, $options);
try {
    $publication = (new App\Controllers\InterpolationController())->publication()->regenerate();
    echo "Interpolation refresh: ", json_encode($publication, JSON_THROW_ON_ERROR), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, "Interpolation regeneration needs attention: {$error->getMessage()}\n");
}
echo "Import complete: ", json_encode($result, JSON_THROW_ON_ERROR), PHP_EOL;
