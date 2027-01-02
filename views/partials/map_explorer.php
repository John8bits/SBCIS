<?php
$siteModels=[];
try {
    $siteModels=(new App\Services\ProjectSurface(App\Database\Connection::get()))->data['models'];
} catch (Throwable $error) {
    error_log('Project surfaces unavailable: '.$error->getMessage());
}
$sitePaused=!$siteModels;
$adminMap = str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/');
$mapTermsHref = $adminMap ? 'legal.php?document=terms' : 'terms.php';
$mapPrivacyHref = $adminMap ? 'legal.php?document=privacy' : 'privacy.php';
?>
<style>
#gisCapacityCard {
  position:absolute; z-index:480; inset:72px auto auto 16px; transform:none; animation:none;
  box-sizing:border-box; width:min(268px,calc(100% - 32px)); padding:14px 16px;
  border:1px solid #d5e4dd; border-radius:16px; background:#fff; color:#143c30;
  box-shadow:0 6px 24px #0b302635; text-align:left;
}
#gisCapacityCard .gis-capacity-value, #gisCapacityCard p, #gisCapacitySwatch {display:none}
#gisCapacityCard .gis-capacity-heading {display:block; padding:0 36px 0 0; margin:0}
#gisCapacityCard .gis-capacity-heading > div {display:grid; gap:3px}
#gisCapacityScope, #gisCapacityName {
  display:block; white-space:normal; overflow-wrap:anywhere; line-height:1.3;
}
#gisCapacityScope {font-size:11px; font-weight:600; letter-spacing:.025em; color:#516b62}
#gisCapacityName {font-size:18px; letter-spacing:-.02em; font-weight:700; color:#143c30}
#gisCapacityCard button {appearance:none; cursor:pointer; font-family:inherit; transition:background-color .15s}
#gisCapacityCard #closeCapacityCard {
  position:absolute; top:8px; right:8px; display:grid; place-items:center; padding:0;
  width:36px; height:36px; border:0; border-radius:50%; color:#285348; background:#edf5f1;
  font-size:21px; font-weight:400; line-height:1;
}
#gisCapacityCard #closeCapacityCard::after {content:""; position:absolute; inset:-4px}
#gisCapacityCard #gisCapacityRecords {
  display:flex; align-items:center; justify-content:space-between; gap:8px; box-sizing:border-box;
  width:100%; min-height:44px; padding:9px 11px; margin:12px 0 0; border:1px solid #c5dfd4;
  border-radius:10px; color:#075a45; background:#eff8f4; font-size:12px; line-height:1.4; text-align:left;
}
#gisCapacityRecords .area-count {font-weight:500; overflow-wrap:anywhere}
#gisCapacityRecords .area-action {display:inline-flex; align-items:center; gap:6px; white-space:nowrap; font-weight:700}
#gisCapacityRecords .area-action::after {
  content:""; width:6px; height:6px; border:solid currentColor; border-width:2px 2px 0 0; transform:rotate(45deg);
}
#gisCapacityCard button:is(:hover,:active) {background:#dcefe7 !important}
#gisCapacityCard button:focus-visible {outline:3px solid #087459; outline-offset:2px}
@media (max-width:480px) {
  #gisCapacityCard {left:10px; top:68px; width:min(268px,calc(100% - 20px))}
}
@media (max-width:290px) {
  #gisCapacityCard #gisCapacityRecords {flex-wrap:wrap}
}
#gisDataModal .gis-data-modal-card {width:min(620px,calc(100% - 24px));max-height:76dvh;padding:16px;overflow:auto;box-sizing:border-box}
#gisDataModal .gis-modal-stats {grid-template-columns:repeat(2,minmax(0,1fr))}
.gis-area-review { grid-template-columns:minmax(0,1fr); color:#29483e; font-size:14px; line-height:1.55; overflow-wrap:anywhere }
.gis-area-review summary { cursor:pointer; color:#07634e; font-weight:650; padding:12px 4px; min-height:44px }
.gis-area-review summary:focus-visible { outline:2px solid #077956; outline-offset:2px }
.gis-area-review details[open] > article { margin-top:10px }
.gis-area-review button { min-height:44px; margin-top:10px; max-width:100% }
.gis-area-review > details > p { padding:6px 0; border-top:1px solid #deebe5 }
</style>
<link rel="stylesheet" href="<?= !empty($interpolationAdmin) ? '../../' : '../' ?>src/css/gis-controls.css?v=<?= filemtime(__DIR__ . '/../../src/css/gis-controls.css') ?>">
<script>
  window.SBCIS_BEARING_CAPACITY_CLASSES = <?= json_encode(Config\InterpolationConfig::bearingCapacityClasses(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  window.SBCIS_UNKNOWN_BEARING_CAPACITY = <?= json_encode(Config\InterpolationConfig::UNKNOWN_BEARING_CAPACITY, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script defer src="<?= !empty($interpolationAdmin) ? '../../' : '../' ?>src/js/distance-measure.js?v=<?= filemtime(__DIR__ . '/../../src/js/distance-measure.js') ?>"></script>
<script defer src="<?= !empty($interpolationAdmin) ? '../../' : '../' ?>src/js/sbc-workbook.js?v=<?= filemtime(__DIR__ . '/../../src/js/sbc-workbook.js') ?>"></script>
<script defer src="<?= !empty($interpolationAdmin) ? '../../' : '../' ?>src/js/sbc-map.js?v=<?= filemtime(__DIR__ . '/../../src/js/sbc-map.js') ?>"></script>
<div class="gis-map-shell">
  <dialog id="sbcDialog" aria-labelledby="sbcTitle">
    <header>
      <h2 id="sbcTitle" tabindex="-1"></h2>
      <button type="button" aria-label="Close borehole information" id="sbcClose">×</button>
    </header>
    <div id="sbcDetails"></div>
    <footer id="sbcActions"></footer>
  </dialog>
  <?php if (Config\InterpolationConfig::qaPublicationEnabled()): ?>
  <p class="gis-local-qa-notice" role="status">LOCAL QA · Invented measurements. Not a reviewed engineering surface.</p>
  <?php endif; ?>
  <div id="gisMap" tabindex="0" role="region" aria-label="Southern Leyte borehole map"></div>

  <div class="gis-toolbar" role="group" aria-label="Map controls">
  <button id="toggleExplorer" class="gis-panel-toggle gis-explorer-toggle" type="button" aria-expanded="false" aria-controls="gisExplorer">
    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
    <span class="toggle-label">Locations</span>
  </button>

  <button id="toggleMapTools" class="gis-panel-toggle gis-tools-toggle" type="button" aria-controls="gisMapTools" aria-expanded="false">
    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M3 7h4m4 0h10M3 17h10m4 0h4"></path><circle cx="9" cy="7" r="2"></circle><circle cx="15" cy="17" r="2"></circle></svg>
    <span>Tools</span>
  </button>
  <div class="gis-map-actions" id="gisMapTools" role="group" aria-label="Map tools">
    <button id="toggleBasemap" class="gis-panel-toggle gis-basemap-toggle" type="button" aria-label="Satellite basemap" aria-pressed="true" title="Switch to Street Map" disabled>
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="m12 4 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5M3 17l9 5 9-5"></path></svg>
      <span>Satellite</span>
    </button>
    <button id="quickResetMap" class="gis-panel-toggle gis-quick-reset" type="button" aria-label="Reset map view" disabled>
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M4 12a8 8 0 1 0 2.34-5.66L4 8.7M4 4v4.7h4.7"></path></svg>
      <span>Reset</span>
    </button>
    <?php if (!$sitePaused): ?>
    <button id="toggleSurface" class="gis-panel-toggle gis-surface-toggle" type="button" aria-label="Show interpolation colors" title="Show interpolation colors" aria-pressed="false">
      <svg class="gis-surface-eye-on" aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M3 12s3.2-5.5 9-5.5S21 12 21 12s-3.2 5.5-9 5.5S3 12 3 12Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
      <svg class="gis-surface-eye-off" aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="m4 4 16 16M9.9 6.4A9.8 9.8 0 0 1 12 6.2c5.8 0 9 5.8 9 5.8a16.6 16.6 0 0 1-3.1 3.8M6.1 8.1A16.4 16.4 0 0 0 3 12s3.2 5.8 9 5.8a9.6 9.6 0 0 0 2.1-.2"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
      <span>Show surface</span>
    </button>
    <?php endif; ?>
    <button id="toggleInsights" class="gis-panel-toggle gis-insights-toggle" type="button" aria-label="Open interpolation details" aria-expanded="false" aria-controls="gisInsights">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M5 5h14v14H5zM8 9h8M8 12h8M8 15h5"></path></svg>
      <span>Interpolation</span>
    </button>
    <button id="toggleMeasure" class="gis-panel-toggle gis-measure-toggle" type="button" aria-expanded="false" aria-controls="gisMeasurePanel" aria-label="Measure distance" disabled>
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="m4 16 12-12 4 4L8 20zM8 12l2 2m2-6 2 2m2-6 2 2"></path></svg>
      <span>Measure</span>
    </button>
    <button id="toggleFullscreen" class="gis-panel-toggle gis-fullscreen-toggle" type="button" aria-label="View map fullscreen" aria-pressed="false">
      <svg class="gis-fullscreen-enter" aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M8 3H3v5M16 3h5v5M8 21H3v-5M16 21h5v-5"></path></svg>
      <svg class="gis-fullscreen-exit" aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M3 8h5V3M21 8h-5V3M3 16h5v5M21 16h-5v5"></path></svg>
      <span>Fullscreen</span>
    </button>
  </div>
  </div>
  <p id="gisBasemapStatus" class="gis-basemap-status" role="status" hidden></p>
  <div id="gisImageryDetail" class="gis-imagery-detail" hidden>
    <span role="status">Satellite image enlarged</span>
    <button id="gisNativeImagery" type="button">View at native zoom</button>
  </div>

  <section id="gisMeasurePanel" class="gis-measure-panel" aria-labelledby="gisMeasureTitle" hidden>
    <div class="gis-measure-heading"><strong id="gisMeasureTitle">Measure distance</strong><button data-measure="close" type="button" aria-label="Close distance measurement">&times;</button></div>
    <label for="gisMeasureMode">Measurement type</label>
    <select id="gisMeasureMode" data-measure="mode">
      <option value="points">Two map locations</option>
      <option value="site">Construction site to borehole</option>
    </select>
    <p data-measure="instruction" role="status">Click the first location on the map.</p>
    <p data-measure="warning" role="alert" hidden></p>
    <div data-measure="site-fields" hidden>
      <p data-measure="coordinates"></p>
      <label for="gisMeasureBorehole">Borehole (nearest first)</label>
      <select id="gisMeasureBorehole" data-measure="borehole" disabled><option value="">Place a site on the map first</option></select>
      <p data-measure="catalogue"></p>
    </div>
    <p data-measure="details"></p>
    <output data-measure="distance" aria-live="polite">Straight-line distance: &mdash;</output>
    <button data-measure="clear" class="gis-reset" type="button">Clear Measurement</button>
    <p class="gis-measure-note">Straight-line distance, not road or travel distance. Proximity does not establish site safety or imply the same soil bearing capacity. A site investigation is required.</p>
  </section>

  <?php if (!$sitePaused): ?>
  <section id="gisSurfaceLegend" class="gis-surface-legend-card" aria-label="Soil bearing capacity legend" hidden>
    <?php $sbcKeyLabel='Borehole or count'; require __DIR__.'/sbc_key.php'; ?>
    <div class="gis-surface-legend-scale"><span id="gisSurfaceLegendMin">&mdash;</span><span id="gisSurfaceLegendMax">&mdash;</span></div>
    <p id="gisSurfaceLegendUnit">Published range</p>
    <div class="gis-estimate-opacity">
      <label for="gisEstimateOpacity">Estimate opacity</label>
      <output id="gisEstimateOpacityValue" for="gisEstimateOpacity">55%</output>
      <input id="gisEstimateOpacity" type="range" min="0" max="100" step="5" value="55" aria-valuetext="55%">
    </div>
  </section>

  <?php endif; ?>
  <aside id="gisExplorer" class="gis-sidebar" aria-label="Location search">
    <div class="gis-sidebar-heading">
      <div><p class="gis-kicker">MAP TOOLS</p><h1>Find a location</h1></div>
      <button id="closeExplorer" type="button" aria-label="Close location search">&times;</button>
    </div>
    <label class="gis-search-field" for="gisSearch">
      <span class="gis-search-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg></span>
      <input id="gisSearch" type="search" placeholder="Search location or Borehole ID" disabled autocomplete="off" aria-controls="gisResults">
    </label>
    <div id="gisResults" class="gis-results" aria-label="Search results" aria-live="polite"></div>
    <div class="gis-fields">
      <label for="gisMunicipality">Municipality or city</label>
      <select id="gisMunicipality" disabled><option value="">Loading locations&hellip;</option></select>
      <label for="gisBarangay">Barangay</label>
      <select id="gisBarangay" disabled><option value="">Select a municipality first</option></select>
    </div>
    <p id="locationSource" class="gis-source" role="status">Loading locations&hellip;</p>
    <div class="gis-details" aria-live="polite">
      <div><p class="gis-kicker" id="locationType">PROVINCE</p><h2 id="locationName">Southern Leyte</h2></div>
      <p id="locationDescription">Loading boundaries&hellip;</p>
    </div>
    <button id="resetMap" class="gis-reset" type="button" disabled><span aria-hidden="true">&#8634;</span> Show all Southern Leyte</button>
    <details class="gis-legend">
      <summary>Map key</summary>
      <div>
        <p><span class="key-line province-key"></span>Province</p>
        <p><span class="key-line municipality-key"></span>Municipality / city</p>
        <p><span class="key-line barangay-key"></span>Barangay</p>
        <p><span class="key-line selected-key"></span>Selected area</p>
        <p><span class="sbc-dot"></span>Borehole</p>
      </div>
    </details>
  </aside>

  <aside id="gisInsights" class="gis-insights" aria-label="Interpolation and borehole data">
    <div class="gis-insights-heading">
      <div><h2>Interpolation</h2><p class="gis-insights-intro">Southern Leyte · Soil bearing capacity</p></div>
      <button id="closeInsights" type="button" aria-label="Close interpolation details">&times;</button>
    </div>
    <section id="gisInterpolation" class="gis-interpolation" aria-label="Interpolation status"
      data-mode="public"
      <?php if (!empty($interpolationAdmin)): ?>data-csrf="<?= htmlspecialchars($_SESSION['interpolation_csrf'], ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>>
      <?php if ($sitePaused): ?>
      <div class="gis-state-card" role="status">
        <div><strong>Interpolation paused</strong><p><?= Config\InterpolationConfig::SBC_NOTICE ?></p></div>
      </div>
      <p class="gis-map-note">Select a borehole to view its records and available report images.</p>
      <p class="gis-map-note">Mapped boreholes · <strong id="visibleBoreholeCount">&mdash;</strong></p>
      <?php else: ?>
      <label>Published footing condition
        <select id="siteModel" style="width:100%;padding:10px;border-radius:8px;color:#164638">
          <?php foreach($siteModels as $condition=>$model): ?>
          <option><?= htmlspecialchars($condition,ENT_QUOTES,'UTF-8') ?></option>
          <?php endforeach ?>
        </select>
      </label>
      <script type="application/json" id="siteModels"><?= json_encode($siteModels,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
      <p class="gis-map-note">Research estimates only. Land centroids within the site convex hull and 35 km limit. Distances can cross water.</p>      <p id="siteQuality" class="gis-map-note"></p><div class="gis-surface-controls">
        <button data-interpolation="surface-toggle" class="gis-reset gis-primary-action" type="button"
          aria-pressed="false" aria-controls="gisMap" disabled>Show surface on map</button>
        <div data-interpolation="panel-opacity" class="gis-estimate-opacity" hidden>
          <label for="gisPanelOpacity">Surface opacity</label>
          <output data-interpolation="panel-opacity-value" for="gisPanelOpacity">55%</output>
          <input id="gisPanelOpacity" data-interpolation="panel-opacity-input" type="range" min="0" max="100" step="5" value="55" aria-valuetext="55%">
        </div>
      </div>
      <div class="gis-state-card" role="status" aria-live="polite">
        <span class="gis-state-icon" aria-hidden="true"></span>
        <div><strong data-interpolation="state-label">Checking data</strong><p data-interpolation="status">Loading interpolation&hellip;</p></div>
      </div>
      <section class="gis-model-summary" aria-label="Interpolation model summary">
        <div class="gis-model-summary-heading"><h3>Model at a glance</h3></div>
        <div class="gis-model-metrics">
          <div><span>Model input locations</span><strong data-interpolation="observations">&mdash;</strong></div>
          <div><span>Mapped boreholes</span><strong id="visibleBoreholeCount">&mdash;</strong></div>
          <div><span>Estimated range</span><strong data-interpolation="output-range">&mdash;</strong></div>
          <div><span>Areas with estimates</span><strong data-interpolation="coverage">&mdash;</strong></div>
        </div>
        <p class="gis-model-description">The map shows borehole records. The model uses eligible measurements from distinct locations.</p>
        <p data-interpolation="generated" class="gis-model-time" hidden></p>
      </section>
      <section class="gis-info-section gis-panel-bands" data-interpolation="bands-section" aria-labelledby="interpolationLegendTitle" hidden>
        <h3 id="interpolationLegendTitle">Estimate legend</h3>
        <div data-interpolation="bands" class="gis-category-legend"></div>
        <p>Each color represents an estimate for a barangay. Select an area to inspect its value and nearby records.</p>
      </section>
      <section class="gis-info-section gis-panel-method" aria-labelledby="interpolationMethodTitle" data-interpolation="method-section" hidden>
        <div class="gis-section-heading"><h3 id="interpolationMethodTitle">How estimates are calculated</h3></div>
        <p data-interpolation="method">Not available</p>
        <p>Distance weighting gives nearby eligible measurements more influence.</p>
      </section>
      <section hidden class="gis-info-section gis-surface-legend" aria-labelledby="surfaceLegendTitle">
        <div class="gis-section-heading">
          <div><span class="gis-section-eyebrow">SURFACE</span><h3 id="surfaceLegendTitle">Bearing capacity</h3></div>
          <span class="gis-data-badge gis-estimated-badge">ESTIMATE</span>
        </div>
        <div data-interpolation="scale" class="gis-estimate-scale" hidden></div>
        <div data-interpolation="ticks" class="gis-scale-ticks" hidden></div>
        <p data-interpolation="legend">No interpolation is displayed.</p>
        <div class="gis-symbol-row"><span class="gis-area-key" aria-hidden="true"></span><span>Area bands are estimates; select an area to inspect source records.</span></div>
      </section>
      <div hidden class="gis-model-keys gis-panel-symbols" data-surface-key><span><i class="gis-observed-key" aria-hidden="true"></i>Borehole location</span><span><i class="gis-estimate-key" aria-hidden="true"></i>Area estimate</span></div>
      <?php if (!empty($interpolationAdmin)): ?>
      <a class="gis-record-link" href="sbc_interpolation_inputs.php">Manage SBC Interpolation →</a>      <?php endif; ?>
      <p class="gis-map-note">For preliminary screening. Foundation design requires a site investigation.</p>
      <?php endif; ?>
      <section class="gis-info-section" aria-labelledby="areaTitle">
        <div class="gis-section-heading"><div><span class="gis-section-eyebrow">SELECTED</span><h3 id="areaTitle">Map area</h3></div></div>
        <p><strong id="insightAreaName">Southern Leyte</strong></p>
        <p id="insightAreaType" class="gis-muted">Province</p>
      </section>
    </section>
  </aside>

  <section id="gisCapacityCard" class="gis-capacity-card" aria-live="polite" hidden>
    <button id="closeCapacityCard" type="button" aria-label="Close area preview">&times;</button>
    <div class="gis-capacity-heading">
      <span id="gisCapacitySwatch" class="gis-capacity-swatch" aria-hidden="true"></span>
      <div><small id="gisCapacityScope">SELECTED AREA</small><strong id="gisCapacityName">Southern Leyte</strong></div>
    </div>
    <div class="gis-capacity-value"><strong id="gisCapacityValue">—</strong><span id="gisCapacityClass">No estimate</span></div>
    <p id="gisCapacityRange">Select an area to inspect its estimate.</p>
    <p id="gisCapacitySupport" hidden></p>
    <p id="gisCapacitySources" hidden></p>
    <button id="gisCapacityRecords" aria-haspopup="dialog" aria-controls="gisDataModal" class="gis-capacity-records" type="button"><span class="area-count" id="gisAreaCount"></span><span class="area-action">View details</span></button>
  </section>

  <div id="gisDataModal" class="gis-data-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="gisDataModalTitle" hidden>
    <button id="gisDataModalBackdrop" class="gis-data-modal-backdrop" type="button" aria-label="Close area details"></button>
    <section class="gis-data-modal-card" aria-label="Selected area details">
      <header class="gis-data-modal-header">
        <div><p class="gis-kicker" id="gisDataModalScope">AREA DETAILS</p><h2 id="gisDataModalTitle">Area data</h2><p id="gisDataModalLocation" class="gis-data-modal-location">Southern Leyte</p></div>
        <button id="closeDataModal" type="button" aria-label="Close area details">&times;</button>
      </header>
      <div class="gis-modal-source-row"><span id="gisDataModalBadge" class="gis-data-badge">RECORDS</span><p id="gisDataModalSource">Borehole records inside this boundary.</p></div>
      <div class="gis-modal-stats">
        <div><span>Boreholes</span><strong id="modalBoreholeCount">0</strong></div>
        <div><span>Soil layers</span><strong id="modalLayerCount">0</strong></div>
        <div><span>GPS locations</span><strong id="modalLocationCount">&mdash;</strong></div>
        <div><span>Max depth</span><strong id="modalMaxDepth">&mdash;</strong></div>
      </div>
      <div class="gis-modal-estimate" <?= $sitePaused ? 'hidden style="display:none"' : '' ?>><div><span class="gis-data-badge gis-estimated-badge">ESTIMATE</span><strong>Interpolated area value</strong></div><p id="modalEstimatedValue">No interpolation is available for this area.</p></div>
      <div id="gisDataModalEmpty" class="gis-modal-empty">No borehole records are available inside this boundary.</div>
      
      <div id="gisDataModalRecords" class="gis-modal-records gis-area-review"></div>
      <footer>Use site-specific testing for engineering decisions. <a href="<?= $mapTermsHref ?>">Terms of Use</a> &middot; <a href="<?= $mapPrivacyHref ?>">Privacy Policy</a></footer>
    </section>
  </div>

  <button id="gisBackdrop" class="gis-backdrop" type="button" aria-label="Close map panel" tabindex="-1"></button>
  <div id="gisDataKey" class="gis-data-key" hidden><span aria-hidden="true">1</span><strong>Borehole count</strong></div>
  <div id="gisStatus" class="gis-status" role="status">Loading map&hellip;</div>
  <button id="retryMap" class="gis-retry" type="button" hidden>Retry loading map</button>
</div>
