<?php
declare(strict_types=1);
use App\Support\AdminSession;
use App\Services\ProjectSurface;
use App\Services\SbcResearch;
use App\Services\MunicipalityXlsxWriter;
use App\Database\Connection;
use App\Models\LocationDirectory;
use App\Services\AdminNotificationService;
use App\Support\SiteWorkbookUpload;
require __DIR__.'/../../config/bootstrap.php';
AdminSession::requireLogin();
header('Cache-Control: private, no-store');
$escape=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$display=static function(string $v): string {
    if (!is_numeric($v) || strlen($v)<16) return $v;
    $short=(string)round((float)$v,8);
    return (float)$short===(float)$v ? $short : $v;
};
$token=$_SESSION['sites_token']??=bin2hex(random_bytes(24));
$super=AdminSession::isSuperAdmin();
$actor=(int)$_SESSION['admin_id'];
$activePage='sbc_interpolation_inputs.php';
$title='SBC Interpolation';
$subtitle='Project-site measurements and barangay estimates';
$extraHead='<link rel="stylesheet" href="../../src/css/site-readings.css?v='.filemtime(__DIR__.'/../../src/css/site-readings.css').'"><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>';
$error='';
$extraHead.='<link rel="stylesheet" href="../../src/css/sbc-research.css?v='.filemtime(__DIR__.'/../../src/css/sbc-research.css').'">';
$notice=$_SESSION['sites_message']??'';
unset($_SESSION['sites_message']);
$preview=null;
$params=['algorithm'=>'idw','power'=>2];
$snapshot=$comparison=null;
$saved=[];
$siteLocations=['municipalities'=>[],'barangays'=>[]];
$key=(string)($_GET['condition']??'');
$tab=$_GET['tab']??'sites';
try {
    $service=new ProjectSurface(Connection::get(),$super);
    $research=new SbcResearch($service->db,$actor);
    $rows=$service->data['rows'];
    if(isset($_GET['download'])){
        $path=tempnam(sys_get_temp_dir(),'sites');
        $writer=new MunicipalityXlsxWriter($path);
        $writer->startSheet('Measurements',[38,22,22,25,22,15,15,25,24,35,25]);
        $writer->addRow(ProjectSurface::HEAD,24,true);
        if($_GET['download']==='records') foreach($rows as $r) $writer->addRow($r['a']);
        $writer->close();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="SBC-sites.xlsx"');
        readfile($path);
        unlink($path);
        exit;
    }
    if($tab==='sites') {
        try {
            $directory=(new LocationDirectory())->all();
            $siteLocations['municipalities']=array_column($directory['municipalities'],'name');
            foreach($directory['barangays'] as $location) {
                $siteLocations['barangays'][$location['municipalityName']][]=$location['name'];
            }
        } catch(Throwable $locationError) {
            error_log('Site reading locations: '.$locationError->getMessage());
        }
    }
    if($_SERVER['REQUEST_METHOD']==='POST'){
        if ($problem=SiteWorkbookUpload::requestProblem((int)($_SERVER['CONTENT_LENGTH']??0),(string)ini_get('post_max_size'))) throw new DomainException($problem);
        if(!hash_equals($token,$_POST['token']??'')) throw new DomainException('Refresh the page and try again.');
        $rev=(int)($_POST['revision']??-1);
        $op=$_POST['op']??'';
        if($op==='snapshot'){
            $resultId=$research->save($service,$key,$_POST);
            header('Location: '.$activePage.'?tab=saved&result='.$resultId,true,303);
            exit;
        }
        $id=$_POST['id']??'';
        $newId=static fn()=>bin2hex(random_bytes(10));
        $save=true;
        if($op==='reports' && $super){
            $file=$_FILES['checks']??[];
            if(($file['error']??1) || $file['size']>64000 || !is_uploaded_file($file['tmp_name'])) throw new DomainException('Select a review manifest.');
            $checks=json_decode(file_get_contents($file['tmp_name']),true,32,JSON_THROW_ON_ERROR);
            if(!$checks || !is_array($checks)) throw new DomainException('Invalid report list.');
            $service->confirmReports($checks);
            $rows=$service->data['rows'];
            $op='Verified spread footing reports · '.count($checks);
        } elseif($op==='upload'){
            $f=$_FILES['book']??[];
            if ($problem=SiteWorkbookUpload::fileProblem($f)) throw new DomainException($problem);
            if (!is_uploaded_file((string)($f['tmp_name']??''))) throw new DomainException('The workbook upload did not finish. Choose the file and try again.');
            try {
                $batch=$service->read($f['tmp_name'],basename($f['name']));
            } catch (DomainException $readError) {
                if (str_starts_with($readError->getMessage(),'Cannot open the workbook.') || str_starts_with($readError->getMessage(),'Cannot read workbook part ')) {
                    throw new DomainException('This Excel workbook could not be read. Make sure it is a valid .xlsx file, then try again.',0,$readError);
                }
                throw $readError;
            }
            $_SESSION['sites_batch']=[$rev,$batch];
            $save=false;
        } elseif($op==='apply'){
            [$original,$batch]=$_SESSION['sites_batch']??[-1,[]];
            if(!$batch || $original!==$rev) throw new DomainException('Upload again to refresh this preview.');
            $mode=$_POST['mode']??'merge';
            if($mode!=='merge' && (!$super || empty($_POST['confirm']))) throw new DomainException('Confirm replacement as super admin.');
            if($mode==='all') $rows=[];
            if($mode==='selected') foreach($_POST['selected']??[] as $item) unset($rows[$item]);
            $index=[];
            foreach($rows as $item=>$r) $index[serialize($r['original'])]=$item;
            $seen=[];
            foreach($batch as $r){
                $identity=serialize($r['original']);
                if(isset($seen[$identity])) throw new DomainException('Duplicate workbook row at '.$r['source']);
                $seen[$identity]=true;
                if(isset($index[$identity])) continue;
                if(!$super && $mode!=='merge') throw new DomainException('Super admin required.');
                $matches=[];
                foreach($rows as $item=>$old){
                    if($r['a'][3] && $r['a'][3]===$old['a'][3] && ProjectSurface::condition($r['a'])===ProjectSurface::condition($old['a'])) $matches[]=$item;
                }
                if(count($matches)>1) throw new DomainException('Resolve multiple matching records before merging.');
                $item=$matches[0]??$newId();
                if(isset($written[$item])) throw new DomainException('Two incoming values match one site and condition.');
                if(!$super && !empty($rows[$item]['signature'])) throw new DomainException('Super admin required for verified changes.');
                $written[$item]=true;
                $rows[$item]=$r;
            }
            $op="Import · $mode · ".count($batch).' rows';
        } elseif(in_array($op,['save','approve','archive'],true)){
            if($id!=='' && !isset($rows[$id])) throw new DomainException('Record unavailable.');
            if(!$super && !empty($rows[$id]['signature'])) throw new DomainException('A super admin must edit verified readings.');
            if($op==='archive'){
                if(!$super || !$id) throw new DomainException('Super admin required.');
                unset($rows[$id]);
            } else {
                $a=array_map('trim',array_values($_POST['a']));
                if(count($a)!==11 || !$a[0]) throw new DomainException('Enter the site and complete the record.');
                if($a[1]!=='' && !in_array($a[1],$siteLocations['municipalities'],true)) throw new DomainException('Choose a Southern Leyte municipality from the list.');
                if($a[2]!=='' && !in_array($a[2],$siteLocations['barangays'][$a[1]]??[],true)) throw new DomainException('Choose a barangay belonging to the selected municipality.');
                if($op==='approve' && ($a[1]==='' || $a[2]==='')) throw new DomainException('Choose a Southern Leyte municipality and barangay before verifying.');
                $r=$rows[$id]??['source'=>'Manual entry','original'=>$a];
                $r['a']=$a;
                $r['pin']=$_POST['pin']??'';
                $r['signature']='';
                if($op==='approve'){
                    if(!$super || empty($_POST['confirmed'])) throw new DomainException('Confirm the project, location, footing and allowable reading first.');
                    $r=$service->approve($r,$id);
                }
                $rows[$id?:$newId()]=$r;
            }
        } elseif($super && in_array($op,['publish','withdraw'],true)){
            if($op==='publish'){
                $model=$service->model($key);
                if(($_SESSION['sites_preview']??null)!==[$rev,$key,$model['hash']]) throw new DomainException('Preview the latest readings first.');
                $service->data['models'][$key]=$model;
            } else unset($service->data['models'][$key]);
        } elseif($op==='cancel'){
            unset($_SESSION['sites_batch']);
            $save=false;
        } else throw new DomainException('Action unavailable.');
        if($save){
            $service->data['rows']=$rows;
            foreach($service->data['models'] as $k=>$model) if($model['hash']!==$service->digest($k)) unset($service->data['models'][$k]);
            $service->save($rev,$actor,$op);
            if (($_POST['op'] ?? '') === 'apply') {
                AdminNotificationService::emit($service->db, 'import_success',
                    'site-reading-import-' . $service->revision,
                    'Project measurements imported',
                    count($batch) . ' project measurement rows were imported using ' . $mode . ' mode.',
                    'SBC Interpolation revision ' . $service->revision);
            }
            unset($_SESSION['sites_batch']);
            $_SESSION['sites_message']='Saved revision '.$service->revision;
        }
        header('Location: '.$activePage.($tab==='preview'?'?tab=preview&condition='.urlencode($key):''),true,303);
        exit;
    }
    if(in_array($tab,['saved','preview'],true)) $saved=$research->listResults();
    if($tab==='saved' && isset($_GET['result'])){
        $snapshot=$research->read((int)$_GET['result']);
        $key=$snapshot['condition'];
        $preview=$snapshot['model'];
    }
    if($tab==='preview' && $key==='' && $service->data['models']) $key=array_key_first($service->data['models']);
    if($tab==='preview' && $key!==''){
        $params=\App\Services\ResearchInterpolation::parameters($_GET);
        $preview=\App\Services\ResearchInterpolation::build($service,$key,$params);
        if(empty($preview['fit'])) $_SESSION['sites_preview']=[$service->revision,$key,$preview['hash']];
    }
    if($preview && !empty($_GET['compare'])) $comparison=$research->read((int)$_GET['compare']);
} catch(Throwable $e){
    error_log('Site readings: '.$e->getMessage());
    if (in_array($_POST['op'] ?? '', ['upload', 'apply'], true) && isset($service)) {
        AdminNotificationService::emit($service->db, 'import_failure',
            'site-reading-import-failed-' . bin2hex(random_bytes(12)),
            'Project measurement import failed',
            'A project measurement workbook could not be imported. Review the import page and server log.',
            'SBC Interpolation');
    }
    $error=$e instanceof DomainException?$e->getMessage():'Unable to complete this action. Reload and check the workbook or database setup.';
}
require __DIR__.'/overview_shell.php';
if(!isset($service)){echo '<p>'.$escape($error).'</p>';exit;}
$rows=$service->data['rows'];
$csrf='<input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="revision" value="'.$service->revision.'">';
$conditions=[];
$valid=0;
foreach($rows as $r){
    $c=ProjectSurface::condition($r['a'])?:'Incomplete';
    $conditions[$c]=($conditions[$c]??0)+(int)(bool)$r['signature'];
    $valid+=(int)(bool)$r['signature'];
}
?>
<div class="sites">
<?php if($error||$notice): ?><p role="alert"><?= $escape($error?:$notice) ?></p><?php endif ?>
<div class="site-stats"><?php foreach(['Readings'=>count($rows),'Verified'=>$valid,'Needs review'=>count($rows)-$valid,'Conditions'=>count($conditions)] as $label=>$n): ?><div><i aria-hidden="true" class="fa-solid <?= ['Readings'=>'fa-layer-group','Verified'=>'fa-circle-check','Needs review'=>'fa-clipboard-list','Conditions'=>'fa-ruler-combined'][$label] ?>"></i><span><?= $label ?></span><strong><?= $n ?></strong></div><?php endforeach ?></div>
<nav aria-label="SBC interpolation"><?php foreach(['sites'=>'Project Sites','preview'=>'Interpolation Preview','saved'=>'Saved Results','history'=>'Import History'] as $t=>$name): ?><a href="?tab=<?= $t ?>" aria-current="<?= $tab===$t?'page':'false' ?>"><i aria-hidden="true" class="fa-solid fa-<?= ['sites'=>'location-dot','preview'=>'map','saved'=>'bookmark','history'=>'clock-rotate-left'][$t] ?>"></i><?= $name ?></a><?php endforeach ?></nav>
<section>
<?php if($tab==='history'): ?>
<h2>Revision history</h2>
<?php foreach($service->db->query('SELECT revision,actor,operation,created_at FROM site_sbc_versions ORDER BY revision DESC LIMIT 100') as $h): ?>
<p>#<?= $h['revision'] ?> · <?= $escape($h['operation']) ?> · Admin <?= $h['actor'] ?> · <?= $escape($h['created_at']) ?></p>
<?php endforeach ?>
<?php elseif($tab==='saved' && !$snapshot): ?>
<h2>Saved results</h2>
<p>Private snapshots preserve the measurements and display settings at the time of saving.</p>
<?php if(!$saved): ?><a href="?tab=preview">Open a preview to save your first result →</a><?php endif ?>
<?php foreach($saved as $item): ?>
<a class="rs-result" href="?tab=saved&amp;result=<?= (int)$item['id'] ?>"><i class="fa-solid fa-bookmark" aria-hidden="true"></i><?= $escape($item['title']) ?><small>Revision <?= (int)$item['revision'] ?> · <?= $escape($item['created_at']) ?> →</small></a>
<?php endforeach ?>
<?php elseif($tab==='preview' || $snapshot): ?>
<?php if($snapshot): ?>
<h2><?= $escape($snapshot['title']) ?></h2><p>Saved snapshot · Revision <?= (int)$snapshot['revision'] ?> · <?= $escape($key) ?> · <?= $escape($preview['generated_at']) ?></p>
<?php else: ?>
<h2>Estimate by footing condition</h2>
<form class="site-bar condition-picker"><input type="hidden" name="tab" value="preview"><label>Footing condition<select name="condition" aria-label="Footing condition" required><option value="">Choose a condition</option>
<?php foreach($conditions as $k=>$n): ?><option value="<?= $escape($k) ?>" <?= $key===$k?'selected':'' ?>><?= $escape($k) ?> · <?= $n ?> verified</option><?php endforeach ?></select></label>
<label>Method<select name="algorithm" onchange="this.form.elements.power.disabled=this.value==='ebk';this.form.elements.power.parentElement.hidden=this.value==='ebk'">
<option value="idw">IDW</option><option value="ebk" <?= $params['algorithm']==='ebk'?'selected':'' ?>>EBK · SBCIS</option></select></label>
<label <?= $params['algorithm']==='ebk'?'hidden':'' ?>>IDW power<input type="number" name="power" min="1" max="4" step="0.1" required value="<?= (float)($params['power']??2) ?>" <?= $params['algorithm']==='ebk'?'disabled':'' ?>></label>
<button class="ov-button"><i class="fa-solid fa-map" aria-hidden="true"></i>Generate preview</button></form>
<p class="rs-method-note">IDW power 1–4 controls how strongly nearby sites influence estimates. SBCIS EBK fits an exponential model with 100 simulations for 10–40 distinct sites. Only IDW at power 2 can be published to GIS.</p>
<?php endif ?>
<?php if($preview): $v=$preview['validation']; $published=!$snapshot && empty($preview['fit']) && isset($service->data['models'][$key]); ?>
<div class="model-bar publication">
  <h3><i class="fa-solid <?= $published?'fa-circle-check':'fa-lock' ?>" aria-hidden="true"></i><?= $snapshot?'Saved result':($published?'Published surface':'Private preview') ?></h3>
  <span><?= count($preview['sites']) ?> sites · <?= $escape($preview['label']??'IDW (p = 2)') ?></span>
  <?php if($super && !$snapshot && empty($preview['fit'])): ?>
  <form method="post" action="?tab=preview&amp;condition=<?= urlencode($key) ?>">
    <?= $csrf ?>
    <?php if($published): ?>
      <button class="ov-button secondary" name="op" value="withdraw" onclick="return confirm('Withdraw this estimate from the public GIS?')">Withdraw</button>
    <?php else: ?>
      <button class="ov-button" name="op" value="publish">Publish to GIS</button>
    <?php endif ?>
  </form>
  <?php endif ?>
</div>
<div class="site-metrics">
  <div>Supported barangays<strong><?= count($preview['surface_values']) ?></strong></div>
  <div>Centroid range<strong><?= $preview['legend']['min'] ?>–<?= $preview['legend']['max'] ?> kPa</strong></div>
  <div>Mean absolute error<strong><?= $v['mae'] ?> kPa</strong></div>
  <div>Root mean square error<strong><?= $v['rmse'] ?> kPa</strong></div>
</div>
<?php require __DIR__.'/../partials/research_tools.php'; ?>
<div class="sbc-preview-map">
<div id="siteMap" aria-label="Estimated SBC by barangay"></div>
<section id="gisSurfaceLegend" aria-label="Soil bearing capacity legend" hidden>
  <?php $sbcKeyLabel='Recorded project site'; require __DIR__.'/../partials/sbc_key.php'; ?>
</section>
</div>
<div class="model-bar map-options">
  <button id="siteResetView" type="button"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i>Reset view</button>
  <span id="rsSupport">Unshaded areas have no estimate.</span>
  <label>Surface opacity <output id="siteOpacityValue" for="siteOpacity">55%</output> <input type="range" id="siteOpacity" value="55" step="5" min="0" max="100"></label>
</div>
<?php endif ?>
<?php if($preview): ?><div id="rsAnalysis"></div><?php endif ?>
<details class="site-note"><summary>How to read the estimates</summary>
<p>IDW requires at least five verified locations. SBCIS EBK uses 10–40 distinct locations in a single region, an exponential covariance model and 100 simulations (seed 17041). Each held-out site is excluded before fitting. Estimates cover land inside the sampled area and within 35 km of a site. Distances can cross water.</p>
<p>Mean absolute error shows the average size of the prediction errors. Root mean square error gives larger errors more weight.</p></details>
<?php if($super && !$snapshot): ?>
<details class="site-note"><summary>Verify reviewed spread footing reports</summary>
<form method="post" enctype="multipart/form-data"><?= $csrf ?>
<label>Report checks for 1.5 × 1.5 m with reviewed depths<input type="file" name="checks" accept=".json" required></label>
<button class="ov-button" name="op" value="reports">Verify matching reports</button></form></details>
<?php endif ?>
<?php elseif(isset($_SESSION['sites_batch'])): $batch=$_SESSION['sites_batch'][1]; ?>
<h2>Review <?= count($batch) ?> readings</h2><p>New or changed values require verification before use.</p>
<div class="site-scroll site-import"><table class="ov-table"><tr><th>Source</th><th>Site</th><th>Condition</th><th>kPa</th><th>Review</th></tr>
<?php foreach($batch as $r): ?><tr><?php foreach([$r['source'],$r['a'][0],ProjectSurface::condition($r['a']),$display($r['a'][8]),$service->issue($r)?:'Confirm'] as $cell): ?><td><?= $escape($cell) ?></td><?php endforeach ?></tr><?php endforeach ?></table></div>
<form method="post"><?= $csrf ?><select name="mode" aria-label="Import mode"><option value="merge">Update / Merge</option><?php if($super): ?><option value="selected">Replace selected</option><option value="all">Replace entire interpolation dataset</option><?php endif ?></select>
<?php if($super): ?><details><summary>Replacement options</summary><label><input type="checkbox" name="confirm"> Confirm replacement</label>
<?php foreach($rows as $id=>$r): ?><label><input type="checkbox" name="selected[]" value="<?= $id ?>"> <?= $escape($r['a'][0].' '.ProjectSurface::condition($r['a'])) ?></label><?php endforeach ?></details><?php endif ?>
<button class="ov-button" name="op" value="apply">Apply import</button> <button class="ov-button secondary" name="op" value="cancel">Cancel</button></form>
<?php else: ?>
<div class="site-bar site-title"><h2>Project measurements</h2><button class="ov-button secondary" data-edit=""><i class="fa-solid fa-plus" aria-hidden="true"></i>Add record</button><button class="ov-button" onclick="document.getElementById('uploadSites').showModal()"><i class="fa-solid fa-file-arrow-up" aria-hidden="true"></i>Import Excel</button></div>
<dialog id="uploadSites"><h2>Import measurements</h2><p>Use the <a href="?download=template">project measurement template</a> (.xlsx, up to 4 MB). For the municipality borehole and soil workbook, use <a href="municipality_data.php">Municipality Data</a>.</p><form method="post" enctype="multipart/form-data"><?= $csrf ?><label>Excel workbook<input type="file" name="book" accept=".xlsx" required></label><p id="siteUploadError" role="alert" hidden></p><button class="ov-button" name="op" value="upload">Preview import</button> <button class="ov-button secondary" type="button" onclick="this.closest('dialog').close()">Cancel</button></form></dialog>
<div class="site-tools">
  <div class="site-query"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input type="search" id="siteSearch" placeholder="Search site or location" aria-label="Search sites"></div>
  <button type="button" id="siteToggle" aria-expanded="false" aria-controls="siteFilters"><i class="fa-solid fa-sliders" aria-hidden="true"></i>Filters <span id="siteFilterCount"></span></button>
  <button type="button" id="siteClear" hidden>Clear all</button>
  <output id="siteCount"></output>
</div>
<div class="site-bar" id="siteFilters" hidden><select id="siteTown" aria-label="Municipality"><option value="">All municipalities</option></select>
<select id="siteVillage" aria-label="Barangay"><option value="">All barangays</option></select>
<select id="siteFilter" aria-label="Condition"><option value="">All conditions</option><?php foreach($conditions as $k=>$n): ?><option><?= $escape($k) ?></option><?php endforeach ?></select><select id="siteState" aria-label="Review status"><option value="">All statuses</option><option>Verified</option><option>Needs review</option></select></div>
<div class="site-scroll site-results"><table class="ov-table"><thead><tr><th aria-sort="none"><button id="siteSort">Project site <i class="fa-solid fa-sort" aria-hidden="true"></i></button></th><th>Footing and depth</th><th>SBC (kPa)</th><th>Status</th><th>Actions</th></tr></thead><tbody id="siteRows">
<?php foreach($rows as $id=>$r): $a=$r['a']; ?>
<tr data-place="<?= $escape($service->sites[$a[3]]['name']??'') ?>" data-state="<?= $r['signature']?'Verified':'Needs review' ?>"><td><strong><?= $escape($a[0]) ?></strong><small><?= $escape($service->sites[$a[3]]['name']??$r['source']) ?></small></td><td><?= $escape(ProjectSurface::condition($a)?:'Incomplete') ?></td><td><?= $escape($display($a[8])) ?></td><td><span><?= $r['signature']?'Verified':$escape($service->issue($r)?:'Confirm') ?></span></td><td><button data-edit="<?= $id ?>"><?= $r['signature']?'View details':'Review' ?></button></td></tr>
<?php endforeach ?></tbody></table></div>
<p id="siteEmpty" hidden>No readings match. Try a different search or clear the filters.</p>
<div class="site-bar site-footer"><a href="?download=template">Download template</a><a href="?download=records">Export records</a><button id="sitePrev">Previous</button><output id="sitePage"></output><button id="siteNext">Next</button></div>
<dialog id="siteEdit" aria-labelledby="siteEditTitle"><form method="post" id="siteForm" class="site-edit-form"><?= $csrf ?><input type="hidden" name="id">
<div class="site-edit-header"><h2 id="siteEditTitle">Review project site</h2><button type="button" class="site-edit-close" data-close-site-edit aria-label="Close project site editor">&times;</button></div>
<div class="site-edit-body" id="siteEditBody"><details id="siteOriginal"><summary>Original source values</summary><p id="siteSource"></p></details><p id="siteSuggestion"></p>
<div class="site-grid"><?php foreach(ProjectSurface::HEAD as $i=>$label): ?><label><?= $i===3?'Matched project':$label ?>
<?php if($i===3): ?><select name="a[]" id="siteMatch"><option value="">Choose project</option><?php foreach($service->sites as $id=>$site): ?><option value="<?= $id ?>"><?= $escape($site['name']) ?></option><?php endforeach ?></select>
<?php elseif($i===1): ?><select name="a[]" id="siteMunicipality"><option value="">Select municipality</option><?php foreach($siteLocations['municipalities'] as $municipality): ?><option value="<?= $escape($municipality) ?>"><?= $escape($municipality) ?></option><?php endforeach ?></select>
<?php elseif($i===2): ?><select name="a[]" id="siteBarangay"><option value="">Select municipality first</option></select>
<?php else: ?><input name="a[]" maxlength="255" <?= $i===0?'required':'' ?>><?php endif ?></label><?php endforeach ?>
<label>Representative borehole<select name="pin" id="sitePin"></select></label></div>
<?php if($super): ?><div id="siteLocation" hidden></div><label><input type="checkbox" name="confirmed"> I checked the project, coordinates, footing and allowable SBC against the report.</label><?php endif ?>
</div><div class="site-edit-footer">
<?php if($super): ?><button class="ov-button secondary site-archive" name="op" value="archive" onclick="return confirm('Archive this reading and withdraw affected estimates?')"><i class="fa-solid fa-box-archive" aria-hidden="true"></i>Archive</button><?php endif ?>
<div class="site-edit-save-actions"><button class="ov-button secondary site-save-draft" name="op" value="save"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>Save draft</button><?php if($super): ?><button class="ov-button site-verify" name="op" value="approve"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Verify reading</button><?php endif ?></div></div></form></dialog>
<?php endif ?>
</section></div>
<script type="application/json" id="siteData"><?= json_encode($preview ? ['preview'=>$preview,'condition'=>$key,'settings'=>$snapshot['settings']??null,'comparison'=>$comparison,'province'=>json_decode(App\Services\BoundaryData::read('boundary'),true),'boundaries'=>json_decode(App\Services\BoundaryData::read('barangays'),true),'points'=>$preview['sites']] : ['rows'=>$rows,'projects'=>$service->sites,'locations'=>$siteLocations['barangays'],'preview'=>null],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<?php if($preview): ?><script src="../../src/js/interpolation.js?v=<?= filemtime(__DIR__.'/../../src/js/interpolation.js') ?>"></script><?php endif ?>
<?php if($preview): ?>
<?php foreach(['sbc-grid','sbc-output','sbc-research'] as $script): ?>
<script src="../../src/js/<?= $script ?>.js?v=<?= filemtime(__DIR__.'/../../src/js/'.$script.'.js') ?>"></script>
<?php endforeach ?>
<?php else: ?>
<script src="../../src/js/site-readings.js?v=<?= filemtime(__DIR__.'/../../src/js/site-readings.js') ?>"></script>
<?php endif ?>
</main></div></body></html>
