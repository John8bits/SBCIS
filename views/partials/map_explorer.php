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
  <div id="gisMap" tabindex="0" role="region" aria-label="Southern Leyte borehole and interpolation map"></div>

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
    <button id="toggleSurface" class="gis-panel-toggle gis-surface-toggle" type="button" aria-label="Show interpolation colors" title="Show interpolation colors" aria-pressed="false">
      <svg class="gis-surface-eye-on" aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M3 12s3.2-5.5 9-5.5S21 12 21 12s-3.2 5.5-9 5.5S3 12 3 12Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
      <svg class="gis-surface-eye-off" aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="m4 4 16 16M9.9 6.4A9.8 9.8 0 0 1 12 6.2c5.8 0 9 5.8 9 5.8a16.6 16.6 0 0 1-3.1 3.8M6.1 8.1A16.4 16.4 0 0 0 3 12s3.2 5.8 9 5.8a9.6 9.6 0 0 0 2.1-.2"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
      <span>Show surface</span>
    </button>
    <button id="toggleInsights" class="gis-panel-toggle gis-insights-toggle" type="button" aria-label="Open map data" aria-expanded="false" aria-controls="gisInsights">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M5 5h14v14H5zM8 9h8M8 12h8M8 15h5"></path></svg>
      <span>Map data</span>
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

  <section id="gisSurfaceLegend" class="gis-surface-legend-card" aria-label="Soil bearing capacity legend" hidden>
    <div class="gis-surface-legend-heading">
      <strong>Soil bearing capacity</strong>
    </div>
    <div class="gis-model-keys"><span><i class="gis-observed-key" aria-hidden="true"></i>Measured borehole</span><span><i class="gis-estimate-key" aria-hidden="true"></i>Area estimate</span></div>
    <div id="gisSurfaceGradient" class="gis-surface-gradient"></div>
    <div class="gis-surface-legend-scale"><span id="gisSurfaceLegendMin">&mdash;</span><span id="gisSurfaceLegendMax">&mdash;</span></div>
    <p id="gisSurfaceLegendUnit">Published range</p>
    <div class="gis-estimate-opacity">
      <label for="gisEstimateOpacity">Estimate opacity</label>
      <output id="gisEstimateOpacityValue" for="gisEstimateOpacity">40%</output>
      <input id="gisEstimateOpacity" type="range" min="0" max="100" step="5" value="40" aria-valuetext="40%">
    </div>
  </section>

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
      <div><p class="gis-kicker">MAP DATA</p><h2>Interpolation</h2></div>
      <button id="closeInsights" type="button" aria-label="Close map data">&times;</button>
    </div>
    <section id="gisInterpolation" class="gis-interpolation" aria-label="Interpolation status"
      data-mode="<?= !empty($interpolationAdmin) ? 'admin' : 'public' ?>"
      <?php if (!empty($interpolationAdmin)): ?>data-csrf="<?= htmlspecialchars($_SESSION['interpolation_csrf'], ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>>
      <div class="gis-stat-grid">
        <div><span>Area</span><strong>Southern Leyte</strong></div>
        <div><span>Measurement</span><strong data-interpolation="measurement">Not configured</strong></div>
        <div><span>Method</span><strong data-interpolation="method">Not available</strong></div>
        <div><span>Boreholes</span><strong id="visibleBoreholeCount">&mdash;</strong></div>
      </div>
      <div class="gis-state-card" role="status" aria-live="polite">
        <span class="gis-state-icon" aria-hidden="true"></span>
        <div><strong data-interpolation="state-label">Checking data</strong><p data-interpolation="status">Loading interpolation&hellip;</p></div>
      </div>
      <section class="gis-model-summary" aria-label="Interpolation model summary">
        <div class="gis-model-summary-heading"><span class="gis-model-live" aria-hidden="true"></span><strong>Published interpolation model</strong><span data-interpolation="generated" class="gis-model-time">Checking&hellip;</span></div>
        <p class="gis-model-description">A spatial estimate built from recorded borehole measurements. It is not a substitute for a site investigation.</p>
        <div class="gis-model-metrics">
          <div><span>Model input locations</span><strong data-interpolation="observations">&mdash;</strong></div>
          <div><span>Model</span><strong data-interpolation="model">Checking&hellip;</strong></div>
          <div><span>Output range</span><strong data-interpolation="output-range">&mdash;</strong></div>
          <div><span>Mapped areas</span><strong data-interpolation="coverage">&mdash;</strong></div>
        </div>
        <div hidden class="gis-model-keys" data-surface-key><span><i class="gis-observed-key" aria-hidden="true"></i>Measured borehole</span><span><i class="gis-estimate-key" aria-hidden="true"></i>Area estimate</span></div>
      </section>
      <section class="gis-info-section" aria-labelledby="areaTitle">
        <div class="gis-section-heading"><div><span class="gis-section-eyebrow">SELECTED</span><h3 id="areaTitle">Map area</h3></div></div>
        <p><strong id="insightAreaName">Southern Leyte</strong></p>
        <p id="insightAreaType" class="gis-muted">Province</p>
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
      <?php if (!empty($interpolationAdmin)): ?>
      <section class="gis-info-section gis-admin-tools" aria-labelledby="adminInterpolationTitle">
        <div class="gis-section-heading"><div><span class="gis-section-eyebrow">ADMIN</span><h3 id="adminInterpolationTitle">Interpolation status</h3></div></div>
        <p data-interpolation="counts"></p>
        <p data-interpolation="reasons"></p>
        <p data-interpolation="admin"></p>
        <p data-interpolation="validation"></p>
        <details><summary>Technical details</summary><p data-interpolation="metadata"></p></details>
        <div class="gis-admin-actions">
          <button data-interpolation="regenerate" class="gis-reset gis-primary-action" type="button">Update surface</button>
          <button data-interpolation="retry" class="gis-reset" type="button">Refresh</button>
        </div>
        <a class="gis-record-link" href="soil_records.php">Manage soil records <span aria-hidden="true">&rarr;</span></a>
      </section>
      <?php endif; ?>
      <p class="gis-map-note">Map estimates are for reference and do not replace a site investigation.</p>
    </section>
  </aside>

  <section id="gisCapacityCard" class="gis-capacity-card" aria-live="polite" hidden>
    <button id="closeCapacityCard" type="button" aria-label="Close bearing capacity details">&times;</button>
    <div class="gis-capacity-heading">
      <span id="gisCapacitySwatch" class="gis-capacity-swatch" aria-hidden="true"></span>
      <div><small id="gisCapacityScope">SELECTED AREA</small><strong id="gisCapacityName">Southern Leyte</strong></div>
    </div>
    <div class="gis-capacity-value"><strong id="gisCapacityValue">—</strong><span id="gisCapacityClass">No estimate</span></div>
    <p id="gisCapacityRange">Select an area to inspect its estimate.</p>
    <p id="gisCapacitySupport" hidden></p>
    <p id="gisCapacitySources" hidden></p>
    <button id="gisCapacityRecords" class="gis-capacity-records" type="button">View borehole records</button>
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
        <div><span>Avg. bearing</span><strong id="modalBearingAverage">&mdash;</strong></div>
        <div><span>Avg. SPT N</span><strong id="modalSptAverage">&mdash;</strong></div>
      </div>
      <div class="gis-modal-estimate"><div><span class="gis-data-badge gis-estimated-badge">ESTIMATE</span><strong>Interpolated area value</strong></div><p id="modalEstimatedValue">No interpolation is available for this area.</p></div>
      <div id="gisDataModalEmpty" class="gis-modal-empty">No borehole records are available inside this boundary.</div>
      <div id="gisDataModalRecords" class="gis-modal-records"></div>
      <footer>Interpolated values are estimates. Use site-specific testing for engineering decisions.</footer>
    </section>
  </div>

  <button id="gisBackdrop" class="gis-backdrop" type="button" aria-label="Close map panel" tabindex="-1"></button>
  <div id="gisDataKey" class="gis-data-key" hidden><span aria-hidden="true">1</span><strong>Borehole count</strong></div>
  <div id="gisStatus" class="gis-status" role="status">Loading map&hellip;</div>
  <button id="retryMap" class="gis-retry" type="button" hidden>Retry loading map</button>
</div>
