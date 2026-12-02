<?php
declare(strict_types=1);

pageStart($study['title']);
?>
<div><a class="button" href="<?= h(url('index.php', $filters)) ?>">← Back to results</a></div>
<section class="hero">
    <div class="detail-cover"><?= $study['cover_url'] !== '' ? '<img class="book-cover" src="' . h($study['cover_url']) . '" alt="Cover of ' . h($study['title']) . '">' : bookCover($study) ?></div>
    <div class="detail-heading">
    <h1><?= h($study['title']) ?></h1>
    <p><?= h($study['authors']) ?></p>
    <p class="muted"><?= $study['record_kind'] === 'book' ? h(implode(' · ', array_filter([$study['publisher'], $study['publication_year'], $study['isbn'] ? 'ISBN ' . $study['isbn'] : '']))) : h($study['program'] . ' · ' . academicYear((int) $study['academic_year']) . ' · ' . $study['study_type']) ?></p>
    <?php if ($student): ?>
        <form method="post" action="account.php" class="save-form"><?php studentForm('saved-toggle'); ?><input type="hidden" name="study_id" value="<?= h($studyId) ?>">
            <button class="button <?= $saved ? 'saved' : '' ?>" type="submit" aria-pressed="<?= $saved ? 'true' : 'false' ?>"><?= $saved ? '♥ Saved' : '♡ Save title' ?></button>
        </form>
    <?php else: ?><a class="button" href="account.php">Sign in to save</a><?php endif; ?>
    </div>
</section>
<div class="split">
    <section class="panel stack">
        <h2><?= $study['record_kind'] === 'book' ? 'About this book' : 'Study details' ?></h2>
        <?php if ($study['adviser'] !== ''): ?><p><strong>Adviser</strong> <?= h($study['adviser']) ?></p><?php endif; ?>
        <?php if ($study['summary'] !== ''): ?><p class="summary"><?= h($study['summary']) ?></p><?php endif; ?>
        <?php if ($tags): ?>
            <ul class="tags" aria-label="Subjects">
                <?php foreach ($tags as $tag): ?>
                    <li><a href="<?= h(url('index.php', ['tag' => $tag['id']])) ?>"><?= h($tag['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if ($study['adviser'] === '' && $study['summary'] === '' && !$tags): ?>
            <p class="muted">No additional catalog details recorded.</p>
        <?php endif; ?>
    </section>
    <section class="panel stack">
        <h2>Find a physical copy</h2>
        <?php if ($selected): ?>
            <form method="get" class="stack" data-copy-picker>
                <?php foreach (['id' => $studyId, ...$filters] as $name => $value): ?>
                    <?php if ($value !== '' && $value !== null): ?>
                        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>">
                    <?php endif; ?>
                <?php endforeach; ?>
                <label>Physical copy
                    <select name="copy">
                        <?php foreach ($copies as $copy): ?>
                            <option value="<?= h($copy['id']) ?>" <?= $copy['id'] === $selected['id'] ? 'selected' : '' ?>><?= h($copy['copy_code']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div><button type="submit">Show shelf</button></div>
            </form>
        <?php endif; ?>
        <div id="copy-location" class="stack" aria-live="polite"><?php drawLocator($selected, $layout); ?></div>
        <?php if (count($copies) > 1): ?>
            <?php foreach ($copies as $copy): ?>
                <template id="copy-location-<?= h($copy['id']) ?>"><?php drawLocator($copy, $layout); ?></template>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>
<?php pageEnd(); ?>
