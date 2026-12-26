<?php
declare(strict_types=1);

use App\Models\SbcRepository;
use App\Services\MunicipalityImportService;
use App\Services\MunicipalityWorkbook;

if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/app/Models/data_export.php';

$db = sbcis_get_database();
$source = str_replace('`','``',$db->query('SELECT DATABASE()')->fetchColumn());
$scratch = 'sbcis_report_test_'.bin2hex(random_bytes(6));
$cache = sys_get_temp_dir().'/'.$scratch;
putenv('SBCIS_INTERPOLATION_CACHE_DIR='.$cache);
$checks = 0;
$assert = static function (bool $ok, string $message) use (&$checks) {
    if (!$ok) throw new RuntimeException($message);
    $checks++;
};
$reject = static function (callable $fn, string $message) use ($assert) {
    try { $fn(); }
    catch (InvalidArgumentException|DomainException $expected) { $assert(true,$message); return; }
    throw new RuntimeException($message);
};
$db->exec("CREATE DATABASE `$scratch` CHARACTER SET utf8mb4");
try {
    $db->exec("USE `$scratch`");
    foreach (sbcis_backup_schema_tables() as $table) {
        if (str_starts_with($table,'sbc_')) continue;
        $db->exec("CREATE TABLE `$table` LIKE `$source`.`$table`");
    }
    foreach (['municipalities','barangays','system_revisions'] as $table) {
        $db->exec("INSERT INTO `$table` SELECT * FROM `$source`.`$table`");
    }
    $db->exec('INSERT INTO municipality_dataset_state(state_id) VALUES (1)');
    $migration = file_get_contents(dirname(__DIR__).'/database/sbc_recommendations.sql');
    $db->exec($migration);
    $db->exec(file_get_contents(dirname(__DIR__).'/database/sbc_workbook_entries.sql'));
    $imports = new MunicipalityImportService($db);
    $workbook = static fn($project) => (new MunicipalityWorkbook())->parseSheets(['Bontoc'=>[
        ['Bontoc','Beniton',$project,'QA-1','10.3730731','124.9234203','1.5','Clay','50/15','120','Footing'],
        ['Bontoc','Beniton',$project,'QA-2','10.3731731','124.9234203','1.5','Sand','12','100','Footing'],
        ['Bontoc','Beniton',$project,'QA-3','10.3732731','124.9234203','1.5','Sand','20','130','Footing']
    ]]);
    $apply = static function ($data,$revision) use ($imports) {
        $plan = $imports->preview($data);
        $imports->apply($data,'test.xlsx',str_repeat('a',64),null,$revision,$plan['fingerprint']);
    };
    $apply($workbook('Unverified'),0);
    [$a,$b,$c] = $db->query('SELECT borehole_id FROM boreholes ORDER BY borehole_id')->fetchAll(PDO::FETCH_COLUMN);
    $layers = $db->query('SELECT * FROM soil_layers ORDER BY soil_layer_id')->fetchAll();
    $repo = new SbcRepository($db);
    $assert($repo->forMap($a,false)['reports'] === [],'Imported measurements appeared as recommendations');
    $assert($repo->forMap($a,false)['workbook'] === [],'Unchecked import rendered as workbook evidence');
    $dimensions = static fn(string $note) => App\Services\WorkbookSbc::dimensions($note);
    $assert($dimensions('1.5 m footing, 0.8 m embedment') === ['0.8','1.5',0], 'Foundation dimensions');
    $assert($dimensions('not more than 2.5m footing, 2.5m embedment depth') === ['2.5','2.5',1], 'Footing limit');
    $assert($dimensions('1.5 footing, 0.8 embedment') === [null,null,0], 'Assumed missing units');
    $assert($dimensions('3.0m footing, 1.5m or greater embedment') === [null,'3.0',0], 'Minimum became exact depth');
    $assert($dimensions('footing siize = 6 x 1(meters)') === [null,null,0], 'Assumed orientation');
    $db->exec("INSERT INTO sbc_workbook_entries(row_id,source_sha256,sbc_cell,capacity,capacity_type,source_note)
        SELECT row_id, REPEAT('a',64), 'J1', 120,'Unspecified',foundation_condition FROM municipality_dataset_rows
        WHERE borehole_id=$a");
    $evidence = $repo->forMap($a,false);
    $assert(!$evidence['reports'] && count($evidence['workbook'])===1 &&
        $evidence['workbook'][0]['foundation_depth_m']===null, 'Workbook evidence and reports must be separate');
    $assert(!$repo->forMap($b,false)['workbook'], 'Workbook values leaked across boreholes');
    $assert($repo->catalogue()['workbookCounts']===[$a=>1], 'Admin review counts');
    $db->beginTransaction();
    $db->exec("UPDATE soil_layers SET bearing_capacity_kpa=125 WHERE borehole_id=$a");
    $assert(!$repo->forMap($a,false)['workbook'], 'Stale layer value');
    $db->rollBack();
    $db->beginTransaction();
    $db->exec("UPDATE municipality_dataset_rows SET is_current=0 WHERE borehole_id=$a");
    $assert(!$repo->forMap($a,false)['workbook'], 'Replaced import still visible');
    $db->rollBack();
    $db->beginTransaction();
    $p = $repo->createProject(['name'=>'Scope A'],1);
    $q = $repo->createProject(['name'=>'Scope B'],1);
    foreach ([$a,$b,$c] as $id) $repo->assign($id,$id===$c?$q:$p,null,1);
    $shared = ['rows'=>[
        ['capacity'=>'120.000','capacity_type'=>'Allowable','footing_width'=>'2.30','foundation_depth'=>'0.8'],
        ['capacity'=>'310','capacity_type'=>'Ultimate']
    ],'pages'=>[['is_public'=>false],['is_public'=>true]]];
    $bytes = file_get_contents(dirname(__DIR__).'/src/images/logo_icon.png');
    $repo->save($p,null,$shared,[['image/png',$bytes],['image/png',$bytes]],1,false);
    $repo->save($p,$a,['rows'=>[$shared['rows'][1]],'pages'=>[]],[],1,false);
    $db->commit();
    $db->exec($migration);
    $assert(!$repo->forMap($a,false)['workbook'] && $repo->forMap($a,true)['workbook'],
        'Approved recommendations take priority on public maps while evidence stays available to admins');
    $reports = $repo->forMap($a,false)['reports'];
    $assert(count($reports)===2 && $reports[1]['borehole_id']===$a,'Combined scope');
    $assert($repo->forMap($b,false)['reports']===[$reports[0]],'Shared scope');
    $assert($repo->forMap($c,false)['reports']===[],'Leaked across projects');
    $assert($reports[0]['rows'][0]['capacity']==='120.000' && $reports[0]['rows'][0]['footing_width']==='2.30','Precision');
    $assert($reports[0]['rows'][1]['foundation_depth']===null,'Invented depth');
    $admin = $repo->report($p,null,true);
    [$private,$public] = array_column($admin['pages'],'page_id');
    $assert(count($reports[0]['pages'])===1 && $repo->image($public,false,$b)['image_bytes']===$bytes,'Page access');
    $reject(fn()=>$repo->image($private,false,$a),'Private page');
    $reject(fn()=>$repo->image($public,false,$c),'Wrong project image');
    $reject(fn()=>$repo->assign($a,$q,$p,1),'Moved a specific report');
    $reject(fn()=>$repo->save($p,$c,$shared,[],1,false),'Invalid membership');
    $reject(fn()=>$apply($workbook('Changed'),1),'Merge transferred a verified membership');
    $assert($layers===$db->query('SELECT * FROM soil_layers ORDER BY soil_layer_id')->fetchAll(),'Measurements changed');
    $db->beginTransaction();
    $admin['pages'] = array_reverse($admin['pages']);
    $admin['rows'][0]['capacity']='129.125';
    $repo->save($p,null,$admin,[],1,false);
    $latest = $repo->report($p,null,true);
    $assert($latest['pages'][0]['page_id']===$public && $latest['rows'][0]['capacity']==='129.125','Update and reorder');
    $reject(fn()=>$repo->save($p,null,$admin,[],1,false),'Stale update');
    $repo->save($p,null,$latest,[],1,true);
    $assert(!$db->query('SELECT COUNT(*) FROM sbc_pages')->fetchColumn(),'Orphaned images');
    $db->rollBack();
    $assert($repo->report($p,null,true)['version']===1,'Rollback failed');
    $db->exec("UPDATE boreholes SET archived_at=NOW() WHERE borehole_id=$a");
    $reject(fn()=>$repo->forMap($a,false),'Archived borehole');
    $assert((int)$db->query('SELECT COUNT(*) FROM audit_log')->fetchColumn()>=7,'Missing audit entries');

    $imageMigration = file_get_contents(dirname(__DIR__).'/database/municipality_workbook_images.sql');
    [$createImages, $addSourceNo] = explode(';', $imageMigration, 3);
    $db->exec($createImages);
    if (!$db->query("SHOW COLUMNS FROM municipality_dataset_rows LIKE 'source_no'")->fetchColumn()) $db->exec($addSourceNo);
    $photoFixture = (new MunicipalityWorkbook())->parseSheets([
        'Bontoc' => [
            MunicipalityWorkbook::HEADERS,
            ['07','Bontoc','Beniton','Photo project A','BH-1','10.3730731','124.9234203','0.5-1.5','Clay','11','110',''],
            ['','','','','','','','3','Sand','22','220','Second layer'],
            ['09','','','','','','','','','','',''],
            ['08','Bontoc','Beniton','Photo project B','BH-1','10.3731731','124.9234203','1.5','Sand','33','330',''],
            ['10','Bontoc','Beniton','Photo project A','BH-2','10.3732731','124.9234203','1.5','Sand','33','330','']
        ],
        'Macrohon' => [MunicipalityWorkbook::HEADERS]
    ]);
    $photoFixture['retain_source_rows'] = true;
    $groupKeys = array_keys($photoFixture['groups']);
    $extraBytes = file_get_contents(dirname(__DIR__).'/src/images/logo.png');
    $photoFixture['images'] = [
        ['sheet'=>'Bontoc','group_key'=>$groupKeys[0],'source_row'=>1,'mime'=>'image/png','bytes'=>base64_encode($bytes),
            'related_groups'=>[$groupKeys[2]]],
        ['sheet'=>'Bontoc','group_key'=>$groupKeys[0],'source_row'=>2,'mime'=>'image/png','bytes'=>base64_encode($extraBytes)],
        ['sheet'=>'Bontoc','group_key'=>$groupKeys[1],'source_row'=>3,'mime'=>'image/png','bytes'=>base64_encode($bytes)],
        ['sheet'=>null,'group_key'=>hash('sha256','unassigned test picture'),'source_row'=>99,'mime'=>'image/png',
            'bytes'=>base64_encode($bytes)],
    ];
    $apply($photoFixture,1);
    [$first,$second] = $db->query("SELECT borehole_id FROM boreholes WHERE source_borehole_id='BH-1'
        ORDER BY source_project")->fetchAll(PDO::FETCH_COLUMN);
    $firstImages = $repo->forMap($first,false)['workbook_images'];
    $secondImages = $repo->forMap($second,false)['workbook_images'];
    $assert(count($firstImages)===2 && count($secondImages)===1 && !array_intersect($firstImages,$secondImages),
        'Repeated labels shared a workbook picture or the additional page was lost');
    $assert($repo->workbookImage($firstImages[0],$first,false)['image_bytes']===$bytes, 'Workbook picture load');
    $reject(fn()=>$repo->workbookImage($secondImages[0],$first,false),'Workbook picture leaked across projects');
    $sibling = (int) $db->query("SELECT borehole_id FROM boreholes WHERE source_borehole_id='BH-2'
        AND source_project='Photo project A'")->fetchColumn();
    $assert($repo->forMap($sibling,false)['workbook_images']===[$firstImages[0]] &&
        $repo->workbookImage($firstImages[0],$sibling,false)['image_bytes']===$bytes,
        'A shared project picture was missing on its covered sibling borehole');
    $assert(!$repo->forMap($b,false)['workbook_images'], 'Missing workbook picture fallback data');

    $export = tempnam(sys_get_temp_dir(), 'sbcis-test-export-');
    require_once dirname(__DIR__).'/vendor/autoload.php';
    $reader = new OpenSpout\Reader\XLSX\Reader();
    try {
        (new App\Services\MunicipalityDatasetService($db))->exportWorkbook($export);
        $reader->open($export);
        $tabs = $exported = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $tabs[] = $sheet->getName();
            if ($sheet->getName() !== 'Bontoc') continue;
            foreach ($sheet->getRowIterator() as $row) $exported[] = $row->toArray();
        }
        $assert($tabs === [...MunicipalityWorkbook::SHEETS, App\Services\MunicipalityWorkbookImages::ADDITIONAL_SHEET,
            App\Services\MunicipalityWorkbookImages::REVIEW_SHEET] && $exported[0] === [
            ...MunicipalityWorkbook::HEADERS, 'Image', MunicipalityWorkbook::BLOCK_COLUMN], 'Incorrect export tabs or headers');
        foreach ($exported as $i => $row) {
            if (($row[3] ?? '') === 'Photo project A') break;
        }
        $assert($row[0] === '07' && $row[7] === '0.5-1.5' && $exported[$i+1][7] === '3' &&
            $exported[$i+1][9] === '22' && $exported[$i+1][11] === 'Second layer' &&
            empty($exported[$i+1][4]), 'Excel depth continuation lost its source values or alignment');
        $assert($exported[$i+2][0] === '09' && empty($exported[$i+2][7]),
            'Excel export lost a source row without layer measurements');
        $roundTrip = (new MunicipalityWorkbook())->parseFile($export);
        $assigned = array_values(array_filter($roundTrip['images'], static fn(array $image): bool => $image['assigned']));
        $unassigned = array_values(array_filter($roundTrip['images'], static fn(array $image): bool => !$image['assigned']));
        $assert(count($assigned) === 4 && $assigned[0]['group_key'] !== $assigned[1]['group_key'],
            'Embedded Excel pictures could not be matched to distinct borehole rows');
        $assert($assigned[0]['group_key'] === $assigned[3]['group_key'] &&
            base64_decode($assigned[3]['bytes'], true) === $extraBytes,
            'The additional picture did not round-trip to its original borehole');
        $assert(count($unassigned) === 1 && $unassigned[0]['source_row'] === 99 &&
            base64_decode($unassigned[0]['bytes'], true) === $bytes, 'An unassigned picture or its source row was lost during export');
        $page = (new App\Services\MunicipalityDatasetService($db))->page('Bontoc', 'Photo project B', 1, 25);
        $assert(count($page['rows']) === 1 && array_column($page['rows'][0]['images'], 'image_id') === $secondImages,
            'Municipality table selected a picture from the wrong borehole');
    } finally {
        $reader->close();
        unlink($export);
    }
    $reordered = tempnam(sys_get_temp_dir(), 'sbcis-reordered-source-');
    try {
        $writer = new OpenSpout\Writer\XLSX\Writer();
        $writer->openToFile($reordered);
        $writer->getCurrentSheet()->setName('Contributor');
        foreach ([MunicipalityWorkbook::HEADERS,
            ['07','Sogod project 2','','','BH-1','10.393671','124.983460.','0:00-1:50','Clay','11','110',''],
            ['','','','','','','','3.0','','22','220','Second layer'],
            ['','','Other barangay','','','','','','','','','']
        ] as $cells) $writer->addRow(OpenSpout\Common\Entity\Row::fromValues(array_reverse($cells)));
        $writer->close();
        $parsedReordered = (new MunicipalityWorkbook())->parseFile($reordered);
        [$firstSource,$secondSource,$thirdSource] = $parsedReordered['rows'];
        $assert($parsedReordered['retain_source_rows'] && $firstSource['sheet'] === 'Sogod' &&
            $firstSource['project'] === 'Sogod project 2' && $firstSource['depth_raw'] === '0:00-1:50' &&
            $firstSource['depth_to'] === 1.5 && $firstSource['longitude_raw'] === '124.983460.' &&
            $secondSource['group_key'] === $firstSource['group_key'] && $secondSource['soil'] === '' &&
            $thirdSource['latitude_raw'] === '' && $thirdSource['longitude_raw'] === '',
            'Reordered columns, repairable formats, or source blanks were lost during import');
    } finally {
        unlink($reordered);
    }
    echo "$checks isolated SBC scope, import, precision, privacy, audit and transaction checks passed.\n";
} finally {
    if ($db->inTransaction()) $db->rollBack();
    $db->exec("USE `$source`");
    $db->exec("DROP DATABASE `$scratch`");
    foreach (glob($cache.'/*') ?: [] as $file) if (is_file($file)) unlink($file);
    if (is_dir($cache)) rmdir($cache);
}
