    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> | ShelfIT</title>
        <link rel="stylesheet" href="<?= h($base) ?>assets/shelfit.css?v=<?= h($cssVersion) ?>">
        <script defer src="<?= h($base) ?>assets/shelfit.js?v=<?= h($jsVersion) ?>"></script>
    </head>
    <body>
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="site-header">
        <div class="shell site-bar">
            <a class="brand" href="<?= h($base) ?>index.php">
                <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 48 48"><rect width="48" height="48" rx="14" fill="currentColor"/><path d="M24 15c-7-5-13-5-17-3v22c5-2 11-1 17 4 6-5 12-6 17-4V12c-4-2-10-2-17 3Z" fill="#ffca58"/><path d="M24 16v21" stroke="#115c4d" stroke-width="2"/></svg></span>
                <span><strong>ShelfIT</strong><small>PLV CEIT Library</small></span>
            </a>
            <nav aria-label="Main navigation">
                <a href="<?= h($base) ?>index.php" <?= $staff ? '' : 'aria-current="page"' ?>>Catalog</a>
                <a href="<?= h($base) ?>subjects.php" <?= basename($_SERVER['SCRIPT_NAME']) === 'subjects.php' ? 'aria-current="page"' : '' ?>>Subjects</a>
                <a href="<?= h($base) ?>saved.php" <?= basename($_SERVER['SCRIPT_NAME']) === 'saved.php' ? 'aria-current="page"' : '' ?>>Saved</a>
                <?php if ($account !== null): ?>
                    <details class="account-dropdown" data-account-dropdown>
                        <summary>Staff <span aria-hidden="true">▾</span></summary>
                        <div class="account-dropdown-panel">
                            <a href="<?= h($base) ?>staff/index.php?view=dashboard">Overview</a>
                            <a href="<?= h($base) ?>staff/index.php?view=account">Your account</a>
                            <form method="post" action="<?= h($base) ?>staff/process.php">
                                <?php staffForm('logout'); ?>
                                <button type="submit">Sign out</button>
                            </form>
                        </div>
                    </details>
                <?php elseif ($student !== null): ?>
                    <details class="account-dropdown" data-account-dropdown>
                        <summary><?= h($student['display_name']) ?> <span aria-hidden="true">▾</span></summary>
                        <div class="account-dropdown-panel">
                            <a href="<?= h($base) ?>saved.php">Saved books</a>
                            <form method="post" action="<?= h($base) ?>account.php"><?php studentForm('student-logout'); ?><button type="submit">Sign out</button></form>
                        </div>
                    </details>
                <?php else: ?>
                    <a href="<?= h($base) ?>account.php">Sign in</a>
                <?php endif; ?>
                <?php if ($account === null): ?><a href="<?= h($base) ?>staff/index.php">Staff</a><?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="shell page" id="main">
