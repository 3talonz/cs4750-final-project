<?php
$shown = count($res['rows']);
$qs = $_GET; unset($qs['partial']);
?>
<p class="result-count mono"><?= $res['total'] ?> quest<?= $res['total'] === 1 ? '' : 's' ?><?= $f['q'] !== '' ? ' matching “' . e($f['q']) . '”' : '' ?></p>
<?php if (!$res['rows']): ?>
  <div class="empty"><p>No quests match those filters. Try fewer tags, or <a href="/quest/new">make the quest yourself</a>.</p></div>
<?php else: ?>
<ul class="lines">
  <?php foreach ($res['rows'] as $r): $id = (int)$r['quest_id']; ?>
  <li class="line-row">
    <?= roundel($id, $r['difficulty']) ?>
    <div class="line-main">
      <a class="line-title" href="/quest/<?= $id ?>"><?= e($r['title']) ?></a>
      <p class="line-desc"><?= e(mb_strimwidth($r['description'], 0, 150, '…')) ?></p>
      <div class="line-meta">
        <?= blaze($r['difficulty']) ?>
        <span class="mono muted"><?= (int)$r['task_count'] ?> stops</span>
        <span class="muted">by <?= e($r['creator']) ?></span>
        <?= tag_list($res['tags'][$id] ?? []) ?>
      </div>
    </div>
    <div class="line-stats">
      <?= stars((int)$r['review_count'] ? (float)$r['avg_rating'] : null, (int)$r['review_count']) ?>
      <span class="mono muted"><?= (int)$r['participant_count'] ?> joined</span>
      <?php if ($r['my_pid']): ?><span class="on-it">You're on this</span>
      <?php elseif ((int)$r['user_id'] === uid()): ?><span class="on-it">Your quest</span><?php endif; ?>
    </div>
  </li>
  <?php endforeach; ?>
</ul>
<?php if ($shown < $res['total']): $qs['page'] = $page + 1; ?>
  <div class="more"><a class="btn btn-ghost" data-load-more href="/explore?<?= e(http_build_query($qs)) ?>">Show more (<?= $res['total'] - $shown ?> left)</a></div>
<?php endif; ?>
<?php endif; ?>
