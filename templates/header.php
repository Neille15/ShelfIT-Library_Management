    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> | ShelfIT</title>
        <link rel="stylesheet" href="<?= h($base) ?>assets/shelfit.css?v=<?= h($cssVersion) ?>">
        <script defer src="<?= h($base) ?>assets/shelfit.js?v=<?= h($jsVersion) ?>"></script>
    </head>
    <body<?= $bodyClass !== '' ? ' class="' . h($bodyClass) . '"' : '' ?>>
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="site-header">
        <div class="shell site-bar">
            <a class="brand" href="<?= h($base) ?>index.php">
                <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 48 48"><rect width="48" height="48" rx="14" fill="currentColor"/><path d="M24 15c-7-5-13-5-17-3v22c5-2 11-1 17 4 6-5 12-6 17-4V12c-4-2-10-2-17 3Z" fill="#ffca58"/><path d="M24 16v21" stroke="#115c4d" stroke-width="2"/></svg></span>
                <span><strong>ShelfIT</strong><small>PLV CEIT Library</small></span>
            </a>
            <nav aria-label="Main navigation">
                <a href="<?= h($base) ?>index.php" <?= !$staff && $currentPage === 'index.php' ? 'aria-current="page"' : '' ?>>Catalog</a>
                <a href="<?= h($base) ?>subjects.php" <?= $currentPage === 'subjects.php' ? 'aria-current="page"' : '' ?>>Subjects</a>
                <a href="<?= h($base) ?>shelf-finder.php" <?= $currentPage === 'shelf-finder.php' ? 'aria-current="page"' : '' ?>>Shelf Finder</a>
                <?php if ($account !== null): ?>
                    <details class="account-dropdown" data-account-dropdown>
                        <summary>Staff</summary>
                        <div class="account-dropdown-panel">
                            <a href="<?= h($base) ?>staff/index.php?view=dashboard">Overview</a>
                            <a href="<?= h($base) ?>staff/index.php?view=account">Your account</a>
                            <form method="post" action="<?= h($base) ?>staff/process.php">
                                <?php staffForm('logout'); ?>
                                <button type="submit">Sign out</button>
                            </form>
                        </div>
                    </details>
                <?php endif; ?>
                <?php if ($account === null): ?><a href="<?= h($base) ?>staff/index.php" <?= $staff ? 'aria-current="page"' : '' ?>>Staff</a><?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="shell page" id="main">
