<header class="page-head">
  <p class="eyebrow">Explore</p>
  <h1>Every open quest on Grounds</h1>
</header>
<div class="explore">
  <form class="filters" method="get" action="/explore" id="explore-form" role="search">
    <label class="field-label" for="kw">Search</label>
    <input id="kw" name="q" type="search" placeholder="library, sunrise, Corner…" value="<?= e($f['q']) ?>" autocomplete="off">

    <fieldset>
      <legend class="field-label">Difficulty</legend>
      <div class="seg">
        <?php foreach (['' => 'Any', 'easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $k => $v): ?>
          <label class="seg-opt"><input type="radio" name="difficulty" value="<?= $k ?>" <?= $f['difficulty'] === $k ? 'checked' : '' ?>>
            <span><?= $k ? blaze($k, false) : '' ?><?= $v ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <fieldset>
      <legend class="field-label">Tags <span class="muted">(any of)</span></legend>
      <div class="tag-picker">
        <?php foreach ($allTags as $t): if (!(int)$t['uses']) continue; ?>
          <label class="tag-opt"><input type="checkbox" name="tags[]" value="<?= (int)$t['tag_id'] ?>" <?= in_array((int)$t['tag_id'], $f['tags'], true) ? 'checked' : '' ?>><span>#<?= e($t['name']) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <label class="field-label" for="sort">Sort by</label>
    <select id="sort" name="sort">
      <?php foreach (['newest' => 'Newest', 'rating' => 'Highest rated', 'popular' => 'Most popular', 'easiest' => 'Easiest first', 'hardest' => 'Hardest first', 'title' => 'Title A–Z'] as $k => $v): ?>
        <option value="<?= $k ?>" <?= $f['sort'] === $k ? 'selected' : '' ?>><?= $v ?></option>
      <?php endforeach; ?>
    </select>

    <label class="check"><input type="checkbox" name="hide_joined" value="1" <?= $f['hide_joined'] ? 'checked' : '' ?>> Hide quests I've joined or made</label>
    <div class="filter-actions">
      <noscript><button class="btn btn-primary" type="submit">Apply</button></noscript>
      <a class="btn btn-ghost" href="/explore">Reset filters</a>
    </div>
  </form>

  <section class="results" id="results" aria-live="polite">
    <?php require APP_ROOT . '/views/explore_results.php'; ?>
  </section>
</div>
