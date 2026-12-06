<?php
declare(strict_types=1);

pageStart('PLV CEIT Library');

$featuredStudies ??= [];
$featuredTagsMap ??= [];
$featuredCopiesMap ??= [];
$landingStats ??= ['titles' => 0, 'located_copies' => 0, 'subjects' => 0];
?>
<div class="landing-shell">
    <section class="landing-hero" aria-labelledby="landing-hero-title">
        <div class="landing-hero-copy">
            <span class="badge badge-info">PLV CEIT Library · Digital Catalog</span>
            <h1 id="landing-hero-title">Explore Research, Books &amp; Innovation at PLV CEIT Library</h1>
            <p class="landing-hero-subtitle">
                Search undergraduate theses, capstone projects, and physical collection holdings with instant shelf location mapping.
            </p>
            <div class="landing-hero-actions">
                <a class="btn btn-primary landing-cta" href="catalog.php">Explore Catalog →</a>
                <a class="btn btn-subtle landing-cta" href="account.php?role=staff">Staff Portal</a>
            </div>
            <dl class="landing-hero-stats" aria-label="Collection summary">
                <div>
                    <dt>Cataloged Titles</dt>
                    <dd><?= h($landingStats['titles']) ?></dd>
                </div>
                <div>
                    <dt>Mapped Copies</dt>
                    <dd><?= h($landingStats['located_copies']) ?></dd>
                </div>
                <div>
                    <dt>Subject Tags</dt>
                    <dd><?= h($landingStats['subjects']) ?></dd>
                </div>
            </dl>
        </div>

        <aside class="hero-mockup-card" aria-label="Spatial shelf map preview">
            <div class="mockup-topbar">
                <span class="mockup-window-dots" aria-hidden="true">
                    <span></span><span></span><span></span>
                </span>
                <span class="badge badge-success">Spatial Locator Preview</span>
            </div>

            <div class="mockup-search-pill">
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="8.75" cy="8.75" r="5.5"/>
                    <path stroke-linecap="round" d="m13 13 3.75 3.75"/>
                </svg>
                <span>Theses, Capstones &amp; Books…</span>
                <kbd>⌘K</kbd>
            </div>

            <div class="mockup-location-banner">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 2a6 6 0 0 0-6 6c0 4.35 4.86 9.13 5.41 9.65a.85.85 0 0 0 1.18 0C11.14 17.13 16 12.35 16 8a6 6 0 0 0-6-6Zm0 8.25A2.25 2.25 0 1 1 10 5.75a2.25 2.25 0 0 1 0 4.5Z" clip-rule="evenodd"/>
                </svg>
                <div>
                    <span class="mockup-location-kicker">Shelf location</span>
                    <strong>CEIT Thesis Archive → Cabinet B → Shelf 2</strong>
                </div>
            </div>

            <div class="mockup-map-grid">
                <div class="mockup-cabinet">
                    <div class="mockup-cabinet-head">
                        <span>Cabinet A</span>
                    </div>
                    <ul>
                        <li><span>1</span><span>Shelf A-1</span></li>
                        <li><span>2</span><span>Shelf A-2</span></li>
                        <li><span>3</span><span>Shelf A-3</span></li>
                    </ul>
                </div>

                <div class="mockup-cabinet is-target">
                    <div class="mockup-cabinet-head">
                        <span>Cabinet B</span>
                        <span class="badge badge-success">Target</span>
                    </div>
                    <ul>
                        <li><span>1</span><span>Shelf B-1</span></li>
                        <li class="is-selected">
                            <span>2</span>
                            <span>Shelf B-2</span>
                            <span class="shelf-pulse-pill">
                                <span class="shelf-pulse-dot" aria-hidden="true"></span>
                                Here
                            </span>
                        </li>
                        <li><span>3</span><span>Shelf B-3</span></li>
                    </ul>
                </div>
            </div>
        </aside>
    </section>

    <section class="landing-section" aria-labelledby="landing-features-title">
        <div class="landing-section-header">
            <div>
                <h2 id="landing-features-title">Built for fast academic discovery</h2>
                <p class="muted">Find relevant research and walk straight to the physical shelf.</p>
            </div>
        </div>
        <div class="landing-features">
            <article class="landing-feature-card">
                <div class="landing-feature-icon" aria-hidden="true">🔍</div>
                <h3>Instant Spotlight Search</h3>
                <p class="muted">Search by title, author, adviser, or subject tag with keyboard shortcuts and live collection filters.</p>
                <a class="landing-feature-link" href="catalog.php">Open Spotlight Search →</a>
            </article>

            <article class="landing-feature-card">
                <div class="landing-feature-icon" aria-hidden="true">📍</div>
                <h3>Spatial Shelf Mapping</h3>
                <p class="muted">Visual cabinet and shelf slot locator for fast retrieval across CEIT reading sections and archives.</p>
                <a class="landing-feature-link" href="catalog.php?kind=study">Locate Studies →</a>
            </article>

            <article class="landing-feature-card">
                <div class="landing-feature-icon" aria-hidden="true">🏷️</div>
                <h3>Curated Subject Tags</h3>
                <p class="muted">Organized by academic discipline and tech stacks so you can explore related capstones and books.</p>
                <a class="landing-feature-link" href="subjects.php">Browse Subjects →</a>
            </article>
        </div>
    </section>

    <section class="landing-showcase" aria-labelledby="landing-showcase-title">
        <div class="landing-section-header">
            <div>
                <h2 id="landing-showcase-title">Recent Capstone &amp; Thesis Holdings</h2>
                <p class="muted">Highlights from the latest cataloged student research and library holdings.</p>
            </div>
            <a class="btn btn-subtle btn-sm" href="catalog.php">View full catalog →</a>
        </div>

        <?php if (!$featuredStudies): ?>
            <div class="panel empty-state" role="status">
                <h3>Catalog holdings are being updated</h3>
                <p class="muted">Open the catalog search to browse available titles as staff publish new records.</p>
                <a class="btn btn-primary btn-sm" href="catalog.php">Explore Catalog →</a>
            </div>
        <?php else: ?>
            <ul class="study-grid landing-showcase-grid">
                <?php foreach ($featuredStudies as $study): ?>
                    <?php
                    $sid = (int) $study['id'];
                    $isBook = ($study['record_kind'] ?? 'study') === 'book';
                    $itemTags = $featuredTagsMap[$sid] ?? [];
                    $copyInfo = $featuredCopiesMap[$sid] ?? null;
                    $copyCount = (int) ($copyInfo['copy_count'] ?? 0);
                    $sampleShelf = $copyInfo['sample_shelf'] ?? null;
                    $detailHref = url('study.php', ['id' => $study['id']]);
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
                                        <a class="badge" href="<?= h(url('catalog.php', ['tag' => $tag['id']])) ?>"><?= h($tag['name']) ?></a>
                                    <?php endforeach; ?>
                                    <?php if (count($itemTags) > 3): ?>
                                        <span class="badge">+<?= count($itemTags) - 3 ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <div class="study-card-footer">
                                <?php if ($copyCount > 0 && $sampleShelf !== null): ?>
                                    <span class="badge badge-success">
                                        <?= $copyCount === 1 ? 'Available · Shelf ' . h($sampleShelf) : h($copyCount) . ' copies · Shelf ' . h($sampleShelf) ?>
                                    </span>
                                <?php elseif ($copyCount > 0): ?>
                                    <span class="badge badge-warning">
                                        <?= h($copyCount) ?> <?= $copyCount === 1 ? 'copy' : 'copies' ?> · Location unverified
                                    </span>
                                <?php else: ?>
                                    <span class="badge">Reference record</span>
                                <?php endif; ?>
                                <a class="study-card-link" href="<?= h($detailHref) ?>">View Location →</a>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="landing-info-bar" id="library-hours" aria-label="Library hours and location">
        <div class="landing-info-item">
            <span class="landing-info-label">Operating Hours</span>
            <strong>Mon – Fri · 8:00 AM – 5:00 PM</strong>
            <span class="muted">Saturday · 8:00 AM – 12:00 PM</span>
        </div>
        <div class="landing-info-item">
            <span class="landing-info-label">Building Location</span>
            <strong>CEIT Building</strong>
            <span class="muted">College of Engineering &amp; Information Technology, PLV</span>
        </div>
        <div class="landing-info-item">
            <span class="landing-info-label">Library Desk &amp; Assistance</span>
            <strong>On-site Copy Retrieval</strong>
            <span class="muted">Present your study shelf code at the CEIT circulation desk</span>
        </div>
    </section>
</div>
<?php pageEnd(); ?>
