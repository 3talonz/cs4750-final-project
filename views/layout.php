<?php /** @var string $content */ $tab = $tab ?? ''; ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($title ?? 'SideQuest') ?> · UVA SideQuest</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=JetBrains+Mono:wght@500;700&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/style.css?v=5">
  <script src="/assets/app.js?v=4" defer></script>
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="/dashboard" aria-label="SideQuest home">
      <span class="brand-dot" aria-hidden="true"></span>
      <span class="brand-word">SideQuest</span>
      <span class="brand-sub">UVA</span>
    </a>
    <?php if ($me): ?>
    <nav class="tabs" aria-label="Main">
      <a href="/dashboard" class="<?= $tab === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
      <a href="/explore" class="<?= $tab === 'explore' ? 'active' : '' ?>">Explore</a>
      <a href="/mine" class="<?= $tab === 'mine' ? 'active' : '' ?>">My quests</a>
      <?php if ($me['is_admin']): ?>
      <a href="/admin" class="<?= $tab === 'admin' ? 'active' : '' ?>">Moderation</a>
      <?php endif; ?>
    </nav>
    <details class="account-menu">
      <summary><span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($me['username'], 0, 1))) ?></span><span class="account-name"><?= e($me['username']) ?></span></summary>
      <div class="menu">
        <a href="/account">Account settings</a>
        <a href="/export?format=csv">Export history (CSV)</a>
        <a href="/export?format=json">Export history (JSON)</a>
        <form method="post" action="/logout"><?= csrf_field() ?><button type="submit">Sign out</button></form>
      </div>
    </details>
    <?php endif; ?>
  </div>
</header>

<main class="page">
  <?php foreach (take_flashes() as [$type, $msg]): ?>
    <div class="flash flash-<?= e($type) ?>" role="status"><?= e($msg) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>

<footer class="foot">
  <span>UVA SideQuest · CS 4750 Fall 2026</span>
  <span class="mono">Le · Fenaish · Amponsah · Saxena</span>
</footer>
</body>
</html>
