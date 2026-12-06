<?php
declare(strict_types=1);
pageStart('Forgot password', '../', true);
?>
<section class="auth-page">
    <div class="panel auth-mini">
        <span class="badge badge-warning">Staff recovery</span>
        <div class="auth-form-heading">
            <h1>Forgot password?</h1>
            <p>Use an unused recovery code saved from your Account &amp; Security page to choose a new password.</p>
        </div>
        <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <form method="post" action="process.php" class="auth-form stack" data-validate>
            <?php staffForm('recovery-code-reset'); ?>
            <label>Username
                <input name="username" autocomplete="username" autocapitalize="none" spellcheck="false"
                    maxlength="64" value="<?= h(input($_POST, 'username')) ?>" required>
            </label>
            <label>Recovery code
                <input name="recovery_code" autocomplete="off" spellcheck="false" autocapitalize="characters"
                    maxlength="64" required>
            </label>
            <div class="stack password-control">
                <label for="forgot-new-password">New password</label>
                <div class="password-field">
                    <input id="forgot-new-password" type="password" name="new_password"
                        autocomplete="new-password" minlength="12" required>
                    <button type="button" class="btn btn-subtle btn-sm" data-password-toggle="forgot-new-password"
                        aria-controls="forgot-new-password" aria-label="Show password" aria-pressed="false" hidden>Show</button>
                </div>
            </div>
            <div class="stack password-control">
                <label for="forgot-confirm-password">Confirm password</label>
                <div class="password-field">
                    <input id="forgot-confirm-password" type="password" name="confirm_password"
                        autocomplete="new-password" minlength="12" required>
                    <button type="button" class="btn btn-subtle btn-sm" data-password-toggle="forgot-confirm-password"
                        aria-controls="forgot-confirm-password" aria-label="Show password" aria-pressed="false" hidden>Show</button>
                </div>
            </div>
            <button class="btn btn-primary auth-submit" type="submit">Update password</button>
            <p class="auth-note">Use at least 12 characters and at most 72 bytes. Each recovery code works once.</p>
        </form>
        <details>
            <summary>Lost your recovery codes?</summary>
            <p class="muted">Ask the person who manages this server to generate a private recovery link for your staff username. If you manage the server, follow the password recovery steps in the project README.</p>
        </details>
        <div class="auth-inline-links">
            <a href="index.php">Back to staff sign in</a>
            <a href="../account.php">Reader sign in</a>
        </div>
    </div>
</section>
<?php pageEnd(); ?>
