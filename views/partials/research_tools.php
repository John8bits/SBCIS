<div class="rs-bar rs-toolbar">
<label><span class="rs-caption"><i class="fa-solid fa-layer-group" aria-hidden="true"></i> Map view</span><select id="rsMode"><option value="areas">Barangay estimates</option><option value="grid">Continuous surface</option><option value="lines">Contour map</option><option value="both">Surface + contours</option></select></label>
<button class="ov-button secondary" id="rsStyle" aria-expanded="false" aria-controls="rsOptions"><i class="fa-solid fa-sliders" aria-hidden="true"></i> Display</button>
<?php if(!$snapshot): ?>
<button class="ov-button secondary" id="rsSave"><i class="fa-solid fa-bookmark" aria-hidden="true"></i> Save result</button>
<dialog id="rsDialog"><form method="post" action="?tab=preview&amp;condition=<?= urlencode($key) ?>">
<?= $csrf ?><input type="hidden" name="algorithm" value="<?= $escape($preview['fit']['algorithm']??'idw') ?>"><input type="hidden" name="power" value="<?= (float)($preview['fit']['power']??2) ?>"><input type="hidden" name="digest" value="<?= $escape($preview['hash']) ?>">
<h2>Save a private result</h2><p>Save the verified measurements and map settings without changing the public GIS.</p>
<label>Result name<input required name="title" maxlength="100" value="<?= $escape(mb_substr(($preview['label']??'IDW (p = 2)').' · '.$key,0,100)) ?>"></label>
<div id="rsFields"></div>
<button class="ov-button" name="op" value="snapshot">Save result</button>
<button class="ov-button secondary" type="button" onclick="this.closest('dialog').close()">Cancel</button>
</form></dialog>
<?php endif ?>
<button class="ov-button" id="rsExport"><i class="fa-solid fa-download" aria-hidden="true"></i> Export</button>
</div>
<div id="rsOptions" hidden>
<div class="rs-line"><h3>Map appearance</h3>
<button type="button" id="rsPreset"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Research preset</button></div>
<div class="rs-selects">
<label>Basemap<select id="rsBase"><option>Satellite</option><option>Streets</option><option>Research</option></select></label>
<label>Colors<select id="rsPalette"><option value="classic">Standard SBC</option><option value="ocean">Light to dark blue</option><option value="purple">Light to dark purple</option></select></label>
<label>Contour interval<select id="rsInterval"><?php foreach([10,25,50,100] as $step): ?><option value="<?= $step ?>" <?= $step===25?'selected':'' ?>><?= $step ?> kPa</option><?php endforeach ?></select></label>
</div>
<div class="rs-switches">
<?php foreach(['pins'=>'Project sites','labels'=>'Site IDs','borders'=>'Boundaries','graticule'=>'Coordinate grid','smooth'=>'Smooth colors'] as $id=>$name): ?>
<label><input type="checkbox" role="switch" id="rs<?= ucfirst($id) ?>" <?= in_array($id,['pins','borders','smooth'])?'checked':'' ?>> <?= $name ?></label>
<?php endforeach ?>
</div>
<div class="rs-line"><small id="rsHelp" role="status"></small><button id="rsFull"><i class="fa-solid fa-expand" aria-hidden="true"></i> Fullscreen</button></div>
</div>
<dialog id="rsDownloads"><h2>Export research results</h2>
<p>PNG and PDF use the full study area on a clean background. Click the figure to zoom. Grid exports use WGS 84.</p>
<div class="rs-download-grid">
<div id="rsProof"></div><div>
<?php foreach(['png'=>'Map image · PNG','pdf'=>'Map and validation report · PDF','xlsx'=>'Barangay estimates and validation · Excel','geojson'=>'Sites and barangay estimates · GeoJSON','tif'=>'Continuous SBC grid · GeoTIFF'] as $type=>$name): ?>
<button class="rs-result" data-format="<?= $type ?>"><i class="fa-solid fa-download" aria-hidden="true"></i><?= $name ?></button>
<?php endforeach ?>
</div></div>
<button class="ov-button secondary" onclick="this.closest('dialog').close()">Close</button></dialog>
<p id="rsError" role="alert" hidden></p>
<?php if($saved): ?>
<details class="site-note" id="rsComparison" <?= $comparison?'open':'' ?>><summary>Compare saved maps</summary>
<form class="site-bar"><input type="hidden" name="tab" value="<?= $snapshot?'saved':'preview' ?>">
<input type="hidden" name="algorithm" value="<?= $escape($preview['fit']['algorithm']??'idw') ?>"><input type="hidden" name="power" value="<?= (float)($preview['fit']['power']??2) ?>">
<input type="hidden" name="condition" value="<?= $escape($key) ?>">
<?php if($snapshot): ?><input type="hidden" name="result" value="<?= (int)$_GET['result'] ?>"><?php endif ?>
<select name="compare" aria-label="Saved result"><option value="">Choose a snapshot</option>
<?php foreach($saved as $item): ?><option value="<?= (int)$item['id'] ?>" <?= ($item['id']==($_GET['compare']??0))?'selected':'' ?>><?= $escape($item['title']) ?> · #<?= (int)$item['id'] ?></option><?php endforeach ?></select><button class="ov-button secondary">Compare</button></form>
<div id="rsCompare"></div></details>
<?php endif ?>
