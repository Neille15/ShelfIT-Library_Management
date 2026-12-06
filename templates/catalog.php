<?php
declare(strict_types=1);

pageStart('Library catalog');

$activeDropdownFilters = 0;
if (($filters['kind'] ?? '') !== '') $activeDropdownFilters++;
if ($filters['program'] !== '') $activeDropdownFilters++;
if ($filters['year'] !== null) $activeDropdownFilters++;
if ($filters['type'] !== '') $activeDropdownFilters++;
if ($filters['tag'] !== null) $activeDropdownFilters++;

$hasActiveFilters = $filters['q'] !== '' || $activeDropdownFilters > 0;

$studyTagsMap = [];
$studyCopiesMap = [];
if ($studies && function_exists('query')) {
    $studyIds = array_values(array_unique(array_map(static fn (array $row): int => (int) $row['id'], $studies)));
    $placeholders = implode(', ', array_fill(0, count($studyIds), '?'));

    $tagRows = query(
        "SELECT st.study_id, t.id, t.name
         FROM study_tags st
         JOIN tags t ON t.id = st.tag_id
         WHERE st.study_id IN ($placeholders)
         ORDER BY t.name",
        $studyIds
    )->fetchAll();
    foreach ($tagRows as $tagRow) {
        $studyTagsMap[(int) $tagRow['study_id']][] = $tagRow;
    }

    $copyRows = query(
        "SELECT cp.study_id,
                COUNT(*) AS copy_count,
                SUM(cp.shelf_id IS NOT NULL) AS located_count,
                MIN(sh.label) AS sample_shelf
         FROM copies cp
         LEFT JOIN shelves sh ON sh.id = cp.shelf_id
         WHERE cp.study_id IN ($placeholders)
         GROUP BY cp.study_id",
        $studyIds
    )->fetchAll();
    foreach ($copyRows as $copyRow) {
        $studyCopiesMap[(int) $copyRow['study_id']] = $copyRow;
    }
}
?>
<section class="hero catalog-hero">
    <div class="catalog-intro">
        <div class="catalog-intro-copy">
            <span class="badge badge-info">PLV CEIT Library</span>
            <h1>Find a book or study</h1>
            <p class="muted">Search books, theses, and capstones and locate their exact physical shelf.</p>
        </div>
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
        <div class="spotlight-field">
            <label class="sr-only" for="search">Search the catalog by title, author, adviser, ISBN, or subject</label>
            <div class="spotlight-bar">
                <span class="spotlight-icon" aria-hidden="true">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="8.75" cy="8.75" r="5.5"/>
                        <path stroke-linecap="round" d="m13 13 3.75 3.75"/>
                    </svg>
                </span>
                <input
                    type="search"
                    name="q"
                    id="search"
                    maxlength="150"
                    placeholder="Search title, author, adviser, ISBN, or subject…"
                    autocomplete="off"
                    value="<?= h($filters['q']) ?>"
                    data-spotlight-input>
                <button
                    type="button"
                    class="spotlight-clear"
                    data-spotlight-clear
                    aria-label="Clear search query"
                    <?= $filters['q'] === '' ? 'hidden' : '' ?>>×</button>
                <kbd class="spotlight-kbd" aria-hidden="true" title="Press / or Cmd+K to search">⌘K</kbd>
                <button
                    type="button"
                    class="spotlight-filter-toggle<?= $activeDropdownFilters > 0 ? ' has-active' : '' ?>"
                    data-filters-toggle
                    aria-expanded="<?= $activeDropdownFilters > 0 ? 'true' : 'false' ?>"
                    aria-controls="catalogFiltersPanel">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" d="M3.5 5.5h13M6 10h8M8.5 14.5h3"/>
                    </svg>
                    <span>Filters</span>
                    <?php if ($activeDropdownFilters > 0): ?>
                        <span class="filter-count-badge"><?= h($activeDropdownFilters) ?></span>
                    <?php endif; ?>
                </button>
                <button class="btn btn-primary btn-sm spotlight-submit" type="submit">Search</button>
            </div>
        </div>

        <div class="spotlight-filters" id="catalogFiltersPanel" data-filters-panel<?= $activeDropdownFilters > 0 ? '' : ' hidden' ?>>
            <div class="filter-pills" role="group" aria-label="Catalog filters">
                <label class="filter-pill<?= ($filters['kind'] ?? '') !== '' ? ' is-active' : '' ?>">
                    <select name="kind" aria-label="Collection">
                        <option value="">All titles</option>
                        <option value="book" <?= ($filters['kind'] ?? '') === 'book' ? 'selected' : '' ?>>Books</option>
                        <option value="study" <?= ($filters['kind'] ?? '') === 'study' ? 'selected' : '' ?>>Theses &amp; capstones</option>
                    </select>
                </label>
                <?php foreach ($choices as $name => [$label, $placeholder, $options]): ?>
                    <?php $isSelected = $filters[$name] !== '' && $filters[$name] !== null; ?>
                    <label class="filter-pill<?= $isSelected ? ' is-active' : '' ?>">
                        <select name="<?= h($name) ?>" aria-label="<?= h($label) ?>">
                            <option value=""><?= h($placeholder) ?></option>
                            <?php foreach ($options as [$value, $text]): ?>
                                <option value="<?= h($value) ?>" <?= $value === $filters[$name] ? 'selected' : '' ?>><?= h($text) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endforeach; ?>
                <?php if ($hasActiveFilters): ?>
                    <a class="btn btn-subtle btn-sm filter-reset" href="index.php" data-clear-search>Reset</a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</section>

<section class="stack" aria-labelledby="result-count">
    <div class="results-header">
        <h2 id="result-count"><?= h($total) ?> <?= $total === 1 ? 'title found' : 'titles found' ?></h2>
        <?php if ($hasActiveFilters): ?>
            <span class="badge badge-info">Filtered view</span>
        <?php endif; ?>
    </div>

    <?php if (!$studies): ?>
        <div class="panel empty-state" role="status">
            <div class="empty-state-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                    <circle cx="10.5" cy="10.5" r="6.5"/>
                    <path stroke-linecap="round" d="m15.5 15.5 4.5 4.5M8 10.5h5"/>
                </svg>
            </div>
            <h3>No matching titles found</h3>
            <p class="muted">Try broadening your keywords or resetting one of the active collection filters.</p>
            <a class="btn btn-primary btn-sm" href="index.php" data-clear-search>Clear search and filters</a>
        </div>
    <?php else: ?>
        <ul class="study-grid">
            <?php foreach ($studies as $study): ?>
                <?php
                $sid = (int) $study['id'];
                $isBook = ($study['record_kind'] ?? 'study') === 'book';
                $itemTags = $studyTagsMap[$sid] ?? [];
                $copyInfo = $studyCopiesMap[$sid] ?? null;
                $copyCount = (int) ($copyInfo['copy_count'] ?? 0);
                $locatedCount = (int) ($copyInfo['located_count'] ?? 0);
                $sampleShelf = $copyInfo['sample_shelf'] ?? null;
                $detailHref = url('study.php', ['id' => $study['id'], ...$filters]);
                ?>
                <li class="study-card">
                    <a class="study-card-cover" href="<?= h($detailHref) ?>" tabindex="-1" aria-hidden="true">
                        <?= $study['cover_url'] !== '' ? '<img class="book-cover" src="' . h($study['cover_url']) . '" alt="" loading="lazy">' : bookCover($study) ?>
                    </a>
                    <div class="study-card-body">
                        <div class="study-card-pills">
                            <?php if ($isBook): ?>
                                <span class="badge badge-info">Book</span>
                                <?php if (!empty($study['publication_year'])): ?>
                                    <span class="badge"><?= h($study['publication_year']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($study['publisher'])): ?>
                                    <span class="badge"><?= h($study['publisher']) ?></span>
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

                        <h3 class="study-card-title">
                            <a href="<?= h($detailHref) ?>"><?= h($study['title']) ?></a>
                        </h3>
                        <p class="study-card-authors"><?= h($study['authors']) ?></p>

                        <?php if ($itemTags): ?>
                            <div class="study-card-tags" aria-label="Subjects">
                                <?php foreach (array_slice($itemTags, 0, 3) as $tag): ?>
                                    <a class="badge" href="<?= h(url('index.php', ['tag' => $tag['id']])) ?>"><?= h($tag['name']) ?></a>
                                <?php endforeach; ?>
                                <?php if (count($itemTags) > 3): ?>
                                    <span class="badge">+<?= count($itemTags) - 3 ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="study-card-footer">
                            <?php if ($copyCount > 0 && $sampleShelf !== null): ?>
                                <span class="badge badge-success">
                                    <?= $copyCount === 1 ? 'Available on Shelf ' . h($sampleShelf) : h($copyCount) . ' copies · Shelf ' . h($sampleShelf) ?>
                                </span>
                            <?php elseif ($copyCount > 0): ?>
                                <span class="badge badge-warning">
                                    <?= h($copyCount) ?> <?= $copyCount === 1 ? 'copy' : 'copies' ?> · Location unverified
                                </span>
                            <?php else: ?>
                                <span class="badge">No physical copies listed</span>
                            <?php endif; ?>
                            <a class="study-card-link" href="<?= h($detailHref) ?>">Locate →</a>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Catalog pages">
            <?php if ($filters['page'] > 1): ?>
                <a class="btn btn-subtle btn-sm" rel="prev" href="<?= h(url('index.php', [...$filters, 'page' => $filters['page'] - 1])) ?>">← Previous</a>
            <?php endif; ?>
            <span class="muted">Page <?= h($filters['page']) ?> of <?= h($pages) ?></span>
            <?php if ($filters['page'] < $pages): ?>
                <a class="btn btn-subtle btn-sm" rel="next" href="<?= h(url('index.php', [...$filters, 'page' => $filters['page'] + 1])) ?>">Next →</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
<?php pageEnd(); ?>
