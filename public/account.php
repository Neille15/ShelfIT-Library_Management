<?php
declare(strict_types=1);
require __DIR__ . '/../app/catalog.php';
$student = studentSession();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        studentAction(input($_POST, 'action'), $student);
    } catch (Throwable $exception) {
        $error = ($exception instanceof PDOException && ($exception->errorInfo[1] ?? null) === 1062)
            ? 'An account already uses that email.' : $exception->getMessage();
        http_response_code(422);
    }
}
if ($student) {
    redirect('saved.php');
}
$register = input($_GET, 'view') === 'register' || input($_POST, 'action') === 'student-register';
pageStart($register ? 'Create student account' : 'Student sign in');
?>
<section class="hero"><h1><?= $register ? 'Save your favorite reads' : 'Welcome back, reader' ?></h1><p>Sign in to keep a personal list of books and studies.</p></section>
<form method="post" class="panel stack narrow" data-validate>
    <?php studentForm($register ? 'student-register' : 'student-login'); ?>
    <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <?php if ($register): ?><label>Your name <input name="display_name" autocomplete="name" maxlength="120" required value="<?= h(input($_POST, 'display_name')) ?>"></label><?php endif; ?>
    <label>Email <input name="email" type="email" autocomplete="email" maxlength="254" required value="<?= h(input($_POST, 'email')) ?>"></label>
    <label>Password <input name="password" type="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" minlength="<?= $register ? 12 : 1 ?>" required></label>
    <?php if ($register): ?><p class="muted">Use at least 12 characters.</p><?php endif; ?>
    <button class="primary" type="submit"><?= $register ? 'Create account' : 'Sign in' ?></button>
    <p><?php if ($register): ?>Already have an account? <a href="account.php">Sign in</a><?php else: ?>New to ShelfIT? <a href="account.php?view=register">Create an account</a><?php endif; ?></p>
</form>
<?php pageEnd(); ?>
