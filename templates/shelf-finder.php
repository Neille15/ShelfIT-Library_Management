<?php
declare(strict_types=1);

pageStart('Shelf Finder');
?>
<section class="hero stack" aria-labelledby="finder-title">
    <h1 id="finder-title">Shelf Finder</h1>
    <form class="finder-search" method="get" action="shelf-finder.php#finder-results">
        <label for="finder-search">Search by title, catalog code, copy ID, or shelf code</label>
        <div class="search-bar">
            <input type="search" id="finder-search" name="q" value="<?= h($search) ?>" maxlength="150" placeholder="e.g. 1-L1-01">
            <button type="submit" class="primary">Search</button>
        </div>
    </form>
</section>

<?php if ($invalidCompartment || $showResults): ?>
<section class="panel stack" id="finder-results" aria-labelledby="finder-results-title" tabindex="-1">
    <h2 id="finder-results-title"><?= h($compartment ? compartmentText($compartment) : 'Search results') ?></h2>
    <?php if ($invalidCompartment): ?><p>That compartment is unavailable. Choose another location on the shelf map.</p><?php endif; ?>
    <?php if ($showResults): ?>
        <?php if (!$records): ?>
            <p><?= $search !== '' ? 'No titles match this search.' : 'No titles are listed for this compartment.' ?></p>
        <?php else: ?>
            <p class="muted"><?= h($total) ?> <?= $total === 1 ? 'title' : 'titles' ?><?= $search !== '' ? ' matching “' . h($search) . '”' : '' ?></p>
            <?php
            $studyParams = [
                'from' => 'finder',
                'finder_q' => $search,
                'finder_compartment' => $compartment ? compartmentCode($compartment) : null,
                'finder_page' => $page > 1 ? $page : null,
            ];
            ?>
            <ul class="finder-results">
                <?php foreach ($records as $record): ?>
                    <li class="finder-result stack">
                        <div>
                            <h3><a href="<?= h(url('study.php', ['id' => $record['id'], ...$studyParams])) ?>"><?= h($record['title']) ?></a></h3>
                            <?php if ($record['catalog_code'] !== null): ?>
                                <p class="muted">Catalog code <?= h($record['catalog_code']) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php if ($plan = $record['planned_location']): ?>
                            <div class="placement">
                                <p><strong>Planned location</strong></p>
                                <p><?= h($plan['text']) ?>
                                    <?php if ($plan['code'] !== null): ?>
                                        <a class="location-code" href="<?= h(url('shelf-finder.php', ['compartment' => $plan['compartment']])) ?>#finder-results"><?= h($plan['code']) ?><span class="sr-only"> on the shelf map</span></a>
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php endif; ?>
                        <?php if ($record['copies']): ?>
                            <ul class="finder-copies">
                                <?php foreach ($record['copies'] as $copy): ?>
                                    <li><a href="<?= h(url('study.php', ['id' => $record['id'], 'copy' => $copy['id'], ...$studyParams])) ?>"><?= h($copy['copy_code']) ?></a>
                                        <?php if ($copy['shelf_id'] !== null): ?>
                                            <strong>Confirmed copy location</strong> <?= h(locationText($copy)) ?>
                                        <?php else: ?>
                                            <span class="muted">Copy location unconfirmed</span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php elseif (!$record['planned_location']): ?>
                            <p class="muted">No shelf location recorded.</p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($pages > 1): ?>
                <?php $resultParams = ['q' => $search, 'compartment' => $studyParams['finder_compartment']]; ?>
                <nav class="pagination" aria-label="Shelf Finder result pages">
                    <?php if ($page > 1): ?>
                        <a class="button" href="<?= h(url('shelf-finder.php', [...$resultParams, 'page' => $page - 1])) ?>#finder-results">Previous</a>
                    <?php endif; ?>
                    <span>Page <?= h($page) ?> of <?= h($pages) ?></span>
                    <?php if ($page < $pages): ?>
                        <a class="button" href="<?= h(url('shelf-finder.php', [...$resultParams, 'page' => $page + 1])) ?>#finder-results">Next</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
    <div><a href="#shelf-map">Go to shelf map</a></div>
</section>
<?php endif; ?>

<section class="stack" id="shelf-map" aria-labelledby="shelf-map-title">
    <h2 id="shelf-map-title">Academic Studies shelf map</h2>
    <?php if (!$map): ?>
        <p>No Academic Studies shelves are listed.</p>
    <?php else: ?>
        <p>Choose a row on either side of a shelf to see its titles. Row 1 is at the top.</p>
        <div class="finder-map">
            <?php foreach ($map as $number => $sides): ?>
                <section class="panel stack" aria-labelledby="finder-shelf-<?= h($number) ?>">
                    <h3 id="finder-shelf-<?= h($number) ?>">Shelf <?= h($number) ?></h3>
                    <div class="finder-shelf">
                        <?php foreach (['L' => 'Left', 'R' => 'Right'] as $side => $label): ?>
                            <div class="finder-side">
                                <h4><?= h($label) ?></h4>
                                <?php for ($row = 1; $row <= 4; $row++): ?>
                                    <?php if ($cell = $sides[$side][$row] ?? null): ?>
                                        <?php
                                        $selected = $cell === $compartment;
                                        $cellText = $selected ? 'Row ' . $row . ' · Selected' : 'Row ' . $row;
                                        ?>
                                        <a class="button shelf-cell" href="<?= h(url('shelf-finder.php', ['compartment' => compartmentCode($cell)])) ?>#finder-results"
                                            aria-label="<?= h(compartmentText($cell) . ($selected ? ' · Selected' : '')) ?>" <?= $selected ? 'aria-current="location"' : '' ?>><?= h($cellText) ?></a>
                                    <?php else: ?>
                                        <span class="shelf-cell muted">Row <?= h($row) ?> · Unavailable</span>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php pageEnd(); ?>
