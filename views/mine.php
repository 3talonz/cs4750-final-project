<header class="page-head page-head-row">
  <div>
    <p class="eyebrow">My quests</p>
    <h1>Routes you've drawn</h1>
  </div>
  <a class="btn btn-primary" href="/quest/new">+ New quest</a>
</header>

<?php if (!$rows): ?>
  <div class="empty"><p>You haven't created a quest yet. Think of something worth doing around Grounds.</p>
    <a class="btn btn-primary" href="/quest/new">Create your first quest</a></div>
<?php else: ?>
<table class="table">
  <thead><tr><th></th><th>Quest</th><th>Difficulty</th><th class="num">Stops</th><th class="num">Joined</th><th>Rating</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $id = (int)$r['quest_id']; $locked = (int)$r['participant_count'] > 0; ?>
    <tr>
      <td><?= roundel($id, $r['difficulty'], 'roundel-sm') ?></td>
      <td><a href="/quest/<?= $id ?>"><b><?= e($r['title']) ?></b></a><br><?= tag_list($tags[$id] ?? []) ?></td>
      <td><?= blaze($r['difficulty']) ?></td>
      <td class="num mono"><?= (int)$r['task_count'] ?></td>
      <td class="num mono"><?= (int)$r['participant_count'] ?></td>
      <td><?= $r['avg_rating'] !== null ? stars((float)$r['avg_rating']) : '<span class="muted">—</span>' ?></td>
      <td><?= $r['status'] === 'hidden' ? '<span class="note-hidden">hidden</span>' : '<span class="mono muted">active</span>' ?></td>
      <td class="right nowrap">
        <?php if (!$locked): ?><a class="btn btn-ghost btn-sm" href="/quest/<?= $id ?>/edit">Edit</a>
        <?php else: ?><span class="muted small" title="Someone has joined, so the route is locked">locked</span><?php endif; ?>
        <form method="post" action="/quest/<?= $id ?>/delete" class="inline" data-confirm="Delete “<?= e($r['title']) ?>”? Finishers keep an archived copy. This cannot be undone.">
          <?= csrf_field() ?><button class="btn btn-ghost btn-sm btn-danger" type="submit">Delete</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
