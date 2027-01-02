<?php
$loginBase = $loginBase ?? '';
$superLogin = $loginBase === '' && ($_GET['super_admin'] ?? '') === '1';
?>
<div class="login-modal" id="loginModal" aria-hidden="true">
  <div class="login-modal-overlay" id="loginOverlay"></div>
  <div class="login-modal-card" role="dialog" aria-modal="true" aria-labelledby="loginTitle" aria-describedby="loginHint">
    <div class="login-landscape">
      <div class="modal-logo">
        <img src="<?= $loginBase ?>src/images/logo.png" width="44" height="44" alt="">
        <div>
          <strong>Southern Leyte</strong>
          <span>Soil Information System</span>
        </div>
      </div>
      <button type="button" class="modal-close" id="closeLogin" aria-label="Close sign in">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
      </button>
    </div>
    <div class="login-form-wrapper">
      <h2 id="loginTitle"><?= $superLogin ? 'Super Admin sign in' : 'Sign in' ?></h2>
      <p id="loginHint">Use your authorized SBCIS account to continue.</p>
      <form action="<?= $loginBase ?>app/Controllers/login_process.php" method="post" class="login-form">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
          <label for="email">Email address</label>
          <div class="input-wrapper">
            <i class="fa-regular fa-envelope" aria-hidden="true"></i>
            <input type="email" id="email" name="email" placeholder="you@example.com" autocomplete="username" autocapitalize="none" spellcheck="false" required>
          </div>
        </div>
        <div class="form-group">
          <div class="label-row">
            <label for="password">Password</label>
            <a href="<?= $loginBase ?>views/forgot_password.php" class="forgot-link" id="forgotPassword">Forgot password?</a>
          </div>
          <div class="input-wrapper">
            <i class="fa-solid fa-lock" aria-hidden="true"></i>
            <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
            <button type="button" class="password-toggle" id="passwordToggle" aria-label="Show password" aria-controls="password">
              <i class="fa-regular fa-eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="login-submit">
          <span>Sign in</span>
          <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </button>
      </form>
      <p class="login-session"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> You’ll be signed out after inactivity.</p>
      <p class="login-legal-links">Read the <a href="<?= $loginBase ?>views/terms.php#administrators">Administrator Terms</a> and <a href="<?= $loginBase ?>views/privacy.php#administrators">Privacy Policy</a>.</p>
    </div>
  </div>
</div>
