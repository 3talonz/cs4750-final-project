<?php
$id = (int)$q['quest_id'];
$joined = (bool)$part;
$complete = $progress && $progress['complete'];
$pid = $part ? (int)$part['participation_id'] : 0;
$avg = $stats['avg_rating'] !== null ? (float)$stats['avg_rating'] : null;
?>
<header class="quest-head">
  <?= roundel($id, $q['difficulty'], 'roundel-xl') ?>
  <div>
    <p class="eyebrow">Quest <span class="mono">#<?= $id ?></span> · by <?= e($q['creator']) ?> · posted <?= fmt_date($q['created_at']) ?></p>
    <h1><?= e($q['title']) ?></h1>
    <div class="line-meta"><?= blaze($q['difficulty']) ?><?= tag_list($tags) ?></div>
  </div>
</header>

<?php if ($q['status'] === 'hidden'): ?>
  <div class="flash flash-info">This quest is hidden by the moderators. It is not on Explore and does not accept new participants.</div>
<?php endif; ?>

<div class="quest-grid">
  <section class="quest-body">
    <p class="lede"><?= nl2br(e($q['description'])) ?></p>

    <div class="route-head">
      <h2>Route</h2>
      <?php if ($joined): ?>
        <div class="route-progress" data-progress>
          <?= meter($progress['done'], $progress['total']) ?>
          <span class="mono"><b data-done><?= $progress['done'] ?></b>/<span data-total><?= $progress['total'] ?></span> · <span data-pct><?= $progress['pct'] ?></span>%</span>
        </div>
      <?php else: ?>
        <span class="mono muted"><?= count($tasks) ?> stops</span>
      <?php endif; ?>
    </div>

    <ol class="route<?= $joined ? ' route-live' : '' ?>" data-participation="<?= $pid ?>" data-has-review="<?= $myReview ? '1' : '0' ?>">
      <?php foreach ($tasks as $t): $done = $joined && !empty($t['completed_at']); ?>
        <li class="stop<?= $done ? ' is-done' : '' ?>">
          <?php if ($joined): ?>
            <button type="button" class="stop-toggle" data-task="<?= (int)$t['task_num'] ?>" aria-pressed="<?= $done ? 'true' : 'false' ?>">
              <span class="stop-dot" aria-hidden="true"></span>
              <span class="stop-text"><?= e($t['task_description']) ?></span>
              <span class="stop-when mono"><?= $done ? fmt_date($t['completed_at']) : 'tap to check off' ?></span>
            </button>
          <?php else: ?>
            <span class="stop-dot" aria-hidden="true"></span>
            <span class="stop-text"><?= e($t['task_description']) ?></span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
    <p class="done-banner" data-done-banner <?= $complete ? '' : 'hidden' ?>>Every stop checked. Quest complete. <a href="#reviews">Leave a review ↓</a></p>
  </section>

  <aside class="quest-side">
    <div class="action-panel">
      <?php if ($mine): ?>
        <p class="panel-title">You created this quest</p>
        <?php if (!$locked): ?>
          <a class="btn btn-primary btn-wide" href="/quest/<?= $id ?>/edit">Edit quest</a>
        <?php else: ?>
          <p class="muted small">Locked for editing: <?= (int)$stats['participant_count'] ?> people have joined.</p>
        <?php endif; ?>
        <form method="post" action="/quest/<?= $id ?>/delete" data-confirm="Delete “<?= e($q['title']) ?>”? Anyone who finished it keeps a read-only copy in their archive. This cannot be undone.">
          <?= csrf_field() ?><button class="btn btn-ghost btn-danger" type="submit">Delete quest</button>
        </form>
      <?php elseif (!$joined): ?>
        <?php if ($q['status'] === 'active'): ?>
          <form method="post" action="/quest/<?= $id ?>/join"><?= csrf_field() ?>
            <button class="btn btn-primary btn-wide" type="submit">Join this quest</button></form>
          <p class="muted small">Adds it to your dashboard with a checklist of <?= count($tasks) ?> stops.</p>
        <?php else: ?>
          <p class="muted">Not accepting new participants.</p>
        <?php endif; ?>
      <?php else: ?>
        <p class="panel-title" data-status><?= $complete ? 'Completed' : 'In progress' ?></p>
        <p class="muted small">Joined <?= fmt_date($part['joined_at']) ?></p>
        <form method="post" action="/quest/<?= $id ?>/leave" data-leave <?= $complete ? 'hidden' : '' ?>
              data-confirm="Leave this quest? Your checked-off stops will be removed.">
          <?= csrf_field() ?><button class="btn btn-ghost btn-danger" type="submit">Leave quest</button>
        </form>
      <?php endif; ?>
    </div>

    <dl class="facts">
      <div><dt>Rating</dt><dd><?= stars($avg, (int)$stats['review_count']) ?></dd></div>
      <div><dt>Joined</dt><dd class="mono"><?= (int)$stats['participant_count'] ?></dd></div>
      <div><dt>Finished</dt><dd class="mono"><?= count($finishers) ?><?= count($finishers) >= 12 ? '+' : '' ?></dd></div>
    </dl>

    <?php if (!$mine): ?>
    <details class="flagger">
      <summary><?= $reportedQuest ? 'Flagged — awaiting a moderator' : 'Flag this quest' ?></summary>
      <?php if (!$reportedQuest): ?>
      <form method="post" action="/report" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="target_type" value="quest">
        <input type="hidden" name="target_id" value="<?= $id ?>">
        <input type="hidden" name="quest_id" value="<?= $id ?>">
        <label>What's wrong?
          <textarea name="reason" maxlength="255" rows="3" required placeholder="Low effort, farmable for rank, closed locations, inappropriate…"></textarea></label>
        <button class="btn btn-ghost" type="submit">Send to moderators</button>
      </form>
      <?php endif; ?>
    </details>
    <?php endif; ?>
  </aside>
</div>

<section class="block" id="reviews">
  <div class="block-head"><h2>Reviews</h2><?= stars($avg, (int)$stats['review_count']) ?></div>

  <?php if ($joined && !$mine): ?>
    <div class="review-form" data-review-form <?= $complete ? '' : 'hidden' ?>>
      <form method="post" action="/quest/<?= $id ?>/review" class="stack">
        <?= csrf_field() ?>
        <fieldset class="star-input">
          <legend><?= $myReview ? 'Your review' : 'Rate this quest' ?></legend>
          <div class="star-row">
          <?php for ($s = 5; $s >= 1; $s--): ?>
            <input type="radio" id="star<?= $s ?>" name="rating" value="<?= $s ?>" <?= ($myReview && (int)$myReview['rating'] === $s) || (!$myReview && $s === 5) ? 'checked' : '' ?>>
            <label for="star<?= $s ?>" title="<?= $s ?> star<?= $s > 1 ? 's' : '' ?>">★</label>
          <?php endfor; ?>
          </div>
        </fieldset>
        <label class="sr" for="rcomment">Comment</label>
        <textarea id="rcomment" name="comment" rows="3" maxlength="1000" placeholder="What stood out? (optional)"><?= e($myReview['comment'] ?? '') ?></textarea>
        <div class="row-actions">
          <button class="btn btn-primary" type="submit"><?= $myReview ? 'Update review' : 'Post review' ?></button>
        </div>
      </form>
      <?php if ($myReview): ?>
        <form method="post" action="/review/<?= (int)$myReview['review_id'] ?>/delete" data-confirm="Delete your review?">
          <?= csrf_field() ?><button class="btn btn-ghost btn-danger" type="submit">Delete my review</button></form>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if (!$reviews): ?>
    <p class="muted">No reviews yet. Finish the quest to write the first one.</p>
  <?php else: ?>
    <ul class="reviews">
      <?php foreach ($reviews as $r): ?>
        <li>
          <div class="review-top"><b><?= e($r['username']) ?></b><?= stars((float)$r['rating']) ?><span class="mono muted"><?= fmt_date($r['created_at']) ?></span></div>
          <?php if ($r['comment'] !== null && $r['comment'] !== ''): ?><p><?= nl2br(e($r['comment'])) ?></p><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<?php if ($finishers): ?>
<section class="block">
  <div class="block-head"><h2>Recent finishers</h2><span class="muted small">Completions are self-reported. Flag anything that looks off.</span></div>
  <ul class="finishers">
    <?php foreach ($finishers as $fn): ?>
      <li>
        <span><?= e($fn['username']) ?></span><span class="mono muted"><?= fmt_date($fn['completed_at']) ?></span>
        <?php if ((int)$fn['user_id'] !== $me['user_id']): ?>
        <details class="flagger flagger-inline">
          <summary>Flag</summary>
          <form method="post" action="/report" class="stack">
            <?= csrf_field() ?>
            <input type="hidden" name="target_type" value="completion">
            <input type="hidden" name="target_id" value="<?= (int)$fn['participation_id'] ?>">
            <input type="hidden" name="quest_id" value="<?= $id ?>">
            <textarea name="reason" maxlength="255" rows="2" required placeholder="Why does this completion look suspicious?"></textarea>
            <button class="btn btn-ghost" type="submit">Flag completion</button>
          </form>
        </details>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
