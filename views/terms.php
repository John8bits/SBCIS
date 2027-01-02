<?php
require_once __DIR__ . '/../config/bootstrap.php';
$legalTitle = 'Terms of Use';
$legalDescription = 'Conditions for viewing the public SBCIS website and GIS map.';
$legalPage = 'terms';
$legalUpdated = 'January 2, 2027';
require __DIR__ . '/partials/legal_top.php';
?>
    <div class="legal-document">
    <div class="legal-layout">
      <div class="legal-content">
        <p class="legal-lead">The public SBCIS website and GIS map may be viewed without signing in. You may explore published Southern Leyte borehole and soil investigation information for preliminary reference. Do not interfere with the service, bypass administrator access controls, manipulate displayed data, or send automated requests that burden the website or its map providers.</p>
        <section id="gis-limits"><h2>Using GIS and soil information</h2>
          <p>Published borehole readings describe the recorded investigation locations. Interpolated soil bearing capacity values are estimates between available records, not measurements at every point. Boundaries, locations, and source records may have gaps or errors. The distance tool shows straight-line geographic distance, not road or travel distance. A nearby borehole does not establish identical soil conditions or construction safety at another site. Use site-specific geotechnical investigation and professional engineering assessment for design decisions.</p>
        </section>
        <section id="data-rights"><h2>Published data and map attribution</h2>
          <p>Viewing the public map does not grant a license to republish source reports, workbook images, or third-party map imagery. Keep required map-provider attributions visible. Any wider reuse of published SBCIS records or provider material must follow the rights and permissions set by their respective owners; ownership and reuse permissions for the source soil data still need operator confirmation.</p>
        </section>
        <section id="availability"><h2>Availability and changes</h2>
          <p>SBCIS information and features may be corrected, updated, or temporarily unavailable. The administrators may revise these terms when the service changes. The responsible organization and a direct operator contact have not yet been confirmed. For personal-data questions, see the separate <a href="privacy.php">Public Privacy Policy</a>.</p>
        </section>
      </div>
    </div>
    </div>
<?php require __DIR__ . '/partials/legal_bottom.php'; ?>
