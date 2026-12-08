<?php
declare(strict_types=1);

pageStart($study['title']);

$isBook = ($study['record_kind'] ?? 'study') === 'book';
$copyCount = count($copies);
?>
<div class="detail-topbar">
    <a class="btn btn-subtle btn-sm" href="<?= h(url('catalog.php', $filters)) ?>">← Back to results</a>
    <span class="badge <?= $copyCount > 0 ? 'badge-success' : 'badge-warning' ?>">
        <?= $copyCount > 0 ? h($copyCount) . ' physical ' . ($copyCount === 1 ? 'copy' : 'copies') : 'No physical copies listed' ?>
    </span>
</div>

<section class="hero study-detail-hero">
    <div class="detail-cover">
        <?= $study['cover_url'] !== '' ? '<img class="book-cover" src="' . h($study['cover_url']) . '" alt="Cover of ' . h($study['title']) . '">' : bookCover($study) ?>
    </div>
    <div class="detail-heading">
        <div class="study-card-pills">
            <?php if ($isBook): ?>
                <span class="badge badge-info">Book</span>
                <?php if (!empty($study['publication_year'])): ?>
                    <span class="badge"><?= h($study['publication_year']) ?></span>
                <?php endif; ?>
            <?php else: ?>
                <span class="badge <?= ($study['study_type'] ?? '') === 'Thesis' ? 'badge-info' : 'badge-warning' ?>">
                    <?= h($study['study_type']) ?>
                </span>
                <?php if (!empty($study['academic_year'])): ?>
                    <span class="badge"><?= h(academicYear((int) $study['academic_year'])) ?></span>
                <?php endif; ?>
                <?php if (!empty($study['program'])): ?>
                    <span class="badge"><?= h($study['program']) ?></span>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <h1><?= h($study['title']) ?></h1>
        <p class="study-detail-authors"><?= h($study['authors']) ?></p>
        <?php if ($student): ?>
            <form method="post" action="account.php" class="save-form">
                <?php studentForm('saved-toggle'); ?>
                <input type="hidden" name="study_id" value="<?= h($studyId) ?>">
                <button class="btn <?= $saved ? 'saved' : 'btn-subtle' ?> btn-sm" type="submit" aria-pressed="<?= $saved ? 'true' : 'false' ?>">
                    <?= $saved ? '♥ Saved to shelf' : '♡ Save title' ?>
                </button>
            </form>
        <?php else: ?>
            <div><a class="btn btn-subtle btn-sm" href="account.php">Reader sign in to save</a></div>
        <?php endif; ?>
    </div>
</section>

<div class="split study-detail-grid">
    <section class="panel stack">
        <h2><?= $isBook ? 'About this book' : 'Study details' ?></h2>

        <dl class="detail-meta-list">
            <?php if ($isBook): ?>
                <?php if (!empty($study['publisher'])): ?>
                    <div><dt>Publisher</dt><dd><?= h($study['publisher']) ?></dd></div>
                <?php endif; ?>
                <?php if (!empty($study['publication_year'])): ?>
                    <div><dt>Publication year</dt><dd><?= h($study['publication_year']) ?></dd></div>
                <?php endif; ?>
                <?php if (!empty($study['isbn'])): ?>
                    <div><dt>ISBN</dt><dd><code><?= h($study['isbn']) ?></code></dd></div>
                <?php endif; ?>
            <?php else: ?>
                <?php if (!empty($study['program'])): ?>
                    <div><dt>Program</dt><dd><?= h($study['program']) ?></dd></div>
                <?php endif; ?>
                <?php if (!empty($study['academic_year'])): ?>
                    <div><dt>Academic year</dt><dd><?= h(academicYear((int) $study['academic_year'])) ?></dd></div>
                <?php endif; ?>
                <?php if (!empty($study['study_type'])): ?>
                    <div><dt>Study type</dt><dd><?= h($study['study_type']) ?></dd></div>
                <?php endif; ?>
                <?php if ($study['adviser'] !== ''): ?>
                    <div><dt>Adviser</dt><dd><?= h($study['adviser']) ?></dd></div>
                <?php endif; ?>
            <?php endif; ?>
        </dl>

        <?php if ($study['summary'] !== ''): ?>
            <div class="stack">
                <h3><?= $isBook ? 'Synopsis' : 'Abstract' ?></h3>
                <p class="summary"><?= h($study['summary']) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($tags): ?>
            <div class="stack">
                <h3>Subjects</h3>
                <ul class="tags" aria-label="Subjects">
                    <?php foreach ($tags as $tag): ?>
                        <li><a href="<?= h(url('catalog.php', ['tag' => $tag['id']])) ?>"><?= h($tag['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($study['adviser'] === '' && $study['summary'] === '' && !$tags && !$isBook): ?>
            <p class="muted">No additional catalog details recorded.</p>
        <?php endif; ?>
    </section>

    <section class="panel stack locator-column">
        <div class="locator-panel-header">
            <h2>Find a physical copy</h2>
            <?php if ($selected): ?>
                <span class="badge badge-info"><?= h($selected['copy_code']) ?></span>
            <?php endif; ?>
        </div>

        <?php if ($selected): ?>
            <form method="get" class="stack" data-copy-picker>
                <?php foreach (['id' => $studyId, ...$filters] as $name => $value): ?>
                    <?php if ($value !== '' && $value !== null): ?>
                        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>">
                    <?php endif; ?>
                <?php endforeach; ?>
                <div class="copy-picker-row">
                    <label>Physical copy
                        <select name="copy">
                            <?php foreach ($copies as $copy): ?>
                                <option value="<?= h($copy['id']) ?>" <?= $copy['id'] === $selected['id'] ? 'selected' : '' ?>>
                                    <?= h($copy['copy_code']) ?><?= $copy['shelf_label'] ? ' — ' . h($copy['shelf_label']) : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button class="btn btn-subtle btn-sm copy-picker-submit" type="submit">Show shelf</button>
                </div>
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
