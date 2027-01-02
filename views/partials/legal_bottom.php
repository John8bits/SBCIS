  </main>
  <?php require __DIR__ . '/public_footer.php'; ?>
  <?php require __DIR__ . '/public_search_dialog.php'; ?>
  <?php $loginBase = '../'; require __DIR__ . '/login_dialog.php'; ?>
  <script src="../src/js/modal-origin.js?v=<?= filemtime(__DIR__ . '/../../src/js/modal-origin.js') ?>"></script>
  <script src="../src/js/login-modal.js?v=<?= filemtime(__DIR__ . '/../../src/js/login-modal.js') ?>"></script>
  <script src="../src/js/script.js?v=<?= filemtime(__DIR__ . '/../../src/js/script.js') ?>"></script>
</body>
</html>
