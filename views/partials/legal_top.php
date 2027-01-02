<?php
/** @var string $legalTitle */
/** @var string $legalDescription */
/** @var string $legalPage */
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b3d2e">
  <meta name="description" content="<?= htmlspecialchars($legalDescription, ENT_QUOTES, 'UTF-8') ?>">
  <title><?= htmlspecialchars($legalTitle, ENT_QUOTES, 'UTF-8') ?> | SBCIS</title>
  <link rel="icon" type="image/png" href="../src/images/logo_icon.png">
  <link rel="stylesheet" href="../src/css/legal.css?v=<?= filemtime(__DIR__ . '/../../src/css/legal.css') ?>">
  <?php if ($legalPage === 'privacy'): ?>
  <link rel="stylesheet" href="../src/css/privacy-legal.css?v=<?= filemtime(__DIR__ . '/../../src/css/privacy-legal.css') ?>">
  <?php endif; ?>
</head>
<body class="legal-<?= htmlspecialchars($legalPage, ENT_QUOTES, 'UTF-8') ?>-page">
  <a class="legal-skip" href="#legal-content">Skip to content</a>
  <header class="legal-header">
    <div class="legal-header-inner">
      <a class="legal-brand" href="../index.php" aria-label="SBCIS home">
        <img src="../src/images/logo.png" width="48" height="48" alt="">
        <span><strong>SOUTHERN LEYTE</strong><small>SOIL INFORMATION SYSTEM</small></span>
      </a>
      <nav class="legal-header-nav" aria-label="Public website">
        <a href="../index.php">Home</a>
        <a href="../index.php#soil-data">Soil Data</a>
        <a href="../index.php#workflow">How It Works</a>
        <a href="../index.php#about">About</a>
        <a href="../index.php#contact">Contact</a>
        <a href="gis.php">GIS Map</a>
      </nav>
      <a class="legal-login" href="../index.php?login=required">Login</a>
    </div>
  </header>
  <main class="legal-main" id="legal-content">
    <div class="legal-intro">
      <a class="legal-back" href="../index.php">&larr; Back to public website</a>
      <p class="legal-eyebrow">Public website</p>
      <h1><?= htmlspecialchars($legalTitle, ENT_QUOTES, 'UTF-8') ?></h1>
      <p><?= htmlspecialchars($legalDescription, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
