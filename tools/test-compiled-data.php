<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

use App\Services\CompiledDataImport;
use App\Services\CompiledDataService;
use Config\DatabaseConfig;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

require dirname(__DIR__) . '/config/bootstrap.php';

function compiledCheck(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function compiledSql(PDO $db, string $path): void
{
    foreach (preg_split('/;\h*(?:\R|$)/', file_get_contents($path)) as $statement) {
        if (trim($statement) !== '') $db->exec($statement);
    }
}

function compiledFields(int $number, string $classification = 'Silty Sand'): array
{
    return ['Anahawan', 'Capacuhan', 'BH-' . $number, '10.291173', '125.240614',
        '0–1.5', $classification, '18', '75', 'Recommended'];
}

function compiledCsv(string $path, array $rows): void
{
    $file = fopen($path, 'wb');
    fputcsv($file, CompiledDataImport::COLUMNS, ',', '"', '');
    foreach ($rows as $row) fputcsv($file, $row, ',', '"', '');
    fclose($file);
}

function compiledHttp(string $url, string $cookies, ?array $form = null, array $headers = []): array
{
    $request = curl_init($url);
    curl_setopt_array($request, [
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookies,
        CURLOPT_COOKIEFILE => $cookies,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_NOPROXY => '*',
    ]);
    if ($form !== null) curl_setopt($request, CURLOPT_POSTFIELDS, $form);
    $body = curl_exec($request);
    if ($body === false) throw new RuntimeException(curl_error($request));
    $result = [(int) curl_getinfo($request, CURLINFO_RESPONSE_CODE), $body, curl_getinfo($request, CURLINFO_REDIRECT_URL)];
    unset($request);
    return $result;
}

function compiledToken(string $html, string $field): string
{
    if (!preg_match_all('/name="' . $field . '" value="([a-f0-9]{64})"/', $html, $match)) {
        throw new RuntimeException("Missing $field token in admin response: " . strip_tags(substr($html, 0, 1400)));
    }
    return end($match[1]);
}

$root = dirname(__DIR__);
$seed = $root . '/database/compiled_data_import.sql';
$db = DatabaseConfig::connect();
$source = $db->query('SELECT DATABASE()')->fetchColumn();
$originalCounts = $db->query('SELECT (SELECT COUNT(*) FROM boreholes), (SELECT COUNT(*) FROM soil_layers)')->fetch(PDO::FETCH_NUM);

$legacy = 'sbcis_compiled_legacy_' . bin2hex(random_bytes(6));
$test = 'sbcis_compiled_test_' . bin2hex(random_bytes(6));
$directory = sys_get_temp_dir() . '/sbcis-compiled-test-' . bin2hex(random_bytes(6));
mkdir($directory, 0700);
$server = null;
$created = [];

try {
    foreach ([$legacy, $test] as $name) {
        $db->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $created[] = $name;
    }
    $source = str_replace('`', '``', $source);
    // Build the legacy sample in isolation even when the configured database is empty.
    $db->exec("USE `$test`");
    compiledSql($db, $seed);
    $db->exec("USE `$legacy`");
    $db->exec("CREATE TABLE compiled_data_records LIKE `$test`.compiled_data_records");
    $db->exec("INSERT INTO compiled_data_records SELECT * FROM `$test`.compiled_data_records");
    $db->exec('DELETE FROM compiled_data_records ORDER BY compiled_id LIMIT 1');
    $oldRows = $db->query('SELECT * FROM compiled_data_records ORDER BY compiled_id')->fetchAll();
    compiledSql($db, $seed);
    compiledSql($db, $seed);
    compiledCheck($oldRows === $db->query('SELECT * FROM compiled_data_records ORDER BY compiled_id')->fetchAll(),
        'Legacy migration changed existing data or restored a removed row.');
    compiledCheck(count((new CompiledDataService($db))->sheets()) >= 2, 'Legacy sheets were not registered.');

    $db->exec("USE `$test`");
    $service = new CompiledDataService($db);
    $sheets = $service->sheets();
    compiledCheck(array_column($sheets, 'sheet_label') === ['Sheet3', 'DP1'] &&
        array_map('intval', array_column($sheets, 'record_count')) === [28, 35], 'Fresh seed counts or order changed.');
    $invalid = $db->query("SELECT COUNT(*) FROM compiled_data_records WHERE spt_n_value = 'coring' OR TRIM(foundation_condition) = ''")->fetchColumn();
    compiledCheck((int) $invalid === 0, 'Incomplete records found in the seed.');
    foreach ($sheets as $sheet) {
        $key = $sheet['sheet_key'];
        $page = $service->page(['page_size' => 10], $key);
        $record = $page['rows'][0];
        compiledCheck(count($page['rows']) === 10 &&
            $service->page(['search' => $record['borehole_id'], 'municipality' => $record['municipality']], $key)['total'] > 0 &&
            $service->detail($key, (int) $record['compiled_id']), 'Seed paging, filters, or detail failed.');
        foreach (array_keys(CompiledDataImport::COLUMNS) as $sort) {
            compiledCheck($service->page(['sort' => $sort, 'dir' => 'DESC'], $key)['total'] === $page['total'], "Sort $sort failed.");
        }
    }

    compiledCheck($db->query('SELECT DATABASE()')->fetchColumn() === $test, 'Test connection left the isolated database.');
    $db->exec("CREATE TABLE admins (admin_id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT, email VARCHAR(255) NOT NULL, password VARCHAR(255) NOT NULL, role ENUM('admin','super_admin') NOT NULL)");
    $db->exec("CREATE TABLE login_attempts (attempt_key CHAR(64) PRIMARY KEY, failure_count INT UNSIGNED NOT NULL, first_failed_at DATETIME NOT NULL, last_failed_at DATETIME NOT NULL, blocked_until DATETIME NULL)");
    $db->exec("CREATE TABLE audit_log (admin_id INT, action VARCHAR(50), entity_type VARCHAR(50), entity_id VARCHAR(100), details_json JSON)");
    $password = bin2hex(random_bytes(16));
    $db->prepare("INSERT INTO admins (email, password, role) VALUES (?, ?, 'admin')")
        ->execute(['compiled@example.test', password_hash($password, PASSWORD_DEFAULT)]);
    foreach (['municipalities', 'barangays', 'municipality_dataset_imports', 'municipality_dataset_state',
        'boreholes', 'soil_layers', 'municipality_dataset_rows', 'municipality_dataset_backups',
        'sbc_projects', 'sbc_memberships', 'sbc_reports', 'sbc_conditions', 'sbc_pages', 'sbc_workbook_entries', 'system_revisions'] as $table) {
        $db->exec("CREATE TABLE `$table` LIKE `$source`.`$table`");
        if (in_array($table, ['municipalities', 'barangays', 'system_revisions'], true)) {
            $db->exec("INSERT INTO `$table` SELECT * FROM `$source`.`$table`");
        }
    }
    $db->exec('INSERT INTO municipality_dataset_state (state_id) VALUES (1)');
    putenv('SBCIS_INTERPOLATION_CACHE_DIR=' . $directory . '/cache');
    $address = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
    if (!$address) throw new RuntimeException("Cannot reserve test port: $errorMessage");
    $host = stream_socket_get_name($address, false);
    fclose($address);
    putenv('SBCIS_DB_NAME=' . $test);
    $arguments = [PHP_BINARY, '-d', 'session.save_path="' . str_replace('\\', '/', $directory) . '"'];
    array_push($arguments, '-S', $host, '-t', $root);
    $server = proc_open($arguments, [
        0 => ['pipe', 'r'],
        1 => ['file', $directory . '/server.log', 'a'],
        2 => ['file', $directory . '/server.log', 'a'],
    ], $pipes, $root);
    if (!is_resource($server)) throw new RuntimeException('Could not launch the isolated web server.');
    fclose($pipes[0]);

    $base = 'http://' . $host;
    $page = $base . '/views/admin/compiled_data.php';
    $cookies = $directory . '/cookies.txt';
    $start = microtime(true);
    do {
        try {
            [$status, $loginHtml] = compiledHttp($base . '/index.php', $cookies);
            break;
        } catch (RuntimeException $exception) {
            if (microtime(true) - $start > 4) throw $exception;
            usleep(50000);
        }
    } while (true);
    compiledCheck($status === 200, 'Login page did not load.');
    [$status] = compiledHttp($page, $directory . '/anonymous.txt', ['action' => 'rename', 'label' => 'Unauthorized']);
    compiledCheck($status === 302, 'Anonymous mutation did not require login.');
    [$status, , $location] = compiledHttp($base . '/app/Controllers/login_process.php', $cookies, [
        'email' => 'compiled@example.test', 'password' => $password, 'csrf' => compiledToken($loginHtml, 'csrf'),
    ]);
    compiledCheck($status === 302 && str_contains($location, 'login=success'), 'Admin login failed: ' . $location);
    [$status, $dashboard] = compiledHttp($base . '/views/admin/admin_dashboard.php', $cookies);
    compiledCheck($status === 200 && str_contains($dashboard, 'id="pageFinder"') &&
        str_contains($dashboard, 'Add your first soil records') && !str_contains($dashboard, 'class="ov-grid"') &&
        !str_contains($dashboard, 'settings.php?section=accounts'), 'Empty dashboard or role-specific navigation failed.');
    [$status, $entry] = compiledHttp($base . '/views/admin/soil_records.php?new=1', $cookies);
    compiledCheck($status === 200 && str_contains($entry, 'data-auto-open="true"'), 'Add borehole shortcut failed.');
    [$status, $uploadPage] = compiledHttp($base . '/views/admin/municipality_data.php?upload=1', $cookies);
    compiledCheck($status === 200 && str_contains($uploadPage, 'open data-initial-open'), 'Import shortcut failed.');
    [$status, , $location] = compiledHttp($page . '?sheet=Sheet3&manage=new', $cookies);
    $page = $base . '/views/admin/municipality_data.php';
    compiledCheck($status === 302 && $location === $page, 'Legacy route must redirect to Municipality Data.');
    [$status, $html] = compiledHttp($page, $cookies);
    compiledCheck($status === 200 && str_contains($html, 'Upload Municipality Dataset'), 'Municipality page unavailable.');
    $csrf = compiledToken($html, 'csrf');
    $file = $directory . '/Bontoc.xlsx';
    require_once $root . '/vendor/autoload.php';
    $writer = new Writer();
    $writer->openToFile($file);
    $writer->getCurrentSheet()->setName('Bontoc');
    $writer->addRow(Row::fromValues(['Bontoc', 'Beniton', 'QA only', 'BH-1', '10.3730731', '124.9234203',
        '1.5', 'Sandy SILT', '24', '75', 'Footing']));
    $writer->close();
    $upload = ['action' => 'upload', 'import_mode' => 'merge', 'workbook' => new CURLFile($file)];
    [, $html] = compiledHttp($page, $cookies, $upload + ['csrf' => 'invalid']);
    compiledCheck(str_contains($html, 'form expired'), 'Invalid CSRF accepted.');
    $count = static fn(): int => (int) $db->query('SELECT COUNT(*) FROM soil_layers')->fetchColumn();
    foreach (['cancel', 'confirm'] as $action) {
        [, $html] = compiledHttp($page, $cookies, $upload + ['csrf' => $csrf]);
        $preview = compiledToken($html, 'preview');
        compiledCheck($count() === 0 && str_contains($html, 'Confirm Update'), 'Preview changed active data or cannot apply.');
        [$status, $report] = compiledHttp($page . '?download=validation&token=' . $preview, $cookies);
        compiledCheck($status === 200 && str_contains($report, 'Import action') && str_contains($report, 'Beniton'),
            'Validation report missing.');
        $form = compact('action', 'csrf', 'preview');
        [$status] = compiledHttp($page, $cookies, $form);
        compiledCheck($status === 303 && $count() === (int) ($action === 'confirm'), "Import $action failed.");
    }
    [, $html] = compiledHttp($page, $cookies, $form);
    compiledCheck($count() === 1 && (int) $db->query('SELECT COUNT(*) FROM municipality_dataset_imports')->fetchColumn() === 1,
        'Preview was reused.');
    [, $html] = compiledHttp($page . '?municipality=Bontoc&search=Beniton', $cookies);
    compiledCheck(str_contains($html, 'Sandy SILT'), 'Imported record search failed.');
    compiledCheck(str_contains($html, 'class="municipality-select"') && str_contains($html, 'value="Limasawa"'),
        'Municipality selection is missing.');
    [$status, $dashboard] = compiledHttp($base . '/views/admin/admin_dashboard.php', $cookies);
    compiledCheck($status === 200 && str_contains($dashboard, 'class="ov-grid"') &&
        str_contains($dashboard, 'Recently added boreholes'), 'Imported records did not restore dashboard insights.');

    // Use the same authenticated test server to exercise PHP's real multipart upload and GD decoder.
    [$status, $editor] = compiledHttp($base . '/views/admin/bearing_capacity.php', $cookies);
    compiledCheck($status === 200 && preg_match('/id="sbcEditor" data-token="([a-f0-9]{64})"/', $editor, $token) === 1,
        'SBC editor did not load.');
    $api = $base . '/app/Controllers/sbc.php?action=';
    $headers = ['X-CSRF-Token: ' . $token[1]];
    [$status, $body] = compiledHttp($api . 'project', $cookies, ['data' => '{"name":"QA upload"}'], $headers);
    compiledCheck($status === 200, "Cannot create isolated project: $body");
    $project = json_decode($body, true, 16, JSON_THROW_ON_ERROR)['project'];
    $images = [$root . '/src/images/logo_icon.png', $root . '/src/images/soil_data.jpg'];
    $form = ['data' => json_encode(['scope' => 'project', 'project' => $project,
        'rows' => [['capacity' => '120', 'capacity_type' => 'Allowable']],
        'pages' => [['is_public' => false], ['is_public' => false]]], JSON_THROW_ON_ERROR),
        'page0' => new CURLFile($images[0]), 'page1' => new CURLFile($images[1])];
    foreach ([$images[1], $file] as $invalid) {
        $bad = ['page0' => new CURLFile($invalid, 'image/png', 'wrong.png')] + $form;
        [$status] = compiledHttp($api . 'save', $cookies, $bad, $headers);
        compiledCheck($status === 422 && !$db->query('SELECT COUNT(*) FROM sbc_reports')->fetchColumn(),
            'Mismatched extension or non-image accepted.');
    }
    [$status, $body] = compiledHttp($api . 'save', $cookies, $form, $headers);
    compiledCheck($status === 200, "GD upload failed: $body");
    $pages = $db->query('SELECT page_id FROM sbc_pages ORDER BY position')->fetchAll(PDO::FETCH_COLUMN);
    compiledCheck(count($pages) === 2, 'Expected two pages.');
    foreach ($pages as $index => $id) {
        $url = $api . 'image&page=' . $id;
        [$status, $bytes] = compiledHttp($url, $cookies);
        compiledCheck($status === 200 && $bytes === file_get_contents($images[$index]), 'Original bytes changed.');
        [$status] = compiledHttp($url, $directory . '/anonymous.txt');
        compiledCheck($status === 422, 'Private page was served anonymously.');
    }

    $beforeLegacy = [];
    foreach (['boreholes', 'soil_layers', 'system_revisions'] as $table) {
        $beforeLegacy[$table] = $db->query("SELECT * FROM $table ORDER BY 1")->fetchAll();
    }

    // The compiled-data UI has retired. Keep testing the legacy parser and transactional backend.
    $reader = new CompiledDataImport();
    $controller = new App\Controllers\Admin\CompiledDataController($service);
    $_SESSION = ['admin_id' => 1, 'compiled_csrf' => bin2hex(random_bytes(32))];
    $submit = static fn(array $data, ?array $sheet = null) => $controller->submit(
        $data + ['csrf' => $_SESSION['compiled_csrf']], [], $sheet);
    $reject = static function (callable $operation, string $message): void {
        try {
            $operation();
        } catch (DomainException $e) {
            compiledCheck(str_contains($e->getMessage(), $message), $e->getMessage());
            return;
        }
        throw new RuntimeException("Expected rejection: $message");
    };
    $csv = $directory . '/compiled.csv';
    $stage = static function (?array $sheet = null) use ($reader, $csv): array {
        $parsed = $reader->parse($csv, 'csv');
        compiledCheck(!$parsed['errors'], implode(', ', $parsed['errors']));
        $token = bin2hex(random_bytes(32));
        $_SESSION['compiled_preview'] = [
            'token' => $token, 'stage' => 'confirm', 'admin_id' => 1, 'expires' => time() + 60,
            'sheet_id' => $sheet['sheet_id'] ?? null, 'revision' => $sheet['revision'] ?? null,
            'label' => $sheet['sheet_label'] ?? 'CSV records', 'filename' => basename($csv),
            'rows' => $parsed['rows'], 'worksheet' => null,
        ];
        return ['action' => 'confirm', 'preview' => $token];
    };
    compiledCsv($csv, array_map('compiledFields', range(1, 50)));
    $submit(['action' => 'cancel'] + $stage());
    compiledCheck(count($service->sheets()) === 2, 'Cancel created a sheet.');
    $confirm = $stage();
    $id = $submit($confirm)['redirect'];
    $custom = $service->sheets()[2];
    $key = $custom['sheet_key'];
    compiledCheck((int) $custom['sheet_id'] === $id && (int) $custom['record_count'] === 50, 'CSV import failed.');
    $reject(fn() => $submit($confirm), 'already used');
    $reject(fn() => $service->assertAvailableLabel('CSV records'), 'already uses that name');
    $rename = ['action' => 'rename', 'label' => 'Renamed Soil Records'];
    $reject(fn() => $submit($rename + ['csrf' => 'wrong'], $custom), 'form expired');
    $submit($rename, $custom);
    $custom = $service->sheets()[2];
    compiledCheck($custom['sheet_label'] === $rename['label'] && $custom['sheet_key'] === $key, 'Rename changed identity.');
    $invalidRow = compiledFields(1);
    $invalidRow[4] = 'broken';
    compiledCsv($csv, [$invalidRow, compiledFields(2), compiledFields(2)]);
    $errors = implode(', ', $reader->parse($csv, 'csv')['errors']);
    compiledCheck(str_contains($errors, 'Row 2, Longitude') && str_contains($errors, 'duplicates row 3'), 'Invalid CSV accepted.');
    file_put_contents($csv, "Municipality,Barangay\nAnahawan,Capacuhan\n");
    $reject(fn() => $reader->parse($csv, 'csv'), 'missing columns');
    $replacement = array_map('compiledFields', range(1, 47));
    $replacement[0][6] = "Silty, \"corrected\"\nSand";
    $replacement[] = compiledFields(51);
    compiledCsv($csv, $replacement);
    $submit(['action' => 'cancel'] + $stage($custom));
    compiledCheck($service->page([], $key)['total'] === 50, 'Canceling replacement changed the sheet.');
    $stale = $stage($custom);
    $db->exec("UPDATE compiled_data_sheets SET revision = revision + 1 WHERE sheet_id = $id");
    $reject(fn() => $submit($stale), 'changed after preview');
    $custom = $service->sheets()[2];
    $db->exec("ALTER TABLE compiled_data_records ADD CONSTRAINT simulated_failure CHECK (borehole_id <> 'BH-51')");
    try {
        $submit($stage($custom));
        throw new RuntimeException('Simulated failure was ignored.');
    } catch (PDOException $exception) {
        compiledCheck(str_contains($exception->getMessage(), 'simulated_failure') &&
            $service->page([], $key)['total'] === 50, 'Write failure did not roll back.');
    }
    $db->exec('ALTER TABLE compiled_data_records DROP CONSTRAINT simulated_failure');
    $submit($stage($custom));
    compiledCheck($service->page([], $key)['total'] === 48, 'Replacement did not write exactly 48 rows.');
    $rows = $service->page(['page_size' => 100, 'sort' => 'borehole_id'], $key)['rows'];
    $byBorehole = array_column($rows, 'soil_classification', 'borehole_id');
    compiledCheck($byBorehole['BH-1'] === $replacement[0][6] && isset($byBorehole['BH-51']) &&
        !array_intersect(['BH-48', 'BH-49', 'BH-50'], array_keys($byBorehole)), 'Corrections, additions, or removals did not apply exactly.');
    $firstId = (int) $rows[0]['compiled_id'];
    compiledCheck((bool) $service->detail($key, $firstId), 'Imported detail missing.');
    compiledCheck(array_map('intval', array_column(array_slice($service->sheets(), 0, 2), 'record_count')) === [28, 35], 'Replacement modified another sheet.');

    // Replacing a seeded sheet is the important seed-rerun case.
    compiledCsv($csv, [compiledFields(1)]);
    $submit($stage($service->sheets()[0]));
    compiledSql($db, $seed);
    compiledCheck($service->page(['sheet' => 'Sheet3'])['total'] === 1 &&
        $service->page(['sheet' => 'dp 1'])['total'] === 35 && $service->page([], $key)['total'] === 48,
        'Deployment reinserted old seed rows or changed another sheet.');

    $autoload = $root . '/vendor/autoload.php';
    if (is_file($autoload)) require_once $autoload;
    compiledCheck(class_exists(Writer::class) && class_exists(ZipArchive::class), 'Install the spreadsheet dependency and enable PHP ZIP for XLSX integration checks.');
    $xlsx = $directory . '/compiled.xlsx';
    $writer = new Writer();
    $writer->openToFile($xlsx);
    $writer->getCurrentSheet()->setName('First tab');
    $writer->addRow(Row::fromValues(array_values(CompiledDataImport::COLUMNS)));
    $writer->addRow(Row::fromValues(compiledFields(70)));
    $writer->addNewSheetAndMakeItCurrent()->setName('Selected tab');
    $writer->addRow(Row::fromValues(array_values(CompiledDataImport::COLUMNS)));
    $writer->addRow(Row::fromValues(compiledFields(71)));
    $inherited = compiledFields(71);
    [$inherited[3], $inherited[4], $inherited[5]] = ['', '', '1.5–2'];
    $writer->addRow(Row::fromValues($inherited));
    $writer->close();

    compiledCheck($reader->worksheets($xlsx) === ['First tab', 'Selected tab'], 'XLSX worksheet list changed.');
    $parsed = $reader->parse($xlsx, 'xlsx', 'Selected tab');
    compiledCheck(!$parsed['errors'] && count($parsed['rows']) === 2, 'Selected worksheet validation failed.');
    $service->import(['sheet_id' => null, 'filename' => basename($xlsx), 'label' => 'Workbook import',
        'worksheet' => 'Selected tab', 'rows' => $parsed['rows']], 1);
    $workbook = $service->sheets()[3];
    $selectedRows = $service->page([], $workbook['sheet_key'])['rows'];
    compiledCheck($workbook['source_worksheet'] === 'Selected tab' && count($selectedRows) === 2 &&
        array_unique(array_column($selectedRows, 'borehole_id')) === ['BH-71'] &&
        count(array_unique(array_column($selectedRows, 'latitude'))) === 1, 'XLSX selection or coordinate inheritance failed.');
    foreach ($beforeLegacy as $table => $records) {
        compiledCheck($db->query("SELECT * FROM $table ORDER BY 1")->fetchAll() === $records, "Legacy imports modified $table.");
    }
    $db->exec("USE `$source`");
    compiledCheck($db->query('SELECT (SELECT COUNT(*) FROM boreholes), (SELECT COUNT(*) FROM soil_layers)')->fetch(PDO::FETCH_NUM) === $originalCounts,
        'Original borehole or layer counts changed.');
    echo "Compiled data migration, admin workflow, GD image upload, CSV replacement and rollback, XLSX selection, and isolation passed.\n";
} catch (Throwable $exception) {
    $log = $directory . '/server.log';
    if (is_file($log)) fwrite(STDERR, implode('', array_slice(file($log), -16)));
    throw $exception;
} finally {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    if ($db->inTransaction()) $db->rollBack();
    foreach ($created as $name) $db->exec("DROP DATABASE `$name`");
    if (is_dir($directory . '/cache')) {
        foreach (glob($directory . '/cache/*') ?: [] as $file) unlink($file);
        rmdir($directory . '/cache');
    }
    foreach (glob($directory . '/*') ?: [] as $file) unlink($file);
    rmdir($directory);
}
