<<<<<<< HEAD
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
=======
<?php
declare(strict_types=1);

$isStaffShell = defined('SHELFIT_STAFF_SHELL');
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$sessionNotice = '';
$sessionError = '';
if (!$isStaffShell && !$staff && session_status() === PHP_SESSION_ACTIVE) {
    $sessionNotice = is_string($_SESSION['notice'] ?? null) ? $_SESSION['notice'] : '';
    $sessionError = is_string($_SESSION['error'] ?? null) ? $_SESSION['error'] : '';
    unset($_SESSION['notice'], $_SESSION['error']);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> | ShelfIT</title>
    <link rel="stylesheet" href="<?= h($base) ?>assets/shelfit.css?v=<?= h($cssVersion) ?>">
    <script defer src="<?= h($base) ?>assets/shelfit.js?v=<?= h($jsVersion) ?>"></script>
</head>
<body<?= $isStaffShell ? ' class="staff-layout"' : '' ?>>
<a class="skip-link" href="#main">Skip to content</a>
<?php if (!$isStaffShell): ?>
>>>>>>> 3e7f9ad (feat(ui): implement HIG design system tokens, glass header, and staff sidebar shell (Phase 1))
    <header class="site-header">
        <div class="shell site-bar">
            <a class="brand" href="<?= h($base) ?>index.php">
                <span class="brand-mark" aria-hidden="true">📚</span>
                <span><strong>ShelfIT</strong><small>PLV CEIT Library</small></span>
            </a>
            <nav aria-label="Main navigation">
<<<<<<< HEAD
                <a href="<?= h($base) ?>index.php" <?= !$staff && $currentPage === 'index.php' ? 'aria-current="page"' : '' ?>>Catalog</a>
                <a href="<?= h($base) ?>subjects.php" <?= $currentPage === 'subjects.php' ? 'aria-current="page"' : '' ?>>Subjects</a>
                <a href="<?= h($base) ?>shelf-finder.php" <?= $currentPage === 'shelf-finder.php' ? 'aria-current="page"' : '' ?>>Shelf Finder</a>
=======
                <a class="header-nav-link" href="<?= h($base) ?>index.php" <?= !$staff && in_array($currentScript, ['index.php', 'study.php', ''], true) ? 'aria-current="page"' : '' ?>>Catalog</a>
                <a class="header-nav-link" href="<?= h($base) ?>subjects.php" <?= $currentScript === 'subjects.php' ? 'aria-current="page"' : '' ?>>Subjects</a>
                <a class="header-nav-link" href="<?= h($base) ?>saved.php" <?= $currentScript === 'saved.php' ? 'aria-current="page"' : '' ?>>Saved</a>
>>>>>>> 3e7f9ad (feat(ui): implement HIG design system tokens, glass header, and staff sidebar shell (Phase 1))
                <?php if ($account !== null): ?>
                    <details class="account-dropdown" data-account-dropdown>
                        <summary>Staff</summary>
                        <div class="account-dropdown-panel">
                            <a href="<?= h($base) ?>staff/index.php?view=dashboard">Overview</a>
                            <a href="<?= h($base) ?>staff/index.php?view=account" <?= input($_GET, 'view') === 'account' ? 'aria-current="page"' : '' ?>>Your account</a>
                            <form method="post" action="<?= h($base) ?>staff/process.php">
                                <?php staffForm('logout'); ?>
                                <button type="submit">Sign out</button>
                            </form>
                        </div>
                    </details>
<<<<<<< HEAD
                <?php endif; ?>
                <?php if ($account === null): ?><a href="<?= h($base) ?>staff/index.php" <?= $staff ? 'aria-current="page"' : '' ?>>Staff</a><?php endif; ?>
=======
                <?php elseif ($student !== null): ?>
                    <details class="account-dropdown" data-account-dropdown>
                        <summary><?= h($student['display_name']) ?> <span aria-hidden="true">▾</span></summary>
                        <div class="account-dropdown-panel">
                            <a href="<?= h($base) ?>saved.php">Saved books</a>
                            <form method="post" action="<?= h($base) ?>account.php">
                                <?php studentForm('student-logout'); ?>
                                <button type="submit">Sign out</button>
                            </form>
                        </div>
                    </details>
                <?php else: ?>
                    <a class="header-nav-link" href="<?= h($base) ?>account.php" <?= $currentScript === 'account.php' ? 'aria-current="page"' : '' ?>>Sign in</a>
                <?php endif; ?>
                <?php if ($account === null): ?>
                    <a class="btn btn-subtle btn-sm" href="<?= h($base) ?>staff/index.php" <?= $staff ? 'aria-current="page"' : '' ?>>Staff Portal</a>
                <?php endif; ?>
>>>>>>> 3e7f9ad (feat(ui): implement HIG design system tokens, glass header, and staff sidebar shell (Phase 1))
            </nav>
        </div>
    </header>
    <main class="shell page" id="main">
    <?php if ($sessionError !== ''): ?>
        <div class="error-banner" role="alert" aria-live="polite" aria-atomic="true" data-banner>
            <div class="banner-content">
                <svg class="banner-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm-.75-11.25a.75.75 0 0 1 1.5 0v4.5a.75.75 0 0 1-1.5 0v-4.5Zm.75 7.5a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>
                <span><?= h($sessionError) ?></span>
            </div>
            <button type="button" class="banner-dismiss" data-banner-dismiss aria-label="Dismiss error">&times;</button>
        </div>
    <?php endif; ?>
    <?php if ($sessionNotice !== ''): ?>
        <div class="notice-banner" role="status" aria-live="polite" aria-atomic="true" data-banner>
            <div class="banner-content">
                <svg class="banner-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.707-9.293a1 1 0 0 0-1.414-1.414L9 10.586 7.707 9.293a1 1 0 0 0-1.414 1.414l2 2a1 1 0 0 0 1.414 0l4-4Z" clip-rule="evenodd"/></svg>
                <span><?= h($sessionNotice) ?></span>
            </div>
            <button type="button" class="banner-dismiss" data-banner-dismiss aria-label="Dismiss notice">&times;</button>
        </div>
    <?php endif; ?>
<?php endif; ?>
