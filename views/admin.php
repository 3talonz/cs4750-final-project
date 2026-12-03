<header class="page-head page-head-row">
  <div>
    <p class="eyebrow">Moderation</p>
    <h1>Flag queue <span class="count-badge mono"><?= count($pending) ?></span></h1>
  </div>
  <p class="mono muted small"><?= (int)$counts['users'] ?> users · <?= (int)$counts['quests'] ?> quests · <?= (int)$counts['participations'] ?> joins · <?= (int)$counts['archives'] ?> archives</p>
</header>

<?php if (!$pending): ?>
  <div class="empty"><p>Queue is clear. Nothing waiting for a moderator.</p></div>
<?php else: ?>
<ul class="queue">
  <?php foreach ($pending as $r): ?>
  <li class="queue-item">
    <div class="queue-kind kind-<?= e(str_replace(' ', '-', $r['target_type'])) ?>"><?= e($r['target_type']) ?></div>
    <div class="queue-main">
      <p class="queue-reason">“<?= e($r['reason']) ?>”</p>
      <p class="muted small">Report <span class="mono">#<?= (int)$r['report_id'] ?></span> by <?= e($r['reporter']) ?> · <?= fmt_date($r['created_at']) ?></p>
      <?php if ($r['quest_id']): ?>
        <p class="queue-target">
          <?php if ($r['target_type'] === 'completion'): ?>
            <b><?= e($r['completer']) ?></b>’s completion of
          <?php endif; ?>
          <a href="/quest/<?= (int)$r['quest_id'] ?>"><?= e($r['quest_title']) ?></a>
          <?php if ($r['quest_status'] === 'hidden'): ?><span class="note-hidden">hidden</span><?php endif; ?>
        </p>
        <?php if ($r['target_type'] === 'completion'): ?>
          <p class="mono small">joined <?= e($r['joined_at']) ?> → last stop <?= e($r['progress']['last_done'] ?? '—') ?> · <?= $r['progress']['done'] ?>/<?= $r['progress']['total'] ?> stops</p>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <form method="post" action="/admin/report/<?= (int)$r['report_id'] ?>" class="queue-actions">
      <?= csrf_field() ?>
      <?php if ($r['target_type'] === 'quest'): ?>
        <button class="btn btn-ghost btn-sm" name="action" value="dismiss">Dismiss</button>
        <button class="btn btn-ghost btn-sm" name="action" value="hide">Hide quest</button>
        <button class="btn btn-ghost btn-sm btn-danger" name="action" value="delete" data-confirm="Delete this quest for everyone? Finishers keep an archived copy.">Delete quest</button>
      <?php elseif ($r['target_type'] === 'completion'): ?>
        <button class="btn btn-ghost btn-sm" name="action" value="dismiss">Completion stands</button>
        <button class="btn btn-ghost btn-sm btn-danger" name="action" value="reject" data-confirm="Reject this completion? All its stops are reset and its review is removed.">Reject completion</button>
      <?php else: ?>
        <button class="btn btn-ghost btn-sm" name="action" value="dismiss">Close</button>
      <?php endif; ?>
    </form>
  </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>

<div class="admin-grid">
  <section class="block">
    <h2>Hidden quests</h2>
    <?php if (!$hidden): ?><p class="muted">None.</p><?php else: ?>
    <table class="table">
      <tbody>
      <?php foreach ($hidden as $h): ?>
        <tr><td><a href="/quest/<?= (int)$h['quest_id'] ?>"><?= e($h['title']) ?></a><br><span class="muted small">by <?= e($h['creator']) ?></span></td>
          <td class="right"><form method="post" action="/admin/quest/<?= (int)$h['quest_id'] ?>/status"><?= csrf_field() ?>
            <input type="hidden" name="status" value="active"><button class="btn btn-ghost btn-sm">Restore</button></form></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>

  <section class="block" id="tags">
    <h2>Tag vocabulary</h2>
    <form method="post" action="/admin/tags" class="inline-add"><?= csrf_field() ?>
      <label class="sr" for="newtag">New tag</label>
      <input id="newtag" name="name" placeholder="new tag" maxlength="30" required>
      <button class="btn btn-primary btn-sm">Add tag</button></form>
    <table class="table table-tight">
      <tbody>
      <?php foreach ($tags as $t): ?>
        <tr>
          <td>
            <form method="post" action="/admin/tags/<?= (int)$t['tag_id'] ?>" class="inline-rename"><?= csrf_field() ?>
              <label class="sr" for="tag<?= (int)$t['tag_id'] ?>">Rename tag</label>
              <span class="hash">#</span><input id="tag<?= (int)$t['tag_id'] ?>" name="name" value="<?= e($t['name']) ?>" maxlength="30">
              <button class="btn btn-ghost btn-sm">Rename</button></form>
          </td>
          <td class="num mono muted"><?= (int)$t['uses'] ?> quests</td>
          <td class="right"><form method="post" action="/admin/tags/<?= (int)$t['tag_id'] ?>/delete" data-confirm="Delete tag #<?= e($t['name']) ?>?"><?= csrf_field() ?>
            <button class="btn btn-ghost btn-sm btn-danger" <?= (int)$t['uses'] ? 'disabled title="In use"' : '' ?>>Delete</button></form></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</div>

<section class="block">
  <h2>Recently resolved</h2>
  <table class="table">
    <thead><tr><th>#</th><th>Flag</th><th>Action</th><th>Moderator</th><th>When</th></tr></thead>
    <tbody>
    <?php foreach ($resolved as $r): ?>
      <tr><td class="mono"><?= (int)$r['report_id'] ?></td><td><?= e($r['reason']) ?><br><span class="muted small">from <?= e($r['reporter']) ?></span></td>
        <td><?= e($r['action_taken']) ?></td><td><?= e($r['admin_name']) ?></td><td class="mono"><?= fmt_date($r['resolved_at']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
