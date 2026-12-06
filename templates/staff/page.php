<?php
declare(strict_types=1);

$headings = [
    'dashboard' => 'Library Overview',
    'studies' => 'Studies Catalog',
    'study' => 'Catalog Record',
    'tags' => 'Subject Tags',
    'locations' => 'Shelf Locations',
    'account' => 'Account & Security',
];

$subtitles = [
    'dashboard' => 'At-a-glance inventory counts and quick catalog actions.',
    'studies' => 'Browse, add, archive, and manage books, theses, and capstones.',
    'study' => 'Edit bibliographic details, subject assignments, and physical copy locations.',
    'tags' => 'Organize subject keywords used to categorize and filter the catalog.',
    'locations' => 'Define library sections, cabinets, and shelves for copy placement.',
    'account' => 'Update your staff credentials and manage password recovery codes.',
];

if (!defined('SHELFIT_STAFF_SHELL')) {
    define('SHELFIT_STAFF_SHELL', true);
}

pageStart($headings[$view], '../', true, $account);

$navItems = [
    [
        'label' => 'Overview',
        'href' => staffUrl('dashboard'),
        'active' => $view === 'dashboard',
        'icon' => '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3.5" y="3.5" width="5.5" height="5.5" rx="1.25"/><rect x="11" y="3.5" width="5.5" height="5.5" rx="1.25"/><rect x="3.5" y="11" width="5.5" height="5.5" rx="1.25"/><rect x="11" y="11" width="5.5" height="5.5" rx="1.25"/></svg>',
    ],
    [
        'label' => 'Studies Catalog',
        'href' => staffUrl(),
        'active' => in_array($view, ['studies', 'study'], true),
        'icon' => '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 3.75h9.25A2.25 2.25 0 0 1 16 6v10.25H6.25A1.75 1.75 0 0 1 4.5 14.5V3.75Zm0 10.75c0-.97.78-1.75 1.75-1.75H16"/></svg>',
    ],
    [
        'label' => 'Subject Tags',
        'href' => staffUrl('tags'),
        'active' => $view === 'tags',
        'icon' => '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.25V4.75a1 1 0 0 1 1-1h4.5l6.8 6.8a1.4 1.4 0 0 1 0 1.98l-3.52 3.52a1.4 1.4 0 0 1-1.98 0l-6.8-6.8Z"/><circle cx="7.25" cy="7.25" r="1" fill="currentColor" stroke="none"/></svg>',
    ],
    [
        'label' => 'Shelf Locations',
        'href' => staffUrl('locations'),
        'active' => $view === 'locations',
        'icon' => '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3.5" y="3.5" width="13" height="13" rx="2"/><path stroke-linecap="round" d="M3.5 8h13M3.5 12.5h13M9.5 3.5v13"/></svg>',
    ],
    [
        'label' => 'Account & Security',
        'href' => staffUrl('account'),
        'active' => $view === 'account',
        'icon' => '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 10.25a3.25 3.25 0 1 0 0-6.5 3.25 3.25 0 0 0 0 6.5Zm-5.5 6a5.5 5.5 0 0 1 11 0"/></svg>',
    ],
];
?>
<aside class="staff-sidebar" aria-label="Staff navigation">
    <div class="staff-sidebar-header">
        <a class="staff-brand" href="<?= h(staffUrl('dashboard')) ?>">
            <span class="brand-mark" aria-hidden="true">📚</span>
            <span>
                <strong>ShelfIT Admin</strong>
                <small><?= h($account['username']) ?></small>
            </span>
        </a>
        <div class="staff-header-controls">
            <span class="badge badge-success">Staff</span>
            <button
                type="button"
                class="btn btn-subtle btn-sm staff-menu-toggle"
                aria-expanded="false"
                aria-controls="staffSidebarMenu"
                data-staff-menu-toggle>
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13"/></svg>
                <span>Menu</span>
            </button>
        </div>
    </div>

    <div class="staff-sidebar-menu" id="staffSidebarMenu" data-staff-menu>
        <nav class="staff-sidebar-nav" aria-label="Staff workspace sections">
            <?php foreach ($navItems as $item): ?>
                <a class="staff-nav-link<?= $item['active'] ? ' is-active' : '' ?>"
                   href="<?= h($item['href']) ?>"
                   <?= $item['active'] ? 'aria-current="page"' : '' ?>>
                    <?= $item['icon'] ?>
                    <span><?= h($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="staff-sidebar-footer">
            <button
                type="button"
                class="btn btn-subtle btn-sm theme-toggle"
                data-theme-toggle
                aria-label="Toggle theme"
                aria-pressed="false">
                <span class="theme-icon-sun" aria-hidden="true">☀️</span>
                <span class="theme-icon-moon" aria-hidden="true">🌙</span>
                <span data-theme-label>Dark mode</span>
            </button>
            <a class="btn btn-subtle btn-sm" href="../catalog.php">
                <svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11.75 5.25 7 10l4.75 4.75M7.5 10h8.75"/></svg>
                <span>Public Catalog</span>
            </a>
            <form method="post" action="process.php">
                <?php staffForm('logout'); ?>
                <button type="submit" class="btn btn-subtle btn-sm">
                    <svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 4.25H5.25A1.5 1.5 0 0 0 3.75 5.75v8.5a1.5 1.5 0 0 0 1.5 1.5H8m4.5-2.75L16.25 10l-3.75-3m3.25 3H7.5"/></svg>
                    <span>Sign out</span>
                </button>
            </form>
        </div>
    </div>
</aside>

<main class="staff-main" id="main">
    <header class="staff-page-header">
        <div>
            <h1><?= h($headings[$view]) ?></h1>
            <p><?= h($subtitles[$view]) ?></p>
        </div>
        <?php if ($view === 'study'): ?>
            <a class="btn btn-subtle btn-sm" href="<?= h(staffUrl()) ?>">← All records</a>
        <?php endif; ?>
    </header>

    <?php if ($error !== ''): ?>
        <div class="error-banner" role="alert" aria-live="polite" aria-atomic="true" data-banner>
            <div class="banner-content">
                <svg class="banner-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm-.75-11.25a.75.75 0 0 1 1.5 0v4.5a.75.75 0 0 1-1.5 0v-4.5Zm.75 7.5a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>
                <span><?= h($error) ?></span>
            </div>
            <button type="button" class="banner-dismiss" data-banner-dismiss aria-label="Dismiss error">&times;</button>
        </div>
    <?php endif; ?>

    <?php if ($notice !== ''): ?>
        <div class="notice-banner" role="status" aria-live="polite" aria-atomic="true" data-banner>
            <div class="banner-content">
                <svg class="banner-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.707-9.293a1 1 0 0 0-1.414-1.414L9 10.586 7.707 9.293a1 1 0 0 0-1.414 1.414l2 2a1 1 0 0 0 1.414 0l4-4Z" clip-rule="evenodd"/></svg>
                <span><?= h($notice) ?></span>
            </div>
            <button type="button" class="banner-dismiss" data-banner-dismiss aria-label="Dismiss notice">&times;</button>
        </div>
    <?php endif; ?>

    <?php
    switch ($view) {
        case 'dashboard':
            require __DIR__ . '/dashboard.php';
            break;
        case 'studies':
            require __DIR__ . '/studies.php';
            break;
        case 'study':
            if ($studyMissing) {
                require __DIR__ . '/missing.php';
            } else {
                require __DIR__ . '/study.php';
            }
            break;
        case 'tags':
            require __DIR__ . '/subjects.php';
            break;
        case 'account':
            require __DIR__ . '/account.php';
            break;
        case 'locations':
            require __DIR__ . '/locations.php';
            break;
    }
    pageEnd();
