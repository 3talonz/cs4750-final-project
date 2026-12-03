<?php ob_start(); ?>
<h1 class="auth-title">Sign in</h1>
<p class="muted">Use your username or @virginia.edu email.</p>
<form method="post" action="/login" class="stack">
  <?= csrf_field() ?>
  <label>Username or email
    <input name="login" autocomplete="username" required value="<?= e($_SESSION['old_login'] ?? '') ?>" autofocus>
  </label>
  <label>Password
    <input type="password" name="password" autocomplete="current-password" required>
  </label>
  <button class="btn btn-primary btn-wide" type="submit">Sign in</button>
</form>
<p class="auth-switch">New here? <a href="/register">Create an account</a></p>
<?php $formHtml = ob_get_clean(); require APP_ROOT . '/views/auth_shell.php';
