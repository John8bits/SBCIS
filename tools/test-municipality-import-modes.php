<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/config/bootstrap.php';

use App\Database\Connection;
use App\Services\MunicipalityDatasetService;
use App\Services\MunicipalityImportService;
use App\Services\MunicipalityWorkbook;

function assertImport(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$db = Connection::get();
$source = (string) $db->query('SELECT DATABASE()')->fetchColumn();
$scratch = 'sbcis_modes_test_' . bin2hex(random_bytes(5));
$workbook = getenv('SBCIS_MUNICIPALITY_TEST_WORKBOOK') ?: rtrim((string) getenv('USERPROFILE'), '/\\') . '/Downloads/COMPILED DATA.xlsx';
if (!is_file($workbook)) throw new RuntimeException('Set SBCIS_MUNICIPALITY_TEST_WORKBOOK to the official workbook path.');
$parsed = (new MunicipalityWorkbook())->parseFile($workbook);
$partial = (new MunicipalityWorkbook())->parseSheets(['Bontoc' => [[
    'Bontoc', 'Barangay', 'Project', 'BH-TEST', '10.37', '124.92', '1.5', 'Clay',
    '50/15', '120', 'Foundation',
]], 'dp 1' => [['excluded']]]);
assertImport(array_keys($partial['sheets']) === ['Bontoc'] && count($partial['rows']) === 1,
    'A partial municipality upload or excluded worksheet was parsed incorrectly.');
$oldCache = getenv('SBCIS_INTERPOLATION_CACHE_DIR');
$cache = sys_get_temp_dir() . '/sbcis-modes-cache-' . bin2hex(random_bytes(5));
putenv('SBCIS_INTERPOLATION_CACHE_DIR=' . $cache);
$created = false;
try {
    $db->exec("CREATE DATABASE `$scratch` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    foreach (['municipalities', 'barangays', 'municipality_dataset_imports', 'municipality_dataset_state',
        'boreholes', 'soil_layers', 'municipality_dataset_rows', 'municipality_dataset_backups',
        'sbc_projects', 'sbc_memberships', 'sbc_reports', 'system_revisions'] as $table) {
        $db->exec("CREATE TABLE `$scratch`.`$table` LIKE `$source`.`$table`");
        if (!in_array($table, ['municipalities', 'barangays', 'system_revisions'], true)) continue;
        $db->exec("INSERT INTO `$scratch`.`$table` SELECT * FROM `$source`.`$table`");
    }
    $db->exec("USE `$scratch`");
    $service = new MunicipalityImportService($db);
    $dataset = new MunicipalityDatasetService($db);
    assertImport($db->query('SELECT DATABASE()')->fetchColumn() === $scratch, 'Wrong test database.');
    $db->exec('INSERT INTO municipality_dataset_state (state_id) VALUES (1)');
    $dataset->replace($parsed, basename($workbook), hash_file('sha256', $workbook), null, 0);
    $initial = $dataset->state();
    $initialOther = $dataset->counts()['Macrohon'];
    $same = $service->preview($parsed);
    assertImport($same['totals']['new'] === 0 && $same['totals']['updated'] === 0 &&
        $same['totals']['removed'] === 0, 'A repeat upload changed the active dataset.');
    $all = $service->preview($parsed, 'replace_all', [], ['finalized' => true]);
    assertImport($all['can_apply'] && $all['totals']['invalid'] > 0,
        'Invalid rows should be review warnings in a finalized replacement.');
    assertImport(!$service->preview($parsed, 'replace_all')['can_apply'],
        'Full replacement still requires confirmation that the workbook covers the province.');

    $bontoc = $parsed;
    $bontoc['sheets'] = ['Bontoc' => $parsed['sheets']['Bontoc']];
    $bontoc['groups'] = array_filter($parsed['groups'], static fn(array $g): bool => $g['sheet'] === 'Bontoc');
    $bontoc['rows'] = array_values(array_filter($parsed['rows'], static fn(array $r): bool => $r['sheet'] === 'Bontoc'));
    $projectOnly = $bontoc;
    $projectOnly['rows'] = [$bontoc['rows'][0]];
    $projectKey = $projectOnly['rows'][0]['group_key'];
    $projectOnly['groups'] = [$projectKey => $projectOnly['groups'][$projectKey]];
    $projectOnly['rows'][0]['project'] .= ' corrected';
    $projectOnly['groups'][$projectKey]['project'] .= ' corrected';
    $projectPlan = $service->preview($projectOnly);
    assertImport($projectPlan['totals']['updated'] === 1 && $projectPlan['totals']['new'] === 0,
        'A uniquely located project-name correction was treated as a new borehole.');
    $missing = array_shift($bontoc['rows']);
    $bontoc['rows'][0]['foundation'] .= ' (revised test value)';
    $new = $bontoc['rows'][0];
    $newKey = hash('sha256', 'unique-mode-test-borehole');
    $template = $bontoc['groups'][$new['group_key']];
    $bontoc['groups'][$newKey] = [...$template, 'borehole' => 'BH-NEW-TEST', 'start_row' => 9999];
    $new['group_key'] = $newKey;
    $new['borehole'] = 'BH-NEW-TEST';
    $new['source_row'] = 9999;
    $bontoc['rows'][] = $new;
    $merge = $service->preview($bontoc);
    assertImport($merge['can_apply'] && $merge['totals']['new'] === 1 &&
        $merge['totals']['updated'] === 1 && $merge['totals']['removed'] === 0,
        'Merge preview did not identify new, changed, and preserved rows.');
    $result = $service->apply($bontoc, 'test-merge.xlsx', str_repeat('a', 64), null,
        (int) $initial['revision'], $merge['fingerprint']);
    assertImport($result['totals']['removed'] === 0 && $dataset->counts()['Bontoc']['records'] === 112,
        'Merge removed a row missing from the upload.');
    assertImport($dataset->counts()['Macrohon'] === $initialOther, 'Merge changed another municipality.');
    assertImport((int) $db->query("SELECT COUNT(*) FROM municipality_dataset_rows WHERE is_current=1 AND source_sheet='Bontoc' AND source_row=" . (int) $missing['source_row'])->fetchColumn() === 1,
        'A missing source row was not preserved by merge.');
    assertImport((int) $db->query("SELECT COUNT(*) FROM soil_layers WHERE source_foundation LIKE '%revised test value%'")->fetchColumn() === 2,
        'An existing depth record was not updated or a new record was not inserted.');
    $repeat = $service->preview($bontoc);
    assertImport($repeat['totals']['new'] === 0 && $repeat['totals']['updated'] === 0,
        'Stable matching failed after an initial merge.');

    $replacement = $bontoc;
    array_pop($replacement['rows']); // The new test borehole is intentionally absent.
    $selected = $service->preview($replacement, 'replace_selected', ['Bontoc']);
    assertImport($selected['can_apply'] && $selected['totals']['removed'] === 2,
        'Selected replacement did not preview both missing records.');
    $service->apply($replacement, 'test-selected.xlsx', str_repeat('b', 64), null,
        (int) $dataset->state()['revision'], $selected['fingerprint'], 'replace_selected', ['Bontoc']);
    assertImport($dataset->counts()['Bontoc']['records'] === 110 &&
        $dataset->counts()['Macrohon'] === $initialOther,
        'Selected replacement did not stay inside Bontoc.');
    try {
        $service->apply($replacement, 'stale.xlsx', str_repeat('c', 64), null,
            (int) $initial['revision'], $selected['fingerprint'], 'replace_selected', ['Bontoc']);
        throw new RuntimeException('A stale preview was accepted.');
    } catch (DomainException $expected) {
        assertImport(str_contains($expected->getMessage(), 'changed after preview'), 'Wrong stale-preview error.');
    }

    $failed = $replacement;
    $new['source_row'] = 9999;
    $failed['rows'][] = $new;
    $failed['groups'][$newKey] = $bontoc['groups'][$newKey];
    $failurePlan = $service->preview($failed);
    $beforeFailure = $dataset->state();
    $db->exec('ALTER TABLE soil_layers ADD CONSTRAINT test_mode_failure CHECK (source_row <> 9999)');
    try {
        $service->apply($failed, 'test-failure.xlsx', str_repeat('d', 64), null,
            (int) $beforeFailure['revision'], $failurePlan['fingerprint']);
        throw new RuntimeException('A simulated database failure was accepted.');
    } catch (PDOException $expected) {
        assertImport($dataset->state()['active_import_id'] === $beforeFailure['active_import_id'] &&
            $dataset->counts()['Bontoc']['records'] === 110,
            'The transaction failed to restore the active dataset.');
    }
    $db->exec('ALTER TABLE soil_layers DROP CONSTRAINT test_mode_failure');
    $municipalityId = (int) $db->query("SELECT municipality_id FROM municipalities WHERE municipality_name LIKE 'Bontoc%' LIMIT 1")
        ->fetchColumn();
    $db->prepare('INSERT INTO boreholes (borehole_code,municipality_id,borehole_depth_m) VALUES (?,?,?)')
        ->execute(['MANUAL-KEEP-TEST', $municipalityId, 1]);
    $manualParentId = (int) $db->query("SELECT borehole_id FROM municipality_dataset_rows WHERE is_current=1 AND source_sheet='Bontoc' AND borehole_id IS NOT NULL LIMIT 1")
        ->fetchColumn();
    $nextNumber = (int) $db->query("SELECT COALESCE(MAX(layer_number),0)+1 FROM soil_layers WHERE borehole_id=$manualParentId")
        ->fetchColumn();
    $db->prepare('INSERT INTO soil_layers (borehole_id,layer_number,soil_type,soil_classification,depth_from_m,depth_to_m)
        VALUES (?,?,?,?,?,?)')->execute([$manualParentId, $nextNumber, 'Manual review layer', 'Manual review layer', 50, 51]);
    $complete = ['sheets' => [], 'groups' => [], 'rows' => [], 'issues' => []];
    foreach (MunicipalityWorkbook::SHEETS as $index => $sheet) {
        $complete['sheets'][$sheet] = ['source_rows' => 0, 'valid_rows' => 0, 'mapped_boreholes' => 0, 'issues' => 0];
        if ($sheet === 'Limasawa') continue;
        $templateRow = null;
        foreach ($parsed['rows'] as $candidate) {
            if ($candidate['sheet'] === $sheet && $candidate['eligible']) {
                $templateRow = $candidate;
                break;
            }
        }
        assertImport($templateRow !== null, "No valid test row in $sheet.");
        $group = $parsed['groups'][$templateRow['group_key']];
        $key = hash('sha256', "finalized-$sheet");
        $label = 'BH-FINAL-' . $index;
        $complete['groups'][$key] = [...$group, 'borehole' => $label, 'start_row' => 9000 + $index];
        $complete['rows'][] = [...$templateRow, 'group_key' => $key, 'borehole' => $label,
            'source_row' => 9000 + $index];
        $complete['sheets'][$sheet] = ['source_rows' => 1, 'valid_rows' => 1,
            'mapped_boreholes' => 1, 'issues' => 0];
    }
    $finalized = $service->preview($complete, 'replace_all', [], ['finalized' => true]);
    assertImport($finalized['can_apply'] && $finalized['totals']['removed'] > 1000,
        'A finalized full replacement did not identify old active rows.');
    $invalid = $complete['rows'][0];
    $invalid['source_row'] = 9998;
    $invalid['eligible'] = false;
    $invalid['issues'] = ['Invalid or missing depth.'];
    $complete['rows'][] = $invalid;
    $complete['source_issues'] = ['Workbook picture has no eligible borehole at its anchor.'];
    $finalized = $service->preview($complete, 'replace_all', [], ['finalized' => true]);
    assertImport($finalized['can_apply'] && $finalized['totals']['invalid'] === 1 &&
        $finalized['source_warnings'] === $complete['source_issues'],
        'Row and picture warnings blocked a valid replacement.');
    $service->apply($complete, 'test-finalized.xlsx', str_repeat('e', 64), null,
        (int) $dataset->state()['revision'], $finalized['fingerprint'], 'replace_all', [], ['finalized' => true]);
    assertImport((int) $db->query("SELECT COUNT(*) FROM boreholes WHERE borehole_code='MANUAL-KEEP-TEST'")->fetchColumn() === 1 &&
        (int) $db->query('SELECT COUNT(*) FROM municipality_dataset_rows WHERE is_current=1')->fetchColumn() === 18 &&
        (int) $db->query("SELECT COUNT(*) FROM municipality_dataset_backups WHERE replacement_import_id=(SELECT active_import_id FROM municipality_dataset_state WHERE state_id=1) AND source_table='boreholes'")->fetchColumn() > 200,
        'Full replacement lost manual data, failed to replace imported rows, or missed its backup.');
    assertImport((int) $db->query('SELECT COUNT(*) FROM municipality_dataset_rows WHERE source_row=9998 AND is_current=0
        AND soil_layer_id IS NULL')->fetchColumn() === 1, 'Flagged row entered the active dataset or was lost from its audit history.');
    assertImport((int) $db->query("SELECT COUNT(*) FROM soil_layers WHERE borehole_id=$manualParentId AND soil_type='Manual review layer'")->fetchColumn() === 1 &&
        $db->query("SELECT archived_at FROM boreholes WHERE borehole_id=$manualParentId")->fetchColumn() !== null,
        'A manually added layer under a replaced borehole was deleted.');
    echo "Merge, selected and full replacement, matching, scope, stale preview, backup, and rollback passed.\n";
} finally {
    $db->exec("USE `$source`");
    if ($created) $db->exec("DROP DATABASE `$scratch`");
    if ($oldCache === false) putenv('SBCIS_INTERPOLATION_CACHE_DIR');
    else putenv('SBCIS_INTERPOLATION_CACHE_DIR=' . $oldCache);
    if (is_dir($cache)) {
        foreach (glob($cache . '/*') ?: [] as $file) unlink($file);
        rmdir($cache);
    }
}
