<?php
require_once __DIR__ . '/../config/bootstrap.php';
$legalTitle = 'Terms of Use';
$legalDescription = 'Conditions for using the public SBCIS map and administrator tools.';
$legalPage = 'terms';
require __DIR__ . '/partials/legal_top.php';
?>
    <aside class="legal-review" role="note">
      <strong>Operator details to confirm</strong>
      <p>SBCIS administrators operate the website. The responsible organization and a contact address have not yet been confirmed; these terms should be reviewed and completed before final publication.</p>
    </aside>
    <div class="legal-layout">
      <nav class="legal-toc" aria-label="On this page">
        <strong>On this page</strong>
        <a href="#public-use">Public map use</a>
        <a href="#engineering">Engineering limits</a>
        <a href="#data">Data and map services</a>
        <a href="#administrators">Administrator use</a>
        <a href="#availability">Availability and changes</a>
        <a href="#contact">Contact</a>
      </nav>
      <div class="legal-content">
        <section id="public-use">
          <h2>Public map use</h2>
          <p>The public SBCIS map is available for viewing without an account. Use it to explore published Southern Leyte borehole records, soil information, and preliminary map estimates. Do not attempt to disrupt the website, bypass access controls, or use automated requests in a way that degrades the service.</p>
        </section>
        <section id="engineering">
          <h2>Engineering limits</h2>
          <p>Borehole readings describe the recorded investigation locations. Interpolated soil bearing capacity values are estimates between available records and may not represent conditions at a proposed site. Map boundaries and coordinates can also contain source or positioning errors.</p>
          <p>Distance measurements are straight-line geographic distances, not road or travel distances. Proximity to a borehole does not establish that a site has the same soil bearing capacity or is safe for construction. Site-specific investigation and professional engineering assessment are required for design decisions.</p>
        </section>
        <section id="data">
          <h2>Data and map services</h2>
          <p>Keep the map's required provider attributions visible. The map uses third-party imagery, tiles, fonts, and software resources, and use of those services may also be subject to their own terms. Viewing SBCIS data does not by itself grant permission to republish source reports, workbook images, or third-party map imagery.</p>
        </section>
        <section id="administrators">
          <h2>Administrator use</h2>
          <p>Administrator tools are for authorized personnel only. Use your own account, keep credentials private, and sign out on shared devices. Review source data, coordinates, classifications, and publication status before adding or replacing records. Do not upload information you are not authorized to process, and protect exports and backups against unauthorized access.</p>
          <p>Administrative changes may be recorded in audit and import history. Account access may be changed by an authorized super administrator when needed to protect the system or maintain data integrity.</p>
        </section>
        <section id="availability">
          <h2>Availability and changes</h2>
          <p>SBCIS data and features may be corrected, updated, or temporarily unavailable. The administrators should update these terms when the service or its operating arrangements materially change and revise the date above.</p>
        </section>
        <section id="contact">
          <h2>Contact</h2>
          <p>A direct contact address has not yet been confirmed. For now, contact the SBCIS administrators through the organization that provided access. A verified contact must be added before these terms are finalized.</p>
          <p>For information about personal data, read the <a href="privacy.php">Privacy Policy</a>.</p>
        </section>
      </div>
    </div>
<?php require __DIR__ . '/partials/legal_bottom.php'; ?>
