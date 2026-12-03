<?php /** Shared full-page shell for sign-in / sign-up. Expects $title, $formHtml. */ ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · UVA SideQuest</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=JetBrains+Mono:wght@500;700&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/style.css?v=5">
</head>
<body class="auth">
  <section class="auth-map" aria-hidden="true">
    <div class="auth-brand">
      <span class="brand-dot"></span><span class="brand-word">SideQuest</span><span class="brand-sub">UVA</span>
    </div>
    <svg class="routemap" viewBox="0 0 520 520" fill="none">
      <path d="M40 430 H190 Q220 430 220 400 V250 Q220 220 250 220 H470" stroke="#E57200" stroke-width="10" stroke-linecap="round"/>
      <path d="M90 90 V180 Q90 210 120 210 H200 Q220 210 220 230" stroke="#FFFFFF" stroke-opacity=".9" stroke-width="10" stroke-linecap="round"/>
      <path d="M220 330 H330 Q360 330 360 360 V470" stroke="#7FA6E8" stroke-width="10" stroke-linecap="round"/>
      <g fill="#232D4B" stroke="#FFFFFF" stroke-width="5">
        <circle cx="40" cy="430" r="11"/><circle cx="130" cy="430" r="11"/><circle cx="220" cy="330" r="13"/>
        <circle cx="220" cy="250" r="11"/><circle cx="340" cy="220" r="11"/><circle cx="470" cy="220" r="11"/>
        <circle cx="90" cy="90" r="11"/><circle cx="150" cy="210" r="11"/><circle cx="360" cy="400" r="11"/><circle cx="360" cy="470" r="11"/>
      </g>
      <g font-family="JetBrains Mono, monospace" font-size="14" fill="#C9D1E3">
        <text x="22" y="462">O-Hill</text><text x="100" y="462">Alderman</text><text x="146" y="336">Rotunda</text>
        <text x="122" y="262">The Lawn</text><text x="314" y="203">Corner</text><text x="430" y="203">Downtown</text>
        <text x="106" y="95">Carter Mtn</text><text x="98" y="196">Scott Stadium</text>
        <text x="378" y="405">Rice Hall</text><text x="378" y="475">JPJ</text>
      </g>
    </svg>
    <p class="auth-tag">Turn Grounds into a route map.<br>Pick a quest, ride every stop, check it off.</p>
  </section>
  <section class="auth-panel">
    <?php foreach (take_flashes() as [$type, $msg]): ?>
      <div class="flash flash-<?= e($type) ?>" role="status"><?= e($msg) ?></div>
    <?php endforeach; ?>
    <?= $formHtml ?>
  </section>
</body>
</html>
