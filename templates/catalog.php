<?php
declare(strict_types=1);

pageStart('Library catalog');
?>
<section class="hero catalog-hero">
    <div class="catalog-intro">
        <h1>Find a book or study</h1>
        <svg class="catalog-mascot" viewBox="0 0 160 110" role="img" aria-label="A smiling open book">
            <ellipse cx="80" cy="97" rx="57" ry="6" fill="#183d35" opacity=".12"/>
            <g class="mascot-book" stroke="#193f36" stroke-width="3" stroke-linejoin="round">
                <path d="M80 40C64 25 42 24 27 31l-5 49c21-5 41 0 58 14 17-14 37-19 58-14l-5-49c-15-7-37-6-53 9Z" fill="#ffca58"/>
                <path d="M80 41v52" fill="none" stroke="#a9602a" stroke-width="2"/>
                <circle cx="61" cy="56" r="3" fill="#193f36"/><circle cx="99" cy="56" r="3" fill="#193f36"/>
                <path d="M70 67q10 11 20 0" fill="none" stroke-linecap="round"/>
                <path d="M42 84h22m32 0h22" stroke="#fff0b6" stroke-width="3" stroke-linecap="round"/>
            </g>
            <path class="catalog-spark" d="M22 22v12m-6-6h12m106 3v12m-6-6h12" stroke="#55457e" stroke-width="3" stroke-linecap="round"/>
        </svg>
    </div>
    <form method="get" action="index.php" class="stack catalog-search" data-catalog-filters>
        <div>
            <label for="search">Search the catalog</label>
            <div class="search-bar">
                <input type="search" name="q" id="search" maxlength="150" value="<?= h($filters['q']) ?>">
                <button class="primary" type="submit">Search</button>
            </div>
        </div>
        <label>Collection
            <select name="kind"><option value="">All titles</option>
                <option value="book" <?= ($filters['kind'] ?? '') === 'book' ? 'selected' : '' ?>>Books</option>
                <option value="study" <?= ($filters['kind'] ?? '') === 'study' ? 'selected' : '' ?>>Theses and capstones</option>
            </select>
        </label>
        <div class="fields filter-fields">
            <?php foreach ($choices as $name => [$label, $placeholder, $options]): ?>
                <label><?= h($label) ?>
                    <select name="<?= h($name) ?>">
                        <option value=""><?= h($placeholder) ?></option>
                        <?php foreach ($options as [$value, $text]): ?>
                            <option value="<?= h($value) ?>" <?= $value === $filters[$name] ? 'selected' : '' ?>><?= h($text) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endforeach; ?>
        </div>
        <div><a class="button" href="index.php" data-clear-search>Clear search and filters</a></div>
    </form>
</section>
<section class="stack" aria-labelledby="result-count">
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
                    <p class="muted"><?= $study['record_kind'] === 'book' ? h($study['publisher'] . ($study['publication_year'] ? ' · ' . $study['publication_year'] : '')) : h($study['program'] . ' · ' . academicYear((int) $study['academic_year']) . ' · ' . $study['study_type']) ?></p></div>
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
<?php pageEnd(); ?>
