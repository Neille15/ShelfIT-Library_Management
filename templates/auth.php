<?php
declare(strict_types=1);

/*
 * Shared sign-in experience for readers and library staff.
 *
 * Included with a small set of variables so the same page can be rendered
 * from the public sign-in entry point and from the staff processor after a
 * failed sign-in attempt.
 */
$authRole = $authRole ?? 'student';
$authBase = $authBase ?? '';
$authRegister = (bool) ($authRegister ?? false);
$authError = $authError ?? '';
$authNotice = $authNotice ?? '';
$authStudentAction = $authStudentAction ?? 'account.php';
$authStaffAction = $authStaffAction ?? $authBase . 'staff/process.php';
$authStudentHref = $authStudentHref ?? $authBase . 'account.php';
$authStaffHref = $authStaffHref ?? $authBase . 'account.php?role=staff';
$authForgotHref = $authForgotHref ?? $authBase . 'staff/forgot.php';
$authStaffToken = $authStaffToken ?? '';
$authHomeHref = $authBase !== '' ? $authBase : './';
$authUnified = (bool) ($authUnified ?? false);

$isStaff = $authRole === 'staff';
$pageTitle = $authUnified ? 'Sign in' : ($isStaff ? 'Staff sign in' : ($authRegister ? 'Create student account' : 'Student sign in'));

$asideCopy = $isStaff
    ? [
        'eyebrow' => 'Staff workspace',
        'title' => 'Run the library from one calm workspace.',
        'text' => 'Sign in to maintain the catalog, map physical copies, and keep every record ready for students and faculty.',
        'benefits' => [
            'Maintain books, theses, and capstones',
            'Assign copies to cabinets and shelves',
            'Manage recovery codes and account security',
        ],
    ]
    : [
        'eyebrow' => 'PLV CEIT Library',
        'title' => 'Your next read is already on the shelf.',
        'text' => 'Save titles, follow subjects you care about, and go straight to the exact cabinet and shelf.',
        'benefits' => [
            'Save titles to your personal shelf',
            'See exact cabinet and shelf locations',
            'Keep your list in sync on any device',
        ],
    ];

$formHeading = $isStaff
    ? 'Staff sign in'
    : ($authRegister ? 'Create your reader account' : 'Welcome back, reader');
$formText = $isStaff
    ? 'Use your library staff credentials to open the catalog workspace.'
    : ($authRegister
        ? 'Save favorites and pick up right where you left off.'
        : 'Sign in to save titles and keep your shelf in sync.');

pageStart($pageTitle, $authBase, $isStaff);
?>
<section class="auth-page" aria-labelledby="auth-page-title">
    <div class="auth-card">
        <aside class="auth-aside">
            <div class="auth-aside-top">
                <span class="auth-eyebrow">
                    <span class="brand-mark" aria-hidden="true">📚</span>
                    <?= h($asideCopy['eyebrow']) ?>
                </span>
                <h1 id="auth-page-title"><?= h($asideCopy['title']) ?></h1>
                <p class="auth-lead"><?= h($asideCopy['text']) ?></p>
            </div>

            <ul class="auth-benefits" aria-label="What you can do">
                <?php foreach ($asideCopy['benefits'] as $benefit): ?>
                    <li>
                        <span class="auth-benefit-icon" aria-hidden="true">
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5.25 10.25 3 3 6.5-6.5"/>
                            </svg>
                        </span>
                        <span><?= h($benefit) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="auth-aside-foot">
                <span class="auth-aside-label">Library hours</span>
                <strong>Mon – Fri · 8:00 AM – 5:00 PM</strong>
                <span>Saturday · 8:00 AM – 12:00 PM</span>
            </div>
        </aside>

        <div class="auth-main">
            <?php if (!$authUnified): ?><nav class="auth-switch" aria-label="Choose account type">
                <a class="auth-switch-link" href="<?= h($authStudentHref) ?>" <?= !$isStaff ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 10.25a3.25 3.25 0 1 0 0-6.5 3.25 3.25 0 0 0 0 6.5Zm-5.5 6a5.5 5.5 0 0 1 11 0"/>
                    </svg>
                    <span>Reader</span>
                </a>
                <a class="auth-switch-link" href="<?= h($authStaffHref) ?>" <?= $isStaff ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <rect x="3.25" y="6" width="13.5" height="10.25" rx="2"/>
                        <path stroke-linecap="round" d="M7.25 6V4.75A1.5 1.5 0 0 1 8.75 3.25h2.5a1.5 1.5 0 0 1 1.5 1.5V6M3.25 10h13.5"/>
                    </svg>
                    <span>Staff</span>
                </a>
            </nav><?php endif; ?>

            <header class="auth-form-heading">
                <span class="badge <?= $authUnified ? 'badge-success' : ($isStaff ? 'badge-success' : 'badge-info') ?>">
                    <?= $authUnified ? 'Library access' : ($isStaff ? 'Staff access' : ($authRegister ? 'New reader' : 'Reader account')) ?>
                </span>
                <h2><?= $authUnified ? 'Sign in to ShelfIT' : h($formHeading) ?></h2>
                <p><?= $authUnified ? 'Use your reader email or staff username with your password.' : h($formText) ?></p>
            </header>

            <?php if ($authNotice !== ''): ?>
                <p class="notice" role="status"><?= h($authNotice) ?></p>
            <?php endif; ?>
            <?php if ($authError !== ''): ?>
                <p class="error" role="alert"><?= h($authError) ?></p>
            <?php endif; ?>

            <?php if ($authUnified): ?>
                <form method="post" action="account.php" class="auth-form stack" data-validate>
                    <input type="hidden" name="csrf" value="<?= h($authStaffToken) ?>">
                    <label>
                        Email or username
                        <input name="identifier" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="254"
                            value="<?= h(input($_POST, 'identifier')) ?>" required>
                    </label>
                    <div class="stack password-control">
                        <label for="auth-unified-password">Password</label>
                        <div class="password-field">
                            <input id="auth-unified-password" type="password" name="password" autocomplete="current-password" required>
                            <button type="button" class="btn btn-subtle btn-sm" data-password-toggle="auth-unified-password" aria-controls="auth-unified-password" aria-label="Show password" aria-pressed="false" hidden>Show</button>
                        </div>
                    </div>
                    <button class="btn btn-primary auth-submit" type="submit">Sign in</button>
                </form>
                <div class="auth-inline-links">
                    <a href="<?= h($authForgotHref) ?>">Forgot staff password?</a>
                </div>
            <?php elseif ($isStaff): ?>
                <form method="post" action="<?= h($authStaffAction) ?>" class="auth-form stack" data-validate>
                    <input type="hidden" name="csrf" value="<?= h($authStaffToken) ?>">
                    <input type="hidden" name="action" value="login">
                    <label>
                        Username
                        <input name="username" autocomplete="username" autocapitalize="none" spellcheck="false"
                            maxlength="64" value="<?= h($authUsername ?? input($_POST, 'username')) ?>" required>
                    </label>
                    <div class="stack password-control">
                        <label for="auth-staff-password">Password</label>
                        <div class="password-field">
                            <input id="auth-staff-password" type="password" name="password"
                                autocomplete="current-password" required>
                            <button type="button" class="btn btn-subtle btn-sm" data-password-toggle="auth-staff-password"
                                aria-controls="auth-staff-password" aria-label="Show password" aria-pressed="false" hidden>Show</button>
                        </div>
                    </div>
                    <button class="btn btn-primary auth-submit" type="submit">Sign in to workspace</button>
                </form>
                <div class="auth-inline-links">
                    <a href="<?= h($authForgotHref) ?>">Forgot password?</a>
                    <a href="<?= h($authBase) ?>staff/index.php">Already signed in? Open workspace</a>
                </div>
                <p class="auth-note">Staff accounts are created by the library administrator. Ask at the CEIT library desk if you need access.</p>
            <?php elseif ($authRegister): ?>
                <form method="post" action="<?= h($authStudentAction) ?>" class="auth-form stack" data-validate>
                    <?php studentForm('student-register'); ?>
                    <label>
                        Your name
                        <input name="display_name" autocomplete="name" maxlength="120"
                            value="<?= h(input($_POST, 'display_name')) ?>" required>
                    </label>
                    <label>
                        Email
                        <input name="email" type="email" autocomplete="email" maxlength="254"
                            value="<?= h(input($_POST, 'email')) ?>" required>
                    </label>
                    <div class="stack password-control">
                        <label for="auth-register-password">Password</label>
                        <div class="password-field">
                            <input id="auth-register-password" type="password" name="password"
                                autocomplete="new-password" minlength="12" required>
                            <button type="button" class="btn btn-subtle btn-sm" data-password-toggle="auth-register-password"
                                aria-controls="auth-register-password" aria-label="Show password" aria-pressed="false" hidden>Show</button>
                        </div>
                    </div>
                    <p class="auth-note">Use at least 12 characters. Your email is only used to sign in.</p>
                    <button class="btn btn-primary auth-submit" type="submit">Create account</button>
                </form>
                <div class="auth-inline-links">
                    <span class="muted">Already have an account?</span>
                    <a href="<?= h($authStudentHref) ?>">Sign in instead</a>
                </div>
            <?php else: ?>
                <form method="post" action="<?= h($authStudentAction) ?>" class="auth-form stack" data-validate>
                    <?php studentForm('student-login'); ?>
                    <label>
                        Email
                        <input name="email" type="email" autocomplete="email" inputmode="email" maxlength="254"
                            value="<?= h(input($_POST, 'email')) ?>" required>
                    </label>
                    <div class="stack password-control">
                        <label for="auth-student-password">Password</label>
                        <div class="password-field">
                            <input id="auth-student-password" type="password" name="password"
                                autocomplete="current-password" required>
                            <button type="button" class="btn btn-subtle btn-sm" data-password-toggle="auth-student-password"
                                aria-controls="auth-student-password" aria-label="Show password" aria-pressed="false" hidden>Show</button>
                        </div>
                    </div>
                    <button class="btn btn-primary auth-submit" type="submit">Sign in</button>
                </form>
                <div class="auth-inline-links">
                    <span class="muted">New to ShelfIT?</span>
                    <a href="<?= h($authStudentHref) ?>?view=register">Create an account</a>
                </div>
                <p class="auth-note">Reader accounts keep a personal list of saved books, theses, and capstones.</p>
            <?php endif; ?>

            <div class="auth-foot">
                <a href="<?= h($authBase) ?>catalog.php">Continue browsing the catalog</a>
                <a href="<?= h($authHomeHref) ?>">Back to home</a>
            </div>
        </div>
    </div>
</section>
<?php pageEnd(); ?>
