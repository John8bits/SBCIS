<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config/autoload.php';

use App\Support\SiteWorkbookUpload;

$check = static function (bool $valid, string $case): void {
    if (!$valid) throw new RuntimeException($case);
};

$check(SiteWorkbookUpload::requestProblem(47_211_947, '40M') !== null, 'Oversized POST is identified before CSRF validation');
$check(SiteWorkbookUpload::requestProblem(1_000, '40M') === null, 'Ordinary POST is accepted');
$check(SiteWorkbookUpload::fileProblem(['error' => UPLOAD_ERR_NO_FILE]) !== null, 'Missing file has a useful message');
$check(SiteWorkbookUpload::fileProblem(['error' => UPLOAD_ERR_PARTIAL]) !== null, 'Interrupted upload has a useful message');
$check(SiteWorkbookUpload::fileProblem(['error' => UPLOAD_ERR_INI_SIZE]) !== null, 'Server upload limit has a useful message');
$check(SiteWorkbookUpload::fileProblem(['error' => UPLOAD_ERR_OK, 'name' => 'DATA.xlsx', 'size' => 47_211_947]) !== null, 'Large workbook is rejected by project measurement limit');
$check(SiteWorkbookUpload::fileProblem(['error' => UPLOAD_ERR_OK, 'name' => 'notes.csv', 'size' => 100]) !== null, 'Wrong file type is rejected');
$check(SiteWorkbookUpload::fileProblem(['error' => UPLOAD_ERR_OK, 'name' => 'template.xlsx', 'size' => SiteWorkbookUpload::MAX_BYTES]) === null, 'File at project limit is accepted');

echo "Site workbook upload checks passed.\n";
