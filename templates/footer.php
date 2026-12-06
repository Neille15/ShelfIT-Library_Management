<?php
$footerBase = (string) ($GLOBALS['shelfit_base'] ?? '');
$footerStudent = $GLOBALS['student'] ?? null;
$footerIsStaffShell = defined('SHELFIT_STAFF_SHELL');
$footerIsStaff = $footerIsStaffShell || !empty($GLOBALS['shelfit_staff']);
$footerHome = $footerBase !== '' ? $footerBase : './';
$footerAccountHref = $footerBase . ($footerIsStaff ? 'staff/index.php?view=account' : 'account.php');
$footerAccountLabel = $footerIsStaff
    ? ($footerIsStaffShell ? 'Account & security' : 'Staff sign in')
    : ($footerStudent !== null ? 'Your account' : 'Sign in');
?>
    </main>
    <footer class="site-footer">
        <div class="shell footer-main">
            <div class="footer-identity">
                <a class="brand footer-brand" href="<?= h($footerHome) ?>">
                    <span class="brand-mark" aria-hidden="true">📚</span>
                    <span><strong>ShelfIT</strong><small>PLV CEIT Library</small></span>
                </a>
                <p class="footer-blurb">
                    A digital catalog for books, theses, and capstone projects from the College of
                    Engineering &amp; Information Technology, with shelf locations mapped for quick retrieval.
                </p>
            </div>

            <nav class="footer-nav" aria-label="Footer navigation">
                <div class="footer-col">
                    <h2 class="footer-heading">Explore</h2>
                    <ul class="footer-links">
                        <li><a href="<?= h($footerBase) ?>catalog.php">Catalog</a></li>
                        <li><a href="<?= h($footerBase) ?>subjects.php">Subjects</a></li>
                        <li><a href="<?= h($footerBase) ?>catalog.php?kind=book">Books</a></li>
                        <li><a href="<?= h($footerBase) ?>catalog.php?kind=study">Theses &amp; capstones</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h2 class="footer-heading">Your account</h2>
                    <ul class="footer-links">
                        <li><a href="<?= h($footerBase) ?>saved.php">Saved books</a></li>
                        <li><a href="<?= h($footerAccountHref) ?>"><?= h($footerAccountLabel) ?></a></li>
                        <?php if ($footerIsStaffShell): ?>
                            <li><a href="<?= h($footerBase) ?>staff/index.php">Workspace overview</a></li>
                        <?php else: ?>
                            <li><a href="<?= h($footerBase) ?>account.php?role=staff">Staff portal</a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="footer-col">
                    <h2 class="footer-heading">Visit the library</h2>
                    <ul class="footer-links">
                        <li><a href="<?= h($footerBase) ?>index.php#library-hours">Hours &amp; location</a></li>
                        <li><a href="<?= h($footerBase) ?>catalog.php?kind=study">Shelf locator</a></li>
                        <li><a href="<?= h($footerBase) ?>catalog.php">Search the collection</a></li>
                        <li><a href="<?= h($footerHome) ?>">Home</a></li>
                    </ul>
                </div>
            </nav>
        </div>

        <div class="shell footer-bottom">
            <p>&copy; <?= date('Y') ?> PLV CEIT Library &middot; ShelfIT</p>
            <ul class="footer-legal">
                <li>Pamantasan ng Lungsod ng Valenzuela</li>
                <li>CEIT Building, Library Desk</li>
            </ul>
            <a class="footer-top" href="#main">Back to top <span aria-hidden="true">↑</span></a>
        </div>
    </footer>
    </body>
    </html>
