<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require dirname(__DIR__) . '/config/bootstrap.php';

$database = App\Database\Connection::get();
$schema = (string)$database->query('SELECT DATABASE()')->fetchColumn();
$checks = 0;
$expect = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) throw new RuntimeException($message);
    $checks++;
};
$column = $database->prepare('SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema=? AND table_name=? AND column_name=?');
foreach ([['boreholes','archived_at'], ['boreholes','archived_by'], ['boreholes','lock_version']] as [$table,$name]) {
    $column->execute([$schema,$table,$name]);
    $expect((int)$column->fetchColumn() === 1, "Missing {$table}.{$name} migration.");
}
foreach ([
    ['municipality_dataset_rows', 'is_current'],
    ['municipality_dataset_rows', 'source_no'],
    ['municipality_workbook_images', 'image_bytes'],
    ['municipality_workbook_images', 'related_groups'],
] as [$table, $name]) {
    $column->execute([$schema, $table, $name]);
    $expect((int)$column->fetchColumn() === 1, "Missing {$table}.{$name} migration. See the Municipality Data deployment instructions.");
}
$expect(class_exists(ZipArchive::class) && extension_loaded('simplexml') && extension_loaded('xmlreader') &&
    extension_loaded('mbstring') && extension_loaded('gd') && extension_loaded('pdo_mysql'),
    'The PHP runtime is missing an extension required by Municipality Data.');
$autoload = dirname(__DIR__) . '/vendor/autoload.php';
$expect(is_file($autoload), 'Install the locked Composer dependencies before deploying.');
require_once $autoload;
$spreadsheetVersion = class_exists(Composer\InstalledVersions::class) &&
    Composer\InstalledVersions::isInstalled('openspout/openspout') ?
    Composer\InstalledVersions::getVersion('openspout/openspout') : null;
$expect($spreadsheetVersion !== null && version_compare($spreadsheetVersion, '5.16.1', '>='),
    'Install the patched OpenSpout version from composer.lock before accepting workbook uploads.');
$expect((int)$database->query('SELECT @@max_allowed_packet')->fetchColumn() >= 16 * 1024 * 1024,
    'MySQL max_allowed_packet must be at least 16 MiB for workbook picture backups and restores.');
$table = $database->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=? AND table_name=?');
foreach (['audit_log','login_attempts','system_revisions'] as $name) {
    $table->execute([$schema,$name]);
    $expect((int)$table->fetchColumn() === 1, "Missing {$name} table migration.");
}
$constraint = $database->prepare('SELECT COUNT(*) FROM information_schema.table_constraints
    WHERE constraint_schema=? AND table_name=? AND constraint_name=?');
foreach ([['boreholes','fk_borehole_barangay_municipality'], ['boreholes','fk_borehole_archived_by'], ['audit_log','fk_audit_admin']] as [$tableName,$name]) {
    $constraint->execute([$schema,$tableName,$name]);
    $expect((int)$constraint->fetchColumn() === 1, "Missing {$name} constraint.");
}

$apache = file_get_contents(dirname(__DIR__) . '/.htaccess');
$iis = file_get_contents(dirname(__DIR__) . '/web.config');
foreach (['tools','database','config','docs'] as $segment) {
    $expect(str_contains($apache, $segment), "Apache rules do not protect {$segment}.");
    $expect(str_contains($iis, $segment), "IIS rules do not protect {$segment}.");
}
$expect(Config\InterpolationConfig::MAX_OBSERVATIONS === 10000, 'Interpolation worker limit is not the benchmarked value.');
$expect(!str_contains(file_get_contents(__DIR__ . '/hash.php'), 'password_hash(\''), 'Hash utility contains a reusable literal password.');

echo $checks . " production-readiness checks passed.\n";
