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

function compiledHttp(string $url, string $cookies, ?array $form = null): array
{
    $request = curl_init($url);
    curl_setopt_array($request, [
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
$baseline = $db->query('SELECT sheet_name, COUNT(*) FROM compiled_data_records GROUP BY sheet_name')->fetchAll(PDO::FETCH_KEY_PAIR);
$originalCounts = $db->query('SELECT (SELECT COUNT(*) FROM boreholes), (SELECT COUNT(*) FROM soil_layers)')->fetch(PDO::FETCH_NUM);
echo 'Local baseline ' . json_encode($baseline, JSON_THROW_ON_ERROR) . PHP_EOL;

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
    $db->exec("USE `$legacy`");
    $db->exec("CREATE TABLE compiled_data_records LIKE `$source`.compiled_data_records");
    $db->exec("INSERT INTO compiled_data_records SELECT * FROM `$source`.compiled_data_records");
    $db->exec('DELETE FROM compiled_data_records ORDER BY compiled_id LIMIT 1');
    $oldRows = $db->query('SELECT * FROM compiled_data_records ORDER BY compiled_id')->fetchAll();
    compiledSql($db, $seed);
    compiledSql($db, $seed);
    compiledCheck($oldRows === $db->query('SELECT * FROM compiled_data_records ORDER BY compiled_id')->fetchAll(),
        'Legacy migration changed existing data or restored a removed row.');
    compiledCheck(count((new CompiledDataService($db))->sheets()) >= 2, 'Legacy sheets were not registered.');

    $db->exec("USE `$test`");
    compiledSql($db, $seed);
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
    $db->exec("CREATE TABLE boreholes (id INT PRIMARY KEY)");
    $db->exec("CREATE TABLE soil_layers (id INT PRIMARY KEY)");
    $db->exec("CREATE TABLE system_revisions (id INT PRIMARY KEY)");
    foreach (['boreholes', 'soil_layers', 'system_revisions'] as $table) $db->exec("INSERT INTO $table VALUES (42)");

    $address = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
    if (!$address) throw new RuntimeException("Cannot reserve test port: $errorMessage");
    $host = stream_socket_get_name($address, false);
    fclose($address);
    putenv('SBCIS_DB_NAME=' . $test);
    $arguments = [PHP_BINARY, '-d', 'session.save_path="' . str_replace('\\', '/', $directory) . '"'];
    if (class_exists(ZipArchive::class)) array_push($arguments, '-d', 'extension=zip');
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
    [$status, $html] = compiledHttp($page . '?sheet=Sheet3&manage=new', $cookies);
    foreach (['Sheet3', 'DP1', 'View Details', 'All municipalities', '28 records', '+ New Sheet', 'Replace Data', 'Download CSV template'] as $text) {
        compiledCheck($status === 200 && str_contains($html, $text), "Admin page missing $text.");
    }
    compiledCheck(substr_count($html, '<h1>Compiled Data</h1>') === 1 &&
        str_contains($html, 'class="compiled-menu"') && str_contains($html, 'class="compiled-filters"') &&
        str_contains($html, 'id="compiled-new-dialog"'), 'Compiled Data layout or modal controls are missing.');
    [, $emptySheetHtml] = compiledHttp($page . '?sheet_search=does-not-exist', $cookies);
    compiledCheck(str_contains($emptySheetHtml, 'No sheets match your search.') &&
        !str_contains($emptySheetHtml, 'compiled-table-card'), 'Sheet search should show its empty state.');
    $csrf = compiledToken($html, 'csrf');
    [$status, $template] = compiledHttp($page . '?download=template', $cookies);
    compiledCheck($status === 200 && str_contains($template, 'Municipality') && str_contains($template, 'Foundation Condition'), 'CSV template failed.');

    $csv = $directory . '/compiled.csv';
    $initial = array_map('compiledFields', range(1, 50));
    compiledCsv($csv, $initial);
    $upload = static function (string $url, string $mode, string $file, string $label = '') use ($cookies, $csrf): array {
        return compiledHttp($url, $cookies, [
            'action' => 'upload', 'csrf' => $csrf, 'mode' => $mode, 'label' => $label, 'data_file' => new CURLFile($file),
        ]);
    };
    $confirm = static function (string $url, string $token, string $action = 'confirm') use ($cookies, $csrf): array {
        return compiledHttp($url, $cookies, ['action' => $action, 'csrf' => $csrf, 'preview' => $token]);
    };
    [, $html] = $upload($page . '?manage=new', 'new', $csv, "Shawn’s Records");
    compiledCheck(str_contains($html, '50 valid incoming records') && count($service->sheets()) === 2, 'New CSV preview wrote records or showed bad counts.');
    $token = compiledToken($html, 'preview');
    [$status] = $confirm($page . '?manage=new', $token, 'cancel');
    compiledCheck($status === 303 && count($service->sheets()) === 2, 'Canceling created a sheet.');
    [, $html] = $upload($page . '?manage=new', 'new', $csv, "Shawn’s Records");
    $token = compiledToken($html, 'preview');
    [$status, , $location] = $confirm($page, $token);
    $custom = $service->sheets()[2];
    $key = $custom['sheet_key'];
    $id = (int) $custom['sheet_id'];
    $url = $page . "?sheet_id=$id";
    compiledCheck($status === 303 && str_contains($location, "sheet_id=$id") && (int) $custom['record_count'] === 50, 'New sheet confirmation failed.');
    [, $html] = $confirm($page, $token);
    compiledCheck(str_contains($html, 'already used') && count($service->sheets()) === 3, 'Repeated confirm created a second sheet.');
    [, $html] = $upload($page . '?manage=new', 'new', $csv, "Shawn’s Records");
    compiledCheck(str_contains($html, 'already uses that name'), 'Duplicate sheet name succeeded.');
    [$status] = compiledHttp($url, $cookies, ['action' => 'rename', 'label' => 'Forbidden', 'csrf' => 'wrong']);
    compiledCheck($status === 403 && $service->sheets()[2]['sheet_label'] === "Shawn’s Records", 'Invalid CSRF changed a sheet.');
    [$status] = compiledHttp($url, $cookies, ['action' => 'rename', 'label' => 'Renamed Soil Records', 'csrf' => $csrf]);
    compiledCheck($status === 303 && $service->sheets()[2]['sheet_label'] === 'Renamed Soil Records' &&
        $service->sheets()[2]['sheet_key'] === $key, 'Rename did not preserve identity.');
    [, $html] = compiledHttp($url . '&sheet_search=renamed', $cookies);
    compiledCheck(str_contains($html, 'Renamed Soil Records') && !str_contains($html, '>DP1</a>'), 'Sheet search did not filter navigation.');

    $invalidRow = compiledFields(1);
    $invalidRow[4] = 'broken';
    compiledCsv($csv, [$invalidRow, compiledFields(2), compiledFields(2)]);
    [, $html] = $upload($url . '&manage=replace', 'replace', $csv);
    compiledCheck(str_contains($html, 'Row 2, Longitude') && str_contains($html, 'duplicates row 3') &&
        !str_contains($html, 'Confirm Replacement'), 'Invalid file could be confirmed or lacks actionable errors.');
    file_put_contents($csv, "Municipality,Barangay\nAnahawan,Capacuhan\n");
    [, $html] = $upload($url . '&manage=replace', 'replace', $csv);
    compiledCheck(str_contains($html, 'missing columns') && $service->page([], $key)['total'] === 50,
        'Missing CSV columns were accepted or changed the sheet.');

    $replacement = array_map('compiledFields', range(1, 47));
    $replacement[0][6] = "Silty, \"corrected\"\nSand";
    $replacement[] = compiledFields(51);
    compiledCsv($csv, $replacement);
    [, $html] = $upload($url . '&manage=replace', 'replace', $csv);
    compiledCheck(str_contains($html, '50 current records') && str_contains($html, '48 valid incoming records'), 'Replacement preview counts are wrong.');
    [$status] = $confirm($url, compiledToken($html, 'preview'), 'cancel');
    compiledCheck($status === 303 && $service->page([], $key)['total'] === 50, 'Canceling replacement changed the sheet.');
    [, $html] = $upload($url . '&manage=replace', 'replace', $csv);
    $stale = compiledToken($html, 'preview');
    $db->exec("UPDATE compiled_data_sheets SET revision = revision + 1 WHERE sheet_id = $id");
    [, $html] = $confirm($url, $stale);
    compiledCheck(str_contains($html, 'changed after preview') && $service->page([], $key)['total'] === 50, 'Stale confirmation changed the sheet.');

    [, $html] = $upload($url . '&manage=replace', 'replace', $csv);
    $db->exec("ALTER TABLE compiled_data_records ADD CONSTRAINT simulated_failure CHECK (borehole_id <> 'BH-51')");
    [, $failureHtml] = $confirm($url, compiledToken($html, 'preview'));
    compiledCheck(str_contains($failureHtml, 'could not be saved') && $service->page([], $key)['total'] === 50, 'Write failure did not roll back all changes.');
    $db->exec('ALTER TABLE compiled_data_records DROP CONSTRAINT simulated_failure');

    [, $html] = $upload($url . '&manage=replace', 'replace', $csv);
    [$status] = $confirm($url, compiledToken($html, 'preview'));
    compiledCheck($status === 303 && $service->page([], $key)['total'] === 48, 'Replacement did not write exactly 48 rows.');
    $rows = $service->page(['page_size' => 100, 'sort' => 'borehole_id'], $key)['rows'];
    $byBorehole = array_column($rows, 'soil_classification', 'borehole_id');
    compiledCheck($byBorehole['BH-1'] === $replacement[0][6] && isset($byBorehole['BH-51']) &&
        !array_intersect(['BH-48', 'BH-49', 'BH-50'], array_keys($byBorehole)), 'Corrections, additions, or removals did not apply exactly.');
    $firstId = (int) $rows[0]['compiled_id'];
    [, $html] = compiledHttp($url . "&search=BH-1&municipality=Anahawan&page_size=10&record=$firstId", $cookies);
    compiledCheck(str_contains($html, 'id="compiled-detail-title"') && str_contains($html, 'Close details'), 'Imported record detail/filter failed.');
    compiledCheck(array_map('intval', array_column(array_slice($service->sheets(), 0, 2), 'record_count')) === [28, 35], 'Replacement modified another sheet.');

    // Replacing a seeded sheet is the important seed-rerun case.
    compiledCsv($csv, [compiledFields(1)]);
    $legacyUrl = $page . '?sheet=Sheet3&manage=replace';
    [, $html] = $upload($legacyUrl, 'replace', $csv);
    [$status] = $confirm($legacyUrl, compiledToken($html, 'preview'));
    compiledSql($db, $seed);
    compiledCheck($status === 303 && $service->page(['sheet' => 'Sheet3'])['total'] === 1 &&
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

    [, $html] = $upload($page . '?manage=new', 'new', $xlsx, 'Workbook import');
    compiledCheck(str_contains($html, 'First tab') && str_contains($html, 'Selected tab'), 'XLSX sheet picker did not list both worksheets.');
    [, $html] = compiledHttp($page . '?manage=new', $cookies, [
        'action' => 'worksheet', 'csrf' => $csrf, 'preview' => compiledToken($html, 'preview'), 'worksheet' => 'Selected tab',
    ]);
    compiledCheck(str_contains($html, '2 valid incoming records') && str_contains($html, 'BH-71') &&
        !str_contains($html, 'BH-70'), 'XLSX preview read the wrong sheet or failed coordinate inheritance.');
    [$status] = $confirm($page, compiledToken($html, 'preview'));
    $workbook = $service->sheets()[3];
    compiledCheck($status === 303 && $workbook['source_worksheet'] === 'Selected tab' &&
        (int) $workbook['record_count'] === 2, 'XLSX confirmation did not save selected worksheet metadata.');

    foreach (['boreholes', 'soil_layers', 'system_revisions'] as $table) {
        compiledCheck($db->query("SELECT id FROM $table")->fetchAll(PDO::FETCH_COLUMN) === [42], "Imports modified $table.");
    }
    $db->exec("USE `$source`");
    compiledCheck($db->query('SELECT (SELECT COUNT(*) FROM boreholes), (SELECT COUNT(*) FROM soil_layers)')->fetch(PDO::FETCH_NUM) === $originalCounts,
        'Original borehole or layer counts changed.');
    echo "Compiled data migration, admin workflow, CSV replacement and rollback, XLSX selection, and isolation passed.\n";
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
    foreach (glob($directory . '/*') ?: [] as $file) unlink($file);
    rmdir($directory);
}
