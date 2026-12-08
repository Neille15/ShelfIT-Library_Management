<?php
declare(strict_types=1);

function startStudentSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('shelfit_reader');
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_id(is_string($_COOKIE['shelfit_reader'] ?? null) ? $_COOKIE['shelfit_reader'] : '');
    session_start();
    $_SESSION['student_csrf'] ??= bin2hex(random_bytes(32));
}

function studentSession(): ?array
{
    startStudentSession();
    $id = id($_SESSION['student_id'] ?? null);
    if (!$id) {
        return null;
    }
    $student = query('SELECT id, email, display_name FROM student_users WHERE id = ?', [$id])->fetch();
    if (!$student) {
        unset($_SESSION['student_id']);
        return null;
    }
    return $student;
}

function studentForm(string $action): void
{
    startStudentSession();
    ?>
    <input type="hidden" name="csrf" value="<?= h($_SESSION['student_csrf']) ?>">
    <input type="hidden" name="action" value="<?= h($action) ?>">
    <?php
}

function validStudentCsrf(): bool
{
    startStudentSession();
    return hash_equals((string) ($_SESSION['student_csrf'] ?? ''), input($_POST, 'csrf'));
}

function studentAction(string $action, ?array &$student = null): never
{
    startStudentSession();
    if (!validStudentCsrf()) {
        throw new RuntimeException('This form expired. Reload the page and try again.');
    }

    if ($action === 'student-logout') {
        $_SESSION = [];
        session_destroy();
        redirect('index.php');
    }

    if ($action === 'saved-toggle') {
        $student = studentSession();
        $studyId = id($_POST['study_id'] ?? null);
        if (!$student || !$studyId) {
            redirect('account.php');
        }
        $existing = query('SELECT 1 FROM saved_studies WHERE student_id = ? AND study_id = ?', [$student['id'], $studyId])->fetchColumn();
        if ($existing) {
            query('DELETE FROM saved_studies WHERE student_id = ? AND study_id = ?', [$student['id'], $studyId]);
        } else {
            query('INSERT INTO saved_studies (student_id, study_id) VALUES (?, ?)', [$student['id'], $studyId]);
        }
        redirect(url('study.php', ['id' => $studyId]));
    }

    $email = strtolower(input($_POST, 'email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        throw new RuntimeException('Enter a valid email address.');
    }
    if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new RuntimeException('Use a password with at least 12 characters.');
    }

    if ($action === 'student-register') {
        $displayName = input($_POST, 'display_name');
        if ($displayName === '' || mb_strlen($displayName) > 120) {
            throw new RuntimeException('Enter your name.');
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        query('INSERT INTO student_users (email, display_name, password_hash) VALUES (?, ?, ?)', [$email, $displayName, $hash]);
        $studentId = (int) db()->lastInsertId();
    } elseif ($action === 'student-login') {
        $record = query('SELECT id, email, display_name, password_hash FROM student_users WHERE email = ?', [$email])->fetch();
        if (!$record || !password_verify($password, $record['password_hash'])) {
            throw new RuntimeException('The email or password is incorrect.');
        }
        $studentId = (int) $record['id'];
    } else {
        throw new RuntimeException('Unsupported reader action.');
    }

    session_regenerate_id(true);
    $_SESSION['student_id'] = $studentId;
    $_SESSION['student_csrf'] = bin2hex(random_bytes(32));
    redirect('index.php');
}

function savedStudyIds(int $studentId): array
{
    return array_map('intval', query('SELECT study_id FROM saved_studies WHERE student_id = ? ORDER BY saved_at DESC', [$studentId])->fetchAll(PDO::FETCH_COLUMN));
}
