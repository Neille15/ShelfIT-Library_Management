<?php
declare(strict_types=1);
pageStart('Reset password', '../', true);
?>
<section class="auth-page">
    <div class="panel auth-mini">
        <?php if ($canReset): ?>
            <span class="badge badge-info">Secure reset link</span>
            <div class="auth-form-heading">
                <h1>Choose a new password</h1>
                <p>Your recovery link was verified. Pick a strong password to finish signing back in.</p>
            </div>
            <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
            <form method="post" action="process.php" class="auth-form stack" data-validate>
                <?php staffForm('password-reset'); ?>
                <div class="stack password-control">
                    <label for="reset-new-password">New password</label>
                    <div class="password-field">
                        <input id="reset-new-password" type="password" name="new_password"
                            autocomplete="new-password" minlength="12" required>
                        <button type="button" class="btn btn-subtle btn-sm" data-password-toggle="reset-new-password"
                            aria-controls="reset-new-password" aria-label="Show password" aria-pressed="false" hidden>Show</button>
                    </div>
                </div>
                <div class="stack password-control">
                    <label for="reset-confirm-password">Confirm password</label>
                    <div class="password-field">
                        <input id="reset-confirm-password" type="password" name="confirm_password"
                            autocomplete="new-password" minlength="12" required>
                        <button type="button" class="btn btn-subtle btn-sm" data-password-toggle="reset-confirm-password"
                            aria-controls="reset-confirm-password" aria-label="Show password" aria-pressed="false" hidden>Show</button>
                    </div>
                </div>
                <button class="btn btn-primary auth-submit" type="submit">Update password</button>
                <p class="auth-note">Use at least 12 characters and at most 72 bytes.</p>
            </form>
            <div class="auth-inline-links">
                <a href="index.php">Back to staff sign in</a>
                <a href="../account.php">Reader sign in</a>
            </div>
        <?php else: ?>
            <span class="badge badge-danger">Link unavailable</span>
            <div class="auth-form-heading">
                <h1>This link is invalid or expired</h1>
                <p>Generate a new recovery link from the server terminal, or ask the person who manages this server for help.</p>
            </div>
            <p class="error" role="alert">This recovery link is invalid or expired. Generate a new link from the server terminal.</p>
            <div class="auth-inline-links">
                <a href="forgot.php">Password recovery instructions</a>
                <a href="index.php">Back to staff sign in</a>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php pageEnd(); ?>
