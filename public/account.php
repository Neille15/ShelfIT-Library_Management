<?php
declare(strict_types=1);

require __DIR__ . '/../app/catalog.php';

$student = studentSession();
$role = input($_GET, 'role') === 'staff' ? 'staff' : 'student';
$error = '';

// Student credentials are posted back to this page. The staff form posts to
// the staff processor so each account type keeps its own session and limits.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = 'student';
    try {
        studentAction(input($_POST, 'action'), $student);
    } catch (Throwable $exception) {
        $error = ($exception instanceof PDOException && ($exception->errorInfo[1] ?? null) === 1062)
            ? 'An account already uses that email.' : $exception->getMessage();
        http_response_code(422);
    }
}

if ($role === 'student' && $student) {
    redirect('saved.php');
}

if ($role === 'staff') {
    require_once __DIR__ . '/../app/staff/login-token.php';

    $authBase = '';
    $authStaffAction = 'staff/process.php';
    $authStaffHref = 'account.php?role=staff';
    $authStudentHref = 'account.php';
    $authForgotHref = 'staff/forgot.php';
    $authStaffToken = staffLoginToken();
    $authError = $error;

    require __DIR__ . '/../templates/staff/login.php';
    exit;
}

$register = input($_GET, 'view') === 'register' || input($_POST, 'action') === 'student-register';

$authRole = 'student';
$authBase = '';
$authRegister = $register;
$authError = $error;
$authStudentAction = 'account.php';
$authStaffAction = 'staff/process.php';
$authStudentHref = 'account.php';
$authStaffHref = 'account.php?role=staff';
$authForgotHref = 'staff/forgot.php';

require __DIR__ . '/../templates/auth.php';
