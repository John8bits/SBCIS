<?php
/** @var string $legalTitle */
/** @var string $legalDescription */
/** @var string $legalPage */
\App\Support\AdminSession::start();
$_SESSION['login_csrf'] = $_SESSION['login_csrf'] ?? bin2hex(random_bytes(32));
$publicBase = '../';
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
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="../src/css/style.css?v=<?= filemtime(__DIR__ . '/../../src/css/style.css') ?>">
  <?php if (is_file(__DIR__ . '/../../src/css/login-dialog.css')): ?>
  <link rel="stylesheet" href="../src/css/login-dialog.css?v=<?= filemtime(__DIR__ . '/../../src/css/login-dialog.css') ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="../src/css/legal.css?v=<?= filemtime(__DIR__ . '/../../src/css/legal.css') ?>">
  <?php if ($legalPage === 'privacy'): ?>
  <link rel="stylesheet" href="../src/css/privacy-legal.css?v=<?= filemtime(__DIR__ . '/../../src/css/privacy-legal.css') ?>">
  <?php endif; ?>
</head>
<body class="legal-<?= htmlspecialchars($legalPage, ENT_QUOTES, 'UTF-8') ?>-page" data-public-base="../">
  <a class="skip-link" href="#legal-content">Skip to main content</a>
  <?php require __DIR__ . '/public_header.php'; ?>
  <main class="legal-main" id="legal-content">
    <div class="legal-intro">
      <a class="legal-back" href="../index.php">&larr; Back to public website</a>
      <p class="legal-eyebrow">Public website</p>
      <h1><?= htmlspecialchars($legalTitle, ENT_QUOTES, 'UTF-8') ?></h1>
      <p><?= htmlspecialchars($legalDescription, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
