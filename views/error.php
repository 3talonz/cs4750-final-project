<div class="empty empty-error">
  <p class="eyebrow">Error</p>
  <h1><?= e($title ?? 'Error') ?></h1>
  <p><?= e($message ?? '') ?></p>
  <a class="btn btn-primary" href="<?= current_user() ? '/dashboard' : '/login' ?>">Back to <?= current_user() ? 'dashboard' : 'sign in' ?></a>
</div>
