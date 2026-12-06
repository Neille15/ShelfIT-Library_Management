<?php
declare(strict_types=1);

['filters' => $filters, 'total' => $total, 'pages' => $pages, 'choices' => $choices] = staffStudiesMeta();

$activeDropdownFilters = 0;
if ($filters['kind'] !== '') $activeDropdownFilters++;
if ($filters['program'] !== '') $activeDropdownFilters++;
if ($filters['year'] !== null) $activeDropdownFilters++;
if ($filters['type'] !== '') $activeDropdownFilters++;

$hasActiveFilters = $filters['q'] !== '' || $activeDropdownFilters > 0;

$baseParams = $includeArchived ? ['archived' => 1] : [];
?>
<section class="panel stack staff-toolbar-panel">
    <div class="staff-toolbar">
        <div class="actions">
            <a class="btn btn-primary btn-sm" href="<?= h(staffUrl('study', ['kind' => 'study'])) ?>">+ Add New Study</a>
            <a class="btn btn-subtle btn-sm" href="<?= h(staffUrl('study', ['kind' => 'book'])) ?>">+ Add Book</a>
            <a class="btn btn-subtle btn-sm" href="<?= h(staffUrl('studies', $includeArchived ? [] : ['archived' => 1])) ?>">
                <?= $includeArchived ? 'View Active Catalog' : 'View Archived' ?>
            </a>
        </div>
        <span class="badge <?= $includeArchived ? 'badge-warning' : 'badge-info' ?>">
            <?= h($total) ?> <?= $includeArchived ? 'archived' : 'active' ?> <?= $total === 1 ? 'record' : 'records' ?>
        </span>
    </div>

    <form method="get" action="index.php" class="stack" data-catalog-filters>
        <input type="hidden" name="view" value="studies">
        <?php if ($includeArchived): ?>
            <input type="hidden" name="archived" value="1">
        <?php endif; ?>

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
                maxlength="150"
                placeholder="Filter by title, author, adviser, ISBN, or subject…"
                autocomplete="off"
                value="<?= h($filters['q']) ?>"
                data-spotlight-input>
            <button
                type="button"
                class="spotlight-clear"
                data-spotlight-clear
                aria-label="Clear filter query"
                <?= $filters['q'] === '' ? 'hidden' : '' ?>>×</button>
            <button
                type="button"
                class="spotlight-filter-toggle<?= $activeDropdownFilters > 0 ? ' has-active' : '' ?>"
                data-filters-toggle
                aria-expanded="<?= $activeDropdownFilters > 0 ? 'true' : 'false' ?>"
                aria-controls="staffFiltersPanel">
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path stroke-linecap="round" d="M3.5 5.5h13M6 10h8M8.5 14.5h3"/>
                </svg>
                <span>Filters</span>
                <?php if ($activeDropdownFilters > 0): ?>
                    <span class="filter-count-badge"><?= h($activeDropdownFilters) ?></span>
                <?php endif; ?>
            </button>
            <button class="btn btn-primary btn-sm spotlight-submit" type="submit">Filter</button>
        </div>

        <div class="spotlight-filters" id="staffFiltersPanel" data-filters-panel<?= $activeDropdownFilters > 0 ? '' : ' hidden' ?>>
            <div class="filter-pills" role="group" aria-label="Staff catalog filters">
                <label class="filter-pill<?= $filters['kind'] !== '' ? ' is-active' : '' ?>">
                    <select name="kind" aria-label="Collection">
                        <option value="">All types</option>
                        <option value="study" <?= $filters['kind'] === 'study' ? 'selected' : '' ?>>Theses &amp; capstones</option>
                        <option value="book" <?= $filters['kind'] === 'book' ? 'selected' : '' ?>>Books</option>
                    </select>
                </label>
                <label class="filter-pill<?= $filters['program'] !== '' ? ' is-active' : '' ?>">
                    <select name="program" aria-label="Program">
                        <option value="">All programs</option>
                        <?php foreach ($choices['programs'] as $program): ?>
                            <option value="<?= h($program) ?>" <?= $program === $filters['program'] ? 'selected' : '' ?>><?= h($program) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="filter-pill<?= $filters['type'] !== '' ? ' is-active' : '' ?>">
                    <select name="type" aria-label="Study type">
                        <option value="">All study types</option>
                        <?php foreach (STUDY_TYPES as $type): ?>
                            <option value="<?= h($type) ?>" <?= $type === $filters['type'] ? 'selected' : '' ?>><?= h($type) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="filter-pill<?= $filters['year'] !== null ? ' is-active' : '' ?>">
                    <select name="year" aria-label="Academic year">
                        <option value="">All years</option>
                        <?php foreach ($choices['years'] as $year): ?>
                            <option value="<?= h($year) ?>" <?= (int) $year === $filters['year'] ? 'selected' : '' ?>><?= h(academicYear((int) $year)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php if ($hasActiveFilters): ?>
                    <a class="btn btn-subtle btn-sm filter-reset" href="<?= h(staffUrl('studies', $baseParams)) ?>" data-clear-search>Reset</a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</section>

<?php if (!$staffStudies): ?>
    <div class="panel empty-state" role="status">
        <div class="empty-state-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <rect x="4" y="4" width="16" height="16" rx="3"/>
                <path stroke-linecap="round" d="M8 9h8M8 13h5"/>
            </svg>
        </div>
        <h3>No <?= $includeArchived ? 'archived' : 'active' ?> records match</h3>
        <p class="muted"><?= $hasActiveFilters ? 'Try clearing one of the active filters.' : 'Add a study or book to start building the catalog.' ?></p>
        <?php if ($hasActiveFilters): ?>
            <a class="btn btn-subtle btn-sm" href="<?= h(staffUrl('studies', $baseParams)) ?>">Clear filters</a>
        <?php else: ?>
            <a class="btn btn-primary btn-sm" href="<?= h(staffUrl('study', ['kind' => 'study'])) ?>">+ Add New Study</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="panel staff-table-wrap">
        <table class="staff-table">
            <thead>
                <tr>
                    <th scope="col">Title &amp; Authors</th>
                    <th scope="col">Classification</th>
                    <th scope="col">Year</th>
                    <th scope="col">Copies</th>
                    <th scope="col" class="table-actions-col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($staffStudies as $study): ?>
                    <?php
                    $isBook = ($study['record_kind'] ?? 'study') === 'book';
                    $copyCount = (int) ($study['copy_count'] ?? 0);
                    $editUrl = staffUrl('study', ['id' => $study['id']]);
                    ?>
                    <tr>
                        <td>
                            <div class="table-title-cell">
                                <a class="table-primary-link" href="<?= h($editUrl) ?>"><?= h($study['title']) ?></a>
                                <span class="table-secondary-text">
                                    <?= h($study['authors']) ?>
                                    <?php if ($isBook && !empty($study['publisher'])): ?>
                                        · <?= h($study['publisher']) ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </td>
                        <td>
                            <div class="table-badges">
                                <?php if ($isBook): ?>
                                    <span class="badge badge-info">Book</span>
                                <?php else: ?>
                                    <span class="badge <?= ($study['study_type'] ?? '') === 'Thesis' ? 'badge-info' : 'badge-warning' ?>">
                                        <?= h($study['study_type']) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($study['program'])): ?>
                                    <span class="badge"><?= h($study['program']) ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="table-nowrap">
                            <?php if ($isBook): ?>
                                <?= !empty($study['publication_year']) ? h($study['publication_year']) : '<span class="muted">—</span>' ?>
                            <?php else: ?>
                                <?= !empty($study['academic_year']) ? h(academicYear((int) $study['academic_year'])) : '<span class="muted">—</span>' ?>
                            <?php endif; ?>
                        </td>
                        <td class="table-nowrap">
                            <span class="badge <?= $copyCount > 0 ? 'badge-success' : 'badge-warning' ?>">
                                <?= h($copyCount) ?> <?= $copyCount === 1 ? 'copy' : 'copies' ?>
                            </span>
                        </td>
                        <td class="table-actions-col">
                            <div class="table-row-actions">
                                <a class="btn btn-subtle btn-sm" href="<?= h($editUrl) ?>">Edit</a>
                                <a class="btn btn-subtle btn-sm" href="<?= h($editUrl) ?>#physical-copies">Manage Copies</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <?php
        $pageBase = [
            ...$baseParams,
            'q' => $filters['q'],
            'kind' => $filters['kind'],
            'program' => $filters['program'],
            'type' => $filters['type'],
            'year' => $filters['year'],
        ];
        ?>
        <nav class="pagination" aria-label="Staff catalog pages">
            <?php if ($filters['page'] > 1): ?>
                <a class="btn btn-subtle btn-sm" rel="prev" href="<?= h(staffUrl('studies', [...$pageBase, 'page' => $filters['page'] - 1])) ?>">← Previous</a>
            <?php endif; ?>
            <span class="muted">Page <?= h($filters['page']) ?> of <?= h($pages) ?></span>
            <?php if ($filters['page'] < $pages): ?>
                <a class="btn btn-subtle btn-sm" rel="next" href="<?= h(staffUrl('studies', [...$pageBase, 'page' => $filters['page'] + 1])) ?>">Next →</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
