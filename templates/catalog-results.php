<section class="stack" aria-labelledby="result-count" data-catalog-results>
    <h2 id="result-count"><?= h($total) ?> <?= $total === 1 ? 'title found' : 'titles found' ?></h2>
    <?php if (!$studies): ?>
        <p class="panel">Try a different keyword or clear the filters.</p>
    <?php endif; ?>
    <ul class="results">
        <?php foreach ($studies as $study): ?>
            <li class="panel result">
                <div>
                    <div class="result-cover"><?= $study['cover_url'] !== '' ? '<img class="book-cover" src="' . h($study['cover_url']) . '" alt="Cover of ' . h($study['title']) . '" loading="lazy">' : bookCover($study) ?></div>
                    <div class="result-copy"><h3><a href="<?= h(url('study.php', ['id' => $study['id'], ...$filters])) ?>"><?= h($study['title']) ?></a></h3>
                    <p><?= h($study['authors']) ?></p>
                    <p class="muted"><?= $study['record_kind'] === 'book' ? h($study['publisher'] . ($study['publication_year'] ? ' · ' . $study['publication_year'] : '')) : h(academicRecordMetadata($study)) ?></p></div>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Catalog pages">
            <?php if ($filters['page'] > 1): ?>
                <a class="button" rel="prev" href="<?= h(url('index.php', [...$filters, 'page' => $filters['page'] - 1])) ?>">Previous</a>
            <?php endif; ?>
            <span>Page <?= h($filters['page']) ?> of <?= h($pages) ?></span>
            <?php if ($filters['page'] < $pages): ?>
                <a class="button" rel="next" href="<?= h(url('index.php', [...$filters, 'page' => $filters['page'] + 1])) ?>">Next</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
