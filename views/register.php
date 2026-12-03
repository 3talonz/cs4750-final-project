<?php $old = $_SESSION['old_reg'] ?? ['username' => '', 'email' => '']; unset($_SESSION['old_reg']); ob_start(); ?>
<h1 class="auth-title">Create account</h1>
<p class="muted">SideQuest is for UVA students. Your rank stays private.</p>
<form method="post" action="/register" class="stack">
  <?= csrf_field() ?>
  <label>Username
    <input name="username" autocomplete="username" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_]{3,30}" value="<?= e($old['username']) ?>">
    <small>3–30 letters, numbers or underscores.</small>
  </label>
  <label>UVA email
    <input type="email" name="email" autocomplete="email" required placeholder="mst3k@virginia.edu" value="<?= e($old['email']) ?>">
  </label>
  <label>Password
    <input type="password" name="password" autocomplete="new-password" required minlength="8">
  </label>
  <label>Confirm password
    <input type="password" name="confirm" autocomplete="new-password" required minlength="8">
  </label>
  <button class="btn btn-primary btn-wide" type="submit">Create account</button>
</form>
<p class="auth-switch">Already have an account? <a href="/login">Sign in</a></p>
<?php $formHtml = ob_get_clean(); require APP_ROOT . '/views/auth_shell.php';
