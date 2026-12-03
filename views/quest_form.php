<?php $action = $mode === 'edit' ? '/quest/' . (int)$q['quest_id'] . '/edit' : '/quest/new'; ?>
<header class="page-head">
  <p class="eyebrow"><?= $mode === 'edit' ? 'Edit quest #' . (int)$q['quest_id'] : 'New quest' ?></p>
  <h1><?= $mode === 'edit' ? e($d['title']) : 'Draw a new route' ?></h1>
  <?php if ($mode === 'edit'): ?><p class="muted">You can edit until the first person joins. After that the route is locked.</p><?php endif; ?>
</header>

<form method="post" action="<?= $action ?>" class="quest-form" id="quest-form">
  <?= csrf_field() ?>
  <div class="form-cols">
    <div class="stack">
      <label>Title
        <input name="title" required minlength="3" maxlength="100" value="<?= e($d['title']) ?>" placeholder="Tour the Stacks">
      </label>
      <label>Description
        <textarea name="description" required minlength="10" maxlength="4000" rows="5" placeholder="What is this quest and why is it worth doing?"><?= e($d['description']) ?></textarea>
      </label>

      <fieldset>
        <legend class="field-label">Stops <span class="muted">(in order)</span></legend>
        <ol class="task-editor" data-task-editor>
          <?php foreach ($d['tasks'] ?: [''] as $i => $t): ?>
          <li class="task-row">
            <span class="stop-dot" aria-hidden="true"></span>
            <input name="tasks[]" maxlength="255" value="<?= e($t) ?>" placeholder="<?= $i === 0 ? 'Visit Alderman Library' : 'Next stop' ?>" aria-label="Stop <?= $i + 1 ?>">
            <span class="task-tools">
              <button type="button" class="icon-btn" data-move="up" aria-label="Move up">↑</button>
              <button type="button" class="icon-btn" data-move="down" aria-label="Move down">↓</button>
              <button type="button" class="icon-btn" data-remove aria-label="Remove stop">✕</button>
            </span>
          </li>
          <?php endforeach; ?>
        </ol>
        <button type="button" class="btn btn-ghost" data-add-task>+ Add a stop</button>
      </fieldset>
    </div>

    <div class="stack">
      <fieldset>
        <legend class="field-label">Difficulty</legend>
        <div class="seg seg-col">
          <?php foreach (DIFFICULTIES as $df): ?>
            <label class="seg-opt"><input type="radio" name="difficulty" value="<?= $df ?>" <?= $d['difficulty'] === $df ? 'checked' : '' ?> required>
              <span><?= blaze($df) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <fieldset>
        <legend class="field-label">Tags <span class="muted">(up to 5)</span></legend>
        <div class="tag-picker">
          <?php foreach ($allTags as $t): ?>
            <label class="tag-opt"><input type="checkbox" name="tags[]" value="<?= (int)$t['tag_id'] ?>" <?= in_array((int)$t['tag_id'], $d['tags'], true) ? 'checked' : '' ?>><span>#<?= e($t['name']) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    </div>
  </div>
  <div class="form-actions">
    <button class="btn btn-primary" type="submit"><?= $mode === 'edit' ? 'Save changes' : 'Publish quest' ?></button>
    <a class="btn btn-ghost" href="<?= $mode === 'edit' ? '/quest/' . (int)$q['quest_id'] : '/mine' ?>">Cancel</a>
  </div>
</form>
