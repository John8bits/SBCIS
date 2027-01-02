<?php
/** @var string $publicBase Relative path from the current page to the project root. */
$publicBase = $publicBase ?? '';
$publicHome = $publicBase === '' ? '' : $publicBase . 'index.php';
$publicIsHome = $publicBase === '';
?>
  <header class="site-header" id="top">
    <nav class="navbar container" aria-label="Primary navigation">
      <a href="<?= $publicHome ?>#home" class="brand">
        <span class="brand-mark"><img src="<?= $publicBase ?>src/images/logo.png" alt="Southern Leyte Soil Information System logo"></span>
        <span class="brand-copy"><strong>SOUTHERN LEYTE</strong><small>SOIL INFORMATION SYSTEM</small></span>
      </a>
      <button class="nav-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="primary-navigation">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
      </button>
      <div class="nav-panel" id="primary-navigation">
        <ul class="nav-links">
          <li><a<?= $publicIsHome ? ' class="active"' : '' ?> href="<?= $publicHome ?>#home">Home</a></li>
          <li><a href="<?= $publicHome ?>#soil-data">Soil Data</a></li>
          <li><a href="<?= $publicHome ?>#workflow">How It Works</a></li>
          <li><a href="<?= $publicHome ?>#about">About</a></li>
          <li><a href="<?= $publicHome ?>#contact">Contact</a></li>
          <li><a href="<?= $publicBase ?>views/gis.php">GIS Map</a></li>
        </ul>
        <div class="nav-actions">
          <button class="icon-btn search-trigger" type="button" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
          <a href="#" id="openLogin" class="login-btn"><i class="fa-solid fa-user-shield" aria-hidden="true"></i><span>Login</span></a>
        </div>
      </div>
    </nav>
  </header>
