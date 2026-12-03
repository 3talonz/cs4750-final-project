<header class="quest-head">
  <span class="roundel roundel-xl roundel-archived" aria-hidden="true">A<?= (int)$a['archive_id'] ?></span>
  <div>
    <p class="eyebrow">Archived quest · original #<?= (int)$a['original_quest_id'] ?> · read-only</p>
    <h1><?= e($a['title']) ?></h1>
    <div class="line-meta"><?= blaze($a['difficulty']) ?><?= tag_list($tags) ?></div>
  </div>
</header>
<div class="flash flash-info">The creator deleted this quest. This snapshot was saved so your completion still counts toward your rank. It can't be joined or edited.</div>
<div class="quest-grid">
  <section class="quest-body">
    <p class="lede"><?= nl2br(e($a['description'])) ?></p>
    <div class="route-head"><h2>Route</h2><span class="mono muted"><?= count($tasks) ?> stops</span></div>
    <ol class="route route-archived">
      <?php foreach ($tasks as $t): ?>
        <li class="stop is-done"><span class="stop-dot" aria-hidden="true"></span><span class="stop-text"><?= e($t['task_description']) ?></span></li>
      <?php endforeach; ?>
    </ol>
  </section>
  <aside class="quest-side">
    <dl class="facts">
      <?php if ($a['completed_at']): ?><div><dt>You finished</dt><dd class="mono"><?= fmt_date($a['completed_at']) ?></dd></div><?php endif; ?>
      <div><dt>Finishers kept</dt><dd class="mono"><?= $finisherCount ?></dd></div>
    </dl>
    <a class="btn btn-ghost" href="/dashboard#completed">← Back to dashboard</a>
  </aside>
</div>
