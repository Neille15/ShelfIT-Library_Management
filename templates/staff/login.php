<?php
declare(strict_types=1);

pageStart('Staff sign in', '../', true, bodyClass: 'staff-sign-in-page');
$success = $_SESSION['password_reset_notice'] ?? '';
unset($_SESSION['password_reset_notice']);
?>
<section class="panel staff-sign-in-card<?= $error === '' && $success === '' ? ' staff-sign-in-card-enter' : '' ?>" aria-labelledby="staff-sign-in-title">
    <h1 id="staff-sign-in-title">Staff sign in</h1>
    <form method="post" action="process.php" class="stack staff-sign-in-form" data-validate>
        <?php staffForm('login'); ?>
        <?php if ($success): ?><p class="notice" role="status"><?= h($success) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <label>Username <input name="username" autocomplete="username" maxlength="64" value="<?= h(input($_POST, 'username')) ?>" required></label>
        <div class="stack password-control">
            <label for="login-password">Password</label>
            <div class="password-field">
                <input id="login-password" type="password" name="password" autocomplete="current-password" required>
                <button type="button" data-password-toggle="login-password" aria-controls="login-password" aria-label="Show password" aria-pressed="false" hidden>Show</button>
            </div>
        </div>
        <button class="primary" type="submit">Sign in</button>
        <p class="staff-sign-in-help"><a href="forgot.php">Forgot password?</a></p>
    </form>
</section>
<?php pageEnd(); ?>
