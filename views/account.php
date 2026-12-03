<header class="page-head">
  <p class="eyebrow">Account</p>
  <h1><?= e($u['username']) ?></h1>
  <p class="muted">Member since <?= fmt_date($u['created_at']) ?></p>
</header>
<div class="form-cols">
  <form method="post" action="/account" class="stack panel">
    <?= csrf_field() ?>
    <h2>Profile</h2>
    <label>Username <input name="username" required minlength="3" maxlength="30" value="<?= e($u['username']) ?>"></label>
    <label>UVA email <input type="email" name="email" required value="<?= e($u['email']) ?>"></label>
    <div><button class="btn btn-primary" type="submit">Save profile</button></div>
  </form>
  <form method="post" action="/account/password" class="stack panel">
    <?= csrf_field() ?>
    <h2>Password</h2>
    <label>Current password <input type="password" name="current" autocomplete="current-password" required></label>
    <label>New password <input type="password" name="new" autocomplete="new-password" required minlength="8"></label>
    <div><button class="btn btn-primary" type="submit">Change password</button></div>
  </form>
</div>
<section class="block">
  <h2>Your data</h2>
  <p>Download every quest you've joined, finished or had archived, with your ratings.
    <a href="/export?format=csv">Export CSV</a> · <a href="/export?format=json">Export JSON</a></p>
</section>
