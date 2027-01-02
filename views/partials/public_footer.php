<?php
/** @var string $publicBase Relative path from the current page to the project root. */
$publicBase = $publicBase ?? '';
$publicHome = $publicBase === '' ? '' : $publicBase . 'index.php';
?>
<footer class="footer">
  <div class="container footer-grid">
    <div class="footer-brand">
      <div class="footer-brand-row">
        <span class="footer-logo"><img src="<?= $publicBase ?>src/images/logo.png" alt="Southern Leyte logo"></span>
        <div><strong>SOUTHERN LEYTE</strong><span>Soil Bearing Capacity Information System</span><small>For safer and sustainable communities</small></div>
      </div>
      <p class="footer-description">A GIS-based platform for organizing and accessing soil investigation information across Southern Leyte.</p>
    </div>
    <div class="footer-column">
      <h3>Resources</h3>
      <a href="<?= $publicBase ?>views/gis.php">GIS Map</a>
      <a href="<?= $publicHome ?>#soil-data">Soil Records</a>
      <a href="<?= $publicHome ?>#workflow">System Flow</a>
      <a href="<?= $publicHome ?>#about">About the System</a>
    </div>
    <div class="footer-column">
      <h3>Information</h3>
      <a href="<?= $publicHome ?>#about">About SBCIS</a>
      <a href="<?= $publicHome ?>#workflow">How It Works</a>
      <a href="<?= $publicHome ?>#contact">Contact</a>
      <a href="<?= $publicBase ?>views/terms.php">Terms of Use</a>
      <a href="<?= $publicBase ?>views/privacy.php">Privacy Policy</a>
    </div>
  </div>
  <div class="footer-bottom"><div class="container"><span>&copy; <?= gmdate('Y') ?> Southern Leyte Soil Bearing Capacity Information System</span><span>All Rights Reserved.</span></div></div>
</footer>
