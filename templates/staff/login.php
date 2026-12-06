<?php
declare(strict_types=1);

/*
 * Staff sign-in wrapper. The actual markup lives in the shared auth page so
 * readers and staff get the same, consistent sign-in experience.
 */
$authRole = 'staff';
$authBase ??= '../';
$authStaffAction ??= 'process.php';
$authStaffHref ??= 'index.php';
$authStudentHref ??= '../account.php';
$authForgotHref ??= 'forgot.php';
$authStaffToken ??= staffLoginToken();
$authUsername ??= $_SESSION['login_username'] ?? input($_POST, 'username');
unset($_SESSION['login_username']);
$authError ??= $_SESSION['login_error'] ?? $error ?? '';
unset($_SESSION['login_error']);
$authNotice ??= $_SESSION['password_reset_notice'] ?? '';
unset($_SESSION['password_reset_notice']);

require __DIR__ . '/../auth.php';
