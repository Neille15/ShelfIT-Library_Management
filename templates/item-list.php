<?php if (!$items): ?>
    <section class="panel empty-state"><h2>Your shelf is waiting</h2><p>Browse the catalog and save a title to find it here.</p><a class="button primary" href="index.php">Browse catalog</a></section>
<?php else: ?>
    <ul class="book-grid">
    <?php foreach ($items as $item): ?>
        <li class="book-card">
            <a class="book-cover-link" href="study.php?id=<?= h($item['id']) ?>">
                <?= $item['cover_url'] !== '' ? '<img class="book-cover" src="' . h($item['cover_url']) . '" alt="Cover of ' . h($item['title']) . '" loading="lazy">' : bookCover($item) ?>
            </a>
            <div><h2><a href="study.php?id=<?= h($item['id']) ?>"><?= h($item['title']) ?></a></h2>
                <p><?= h($item['authors']) ?></p>
                <p class="muted"><?= $item['record_kind'] === 'book' ? h($item['publication_year'] ?: $item['publisher']) : h($item['program'] . ' · ' . academicYear((int) $item['academic_year'])) ?></p>
            </div>
        </li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>
