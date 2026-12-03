<div class="dash">
  <section class="dash-main">
    <header class="page-head">
      <p class="eyebrow">Dashboard</p>
      <h1>Your lines in progress</h1>
    </header>

    <?php if (!$active): ?>
      <div class="empty">
        <p>You're not on any quests right now.</p>
        <a class="btn btn-primary" href="/explore">Find a quest</a>
      </div>
    <?php else: ?>
      <ul class="lines">
        <?php foreach ($active as $a): $done = (int)$a['completed_tasks']; $tot = (int)$a['total_tasks']; ?>
        <li class="line-row">
          <?= roundel((int)$a['quest_id'], $a['difficulty']) ?>
          <div class="line-main">
            <a class="line-title" href="/quest/<?= (int)$a['quest_id'] ?>"><?= e($a['title']) ?></a>
            <div class="line-meta"><?= blaze($a['difficulty']) ?><span class="mono muted">joined <?= fmt_date($a['joined_at']) ?></span>
              <?php if ($a['status'] === 'hidden'): ?><span class="note-hidden">hidden by moderators</span><?php endif; ?></div>
            <div class="line-progress"><?= meter($done, $tot) ?><span class="mono"><?= $done ?>/<?= $tot ?> stops</span></div>
          </div>
          <a class="btn btn-ghost" href="/quest/<?= (int)$a['quest_id'] ?>">Continue →</a>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <section class="block" id="completed">
      <div class="block-head">
        <h2>Completed</h2>
        <form class="inline-filters" method="get" action="/dashboard#completed" data-autosubmit>
          <label class="sr" for="c-sort">Sort completed quests</label>
          <select id="c-sort" name="sort">
            <?php foreach (['recent' => 'Most recent', 'oldest' => 'Oldest first', 'easiest' => 'Easiest first', 'hardest' => 'Hardest first', 'title' => 'Title A–Z'] as $k => $v): ?>
              <option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
          <label class="sr" for="c-tag">Filter by tag</label>
          <select id="c-tag" name="tag">
            <option value="">All tags</option>
            <?php foreach ($tags as $t): ?>
              <option value="<?= e($t['name']) ?>" <?= $tagFilter === $t['name'] ? 'selected' : '' ?>>#<?= e($t['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <noscript><button class="btn btn-ghost" type="submit">Apply</button></noscript>
        </form>
      </div>
      <?php if (!$completed): ?>
        <p class="muted">Nothing here<?= $tagFilter !== '' ? ' with #' . e($tagFilter) : ' yet' ?>.</p>
      <?php else: ?>
      <table class="table">
        <thead><tr><th>Quest</th><th>Difficulty</th><th>Finished</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($completed as $c): ?>
          <tr>
            <td>
              <?php if ($c['source'] === 'live'): ?>
                <a href="/quest/<?= (int)$c['ref_id'] ?>"><?= e($c['title']) ?></a>
              <?php else: ?>
                <a href="/archive/<?= (int)$c['ref_id'] ?>"><?= e($c['title']) ?></a>
              <?php endif; ?>
            </td>
            <td><?= blaze($c['difficulty']) ?></td>
            <td class="mono"><?= fmt_date($c['completed_at']) ?></td>
            <td class="right"><?php if ($c['source'] === 'archived'): ?><span class="archived-mark" title="The creator deleted this quest; your completion is kept in your archive.">archived</span><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </section>
  </section>

  <aside class="dash-side">
    <div class="rank-plate rank-<?= strtolower($rank['name']) ?>">
      <p class="rank-label"><span class="lock" aria-hidden="true">●</span> Private · only you see this</p>
      <p class="rank-name" data-rank-name><?= e($rank['name']) ?></p>
      <p class="rank-count"><b data-rank-count><?= $rank['count'] ?></b> quest<?= $rank['count'] === 1 ? '' : 's' ?> completed</p>
      <?php if ($rank['next']): ?>
        <span class="meter meter-dark"><span class="meter-fill" style="width:<?= $rank['pct'] ?>%"></span></span>
        <p class="rank-next"><?= $rank['to_next'] ?> more to <?= e($rank['next']) ?></p>
      <?php else: ?>
        <p class="rank-next">Top tier reached.</p>
      <?php endif; ?>
    </div>
    <dl class="facts">
      <div><dt>On the go</dt><dd class="mono"><?= count($active) ?></dd></div>
      <div><dt>Created</dt><dd class="mono"><a href="/mine"><?= $createdCount ?></a></dd></div>
      <div><dt>Reviews written</dt><dd class="mono"><?= $reviewCount ?></dd></div>
    </dl>
    <p class="side-links">Download your history:
      <a href="/export?format=csv">CSV</a> · <a href="/export?format=json">JSON</a></p>
  </aside>
</div>
