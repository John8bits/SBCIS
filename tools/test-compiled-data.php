<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/config/bootstrap.php';
$db = App\Database\Connection::get();
$service = new App\Services\CompiledDataService($db);
$counts = ['Sheet3' => 28, 'dp 1' => 35];
foreach ($counts as $sheet => $total) {
    $page = $service->page(['sheet' => $sheet, 'page_size' => 10]);
    if ($page['total'] !== $total || count($page['rows']) !== 10) throw new RuntimeException('Imported row count or paging failed: ' . $sheet);
    $first = $page['rows'][0];
    $filtered = $service->page(['sheet' => $sheet, 'search' => $first['borehole_id'], 'municipality' => $first['municipality']]);
    if ($filtered['total'] < 1 || !$service->detail($sheet, (int) $first['compiled_id'])) throw new RuntimeException('Search or detail failed: ' . $sheet);
    foreach (['municipality', 'barangay', 'borehole_id', 'latitude', 'depth_m', 'soil_classification', 'spt_n_value', 'bearing_capacity_kpa', 'foundation_condition'] as $sort) {
        if ($service->page(['sheet' => $sheet, 'sort' => $sort, 'dir' => 'DESC'])['total'] !== $total) throw new RuntimeException('Sort failed: ' . $sort);
    }
}
$invalid = $db->query("SELECT COUNT(*) FROM compiled_data_records WHERE spt_n_value = 'coring' OR TRIM(foundation_condition) = ''")->fetchColumn();
if ((int) $invalid !== 0) throw new RuntimeException('Incomplete imported records found.');

// Use a temporary admins table: the real account table and GIS data remain untouched.
$db->exec("CREATE TEMPORARY TABLE admins (admin_id INT UNSIGNED PRIMARY KEY, email VARCHAR(255) NOT NULL, password VARCHAR(255) NOT NULL, role ENUM('admin','super_admin') NOT NULL) ENGINE=InnoDB");
$hash = password_hash('compiled-data-test', PASSWORD_DEFAULT);
$db->prepare('INSERT INTO admins (admin_id,email,password,role) VALUES (1,?,?,?)')->execute(['compiled@example.test', $hash, 'admin']);
$directory = sys_get_temp_dir() . '/sbcis-compiled-' . bin2hex(random_bytes(6));
mkdir($directory, 0700);
session_save_path($directory);
App\Support\AdminSession::establish(['admin_id' => 1, 'email' => 'compiled@example.test', 'password' => $hash, 'role' => 'admin']);
$_GET = ['sheet' => 'Sheet3'];
ob_start();
require dirname(__DIR__) . '/views/admin/compiled_data.php';
$html = (string) ob_get_clean();
foreach (['Compiled Data', 'Sheet 3', 'DP1', 'View Details', 'Search municipality', 'All municipalities', '28 records'] as $needle) {
    if (!str_contains($html, $needle)) throw new RuntimeException('Admin page missing: ' . $needle);
}
if (str_contains($html, 'compiled-data-import-form')) throw new RuntimeException('Admin page must be read-only.');
$_GET = ['sheet' => 'Sheet3', 'record' => $service->page(['sheet' => 'Sheet3'])['rows'][0]['compiled_id']];
ob_start();
require dirname(__DIR__) . '/views/admin/compiled_data.php';
$detailHtml = (string) ob_get_clean();
if (!str_contains($detailHtml, 'id="compiled-detail-title"') || !str_contains($detailHtml, 'Close details')) {
    throw new RuntimeException('Admin detail view failed.');
}
session_write_close();
foreach (glob($directory . '/sess_*') ?: [] as $file) unlink($file);
rmdir($directory);
echo "Compiled data: import validation, two-sheet queries, filters, sorts, details, and admin render passed.\n";
