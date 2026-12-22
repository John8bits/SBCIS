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
    echo "$checks isolated SBC scope, import, precision, privacy, audit and transaction checks passed.\n";
} finally {
    if ($db->inTransaction()) $db->rollBack();
    $db->exec("USE `$source`");
    $db->exec("DROP DATABASE `$scratch`");
    foreach (glob($cache.'/*') ?: [] as $file) if (is_file($file)) unlink($file);
    if (is_dir($cache)) rmdir($cache);
}
