<?php
declare(strict_types=1);

require __DIR__ . '/../app/catalog.php';
require_once __DIR__ . '/../app/staff.php';

$error = '';

// One public login form accepts a reader email or a staff username. The
// credential shape determines the account flow, so readers no longer need to
// choose an account tab before signing in.
startStaffSession();
$error = is_string($_SESSION['login_error'] ?? null) ? $_SESSION['login_error'] : '';
if (isset($_SESSION['login_username'])) {
    $_POST['identifier'] = $_SESSION['login_username'];
}
unset($_SESSION['login_error'], $_SESSION['login_username']);
$student = null;
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (signedInStaff()) {
        redirect('staff/index.php?view=dashboard');
    }

    // A browser Back navigation can revisit the login URL after a successful
    // reader sign-in. Reuse the reader session instead of showing the form.
    session_write_close();
    startStudentSession();
    $student = studentSession();
    if ($student) {
        redirect('saved.php');
    }
    session_write_close();
    startStaffSession();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = input($_POST, 'action');
    $identifier = input($_POST, 'identifier');
    try {
        if ($action === 'student-logout' || str_contains($identifier, '@')) {
            session_write_close();
            startStudentSession();
            $_SESSION['student_csrf'] = input($_POST, 'csrf');
            if ($action === 'student-logout') {
                studentAction($action, $student);
            }
            $_POST['email'] = $identifier;
            studentAction('student-login', $student);
        } else {
            $_POST['username'] = $identifier;
            if (!validStaffLoginToken()) {
                throw new RuntimeException('This form expired. Reload the page and try again.');
            }
            $error = attemptStaffLogin('staff/index.php?view=dashboard');
        }
    } catch (Throwable $exception) {
        $error = ($exception instanceof PDOException && ($exception->errorInfo[1] ?? null) === 1062)
            ? 'An account already uses that email.' : $exception->getMessage();
        http_response_code(422);
        if (session_name() === 'shelfit_reader') {
            session_write_close();
            startStaffSession();
        }
    }
}

$authUnified = true;
$authBase = '';
$authError = $error;
$authStaffToken = staffLoginToken();
$authForgotHref = 'staff/forgot.php';
require __DIR__ . '/../templates/auth.php';
