<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

const STUDY_TYPES = ['Thesis', 'Capstone'];
const PAGE_SIZE = 20;

function catalogFilters(array $source): array
{
    $year = id($source['year'] ?? null);
    $type = input($source, 'type');
    return [
        'q' => mb_substr(input($source, 'q'), 0, 150),
        'kind' => in_array(input($source, 'kind'), ['book', 'study'], true) ? input($source, 'kind') : '',
        'program' => mb_substr(input($source, 'program'), 0, 120),
        'year' => $year >= 1900 && $year <= 2199 ? $year : null,
        'type' => in_array($type, STUDY_TYPES, true) ? $type : '',
        'tag' => id($source['tag'] ?? null) ?: null,
        'page' => id($source['page'] ?? null) ?: 1,
    ];
}

function catalogResults(array &$filters): array
{
    $where = ['s.archived_at IS NULL'];
    $params = [];
    if ($filters['kind'] === 'book') {
        $where[] = "s.record_kind = 'book'";
    } elseif ($filters['kind'] === 'study') {
        $where[] = "s.record_kind = 'study'";
    }
    $columns = ['program' => 'program', 'year' => 'academic_year', 'type' => 'study_type'];
    foreach ($columns as $filter => $column) {
        if ($filters[$filter] !== '' && $filters[$filter] !== null) {
            $where[] = "s.$column = ?";
            $params[] = $filters[$filter];
        }
    }
    if ($filters['tag'] !== null) {
        $where[] = 'EXISTS (SELECT 1 FROM study_tags st WHERE st.study_id = s.id AND st.tag_id = ?)';
        $params[] = $filters['tag'];
    }
    foreach (preg_split('/\s+/u', $filters['q'], -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
        $like = '%' . strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "(s.title LIKE ? ESCAPE '!' OR s.authors LIKE ? ESCAPE '!'
            OR s.isbn LIKE ? ESCAPE '!' OR s.publisher LIKE ? ESCAPE '!'
            OR s.adviser LIKE ? ESCAPE '!' OR EXISTS (
                SELECT 1 FROM study_tags st JOIN tags t ON t.id = st.tag_id
                WHERE st.study_id = s.id AND t.name LIKE ? ESCAPE '!'
            ))";
        array_push($params, $like, $like, $like, $like, $like, $like);
    }
    $clause = implode(' AND ', $where);
    $total = (int) query("SELECT COUNT(*) FROM studies s WHERE $clause", $params)->fetchColumn();
    $pages = max(1, (int) ceil($total / PAGE_SIZE));
    $filters['page'] = min($filters['page'], $pages);
    $offset = ($filters['page'] - 1) * PAGE_SIZE;
    $rows = query("SELECT s.id, s.title, s.authors, s.program, s.academic_year, s.study_type,
            s.record_kind, s.publisher, s.publication_year, s.cover_url
        FROM studies s WHERE $clause
        ORDER BY s.academic_year DESC, s.title, s.id
        LIMIT ? OFFSET ?", [...$params, PAGE_SIZE, $offset])->fetchAll();
    return [$rows, $total, $pages];
}

function studyTags(int $studyId): array
{
    return query('SELECT t.id, t.name FROM tags t JOIN study_tags st ON st.tag_id = t.id
        WHERE st.study_id = ? ORDER BY t.name', [$studyId])->fetchAll();
}

function studyCopies(int $studyId): array
{
    return query('SELECT cp.*, sh.label AS shelf_label, c.id AS cabinet_id, c.label AS cabinet_label,
        sec.id AS section_id, sec.label AS section_label
        FROM copies cp
        LEFT JOIN shelves sh ON sh.id = cp.shelf_id
        LEFT JOIN cabinets c ON c.id = sh.cabinet_id
        LEFT JOIN sections sec ON sec.id = c.section_id
        WHERE cp.study_id = ? ORDER BY cp.copy_code, cp.id', [$studyId])->fetchAll();
}

function locations(): array
{
    return [
        'sections' => query('SELECT * FROM sections ORDER BY sort_order, label, id')->fetchAll(),
        'cabinets' => query('SELECT c.*, sec.label AS section_label FROM cabinets c
            JOIN sections sec ON sec.id = c.section_id ORDER BY sec.sort_order, sec.label, c.sort_order, c.label, c.id')->fetchAll(),
        'shelves' => query('SELECT sh.*, c.label AS cabinet_label, c.section_id, sec.label AS section_label
            FROM shelves sh JOIN cabinets c ON c.id = sh.cabinet_id JOIN sections sec ON sec.id = c.section_id
            ORDER BY sec.sort_order, sec.label, c.sort_order, c.label, sh.sort_order, sh.label, sh.id')->fetchAll(),
    ];
}

function locationText(array $copy): string
{
    if ($copy['shelf_id'] === null) {
        return 'Location not recorded. Ask library staff for help.';
    }
    return implode(' → ', [$copy['section_label'], $copy['cabinet_label'], $copy['shelf_label']]);
}

function catalogChoices(): array
{
    $programs = query("SELECT DISTINCT program FROM studies WHERE archived_at IS NULL AND record_kind = 'study' ORDER BY program")->fetchAll(PDO::FETCH_COLUMN);
    $years = query("SELECT DISTINCT academic_year FROM studies WHERE archived_at IS NULL AND academic_year IS NOT NULL ORDER BY academic_year DESC")->fetchAll(PDO::FETCH_COLUMN);
    $tags = query('SELECT t.id, t.name FROM tags t WHERE EXISTS (
        SELECT 1 FROM study_tags st JOIN studies s ON s.id = st.study_id
        WHERE st.tag_id = t.id AND s.archived_at IS NULL
    ) ORDER BY t.name')->fetchAll();
    return compact('programs', 'years', 'tags');
}

function findStudy(int $studyId, bool $publicOnly = true): array
{
    $visibility = $publicOnly ? ' AND archived_at IS NULL' : '';
    return query("SELECT * FROM studies WHERE id = ?$visibility", [$studyId])->fetch() ?: [];
}

function savedStudyIds(int $studentId): array
{
    return array_map('intval', query('SELECT study_id FROM saved_studies WHERE student_id = ? ORDER BY saved_at DESC', [$studentId])->fetchAll(PDO::FETCH_COLUMN));
}

function bookCover(array $record): string
{
    $title = h(mb_substr((string) ($record['title'] ?? 'Library book'), 0, 34));
    $colors = [['#115c4d', '#d8eee4'], ['#55457e', '#eee8fa'], ['#8a492e', '#f8e0c8'], ['#2a5875', '#dcecf2']];
    [$background, $accent] = $colors[((int) ($record['id'] ?? 0)) % count($colors)];
    return '<svg class="book-cover" viewBox="0 0 120 160" role="img" aria-label="Illustrated cover for ' . $title . '">'
        . '<rect width="120" height="160" rx="8" fill="' . $background . '"/>'
        . '<path d="M13 14h94v132H13z" fill="none" stroke="' . $accent . '" stroke-width="2"/>'
        . '<path d="M23 105h74M23 115h58M23 125h64" stroke="' . $accent . '" stroke-width="3" stroke-linecap="round"/>'
        . '<path d="M35 84V47h15v37M54 84V31h15v53M73 84V56h15v28" fill="' . $accent . '"/>'
        . '<text x="22" y="27" fill="' . $accent . '" font-size="9" font-family="system-ui" font-weight="700">SHELFIT LIBRARY</text>'
        . '</svg>';
}

function subjects(): array
{
    return query('SELECT id, name FROM tags ORDER BY name')->fetchAll();
}

function allPublicItems(): array
{
    return query("SELECT id, title, authors, program, academic_year, study_type, record_kind,
            publisher, publication_year, cover_url
        FROM studies WHERE archived_at IS NULL ORDER BY title, id")->fetchAll();
}

function studentSession(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('shelfit_student');
        session_set_cookie_params(['path' => '/', 'httponly' => true,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax']);
        session_start();
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }
    if (!isset($_SESSION['student_id'])) {
        return null;
    }
    $student = query('SELECT id, email, display_name, password_hash FROM student_users WHERE id = ?', [$_SESSION['student_id']])->fetch();
    if (!$student || !hash_equals(hash('sha256', $student['password_hash']), $_SESSION['student_password_stamp'] ?? '')) {
        $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
        session_regenerate_id(true);
        return null;
    }
    return $student;
}

function studentForm(string $action): void
{
    echo '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'
        . '<input type="hidden" name="action" value="' . h($action) . '">';
}

function studentAction(string $action, ?array $student): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', input($_POST, 'csrf'))) {
        http_response_code(403);
        throw new RuntimeException('This form expired. Reload the page and try again.');
    }
    if ($action === 'student-login' || $action === 'student-register') {
        $email = mb_strtolower(input($_POST, 'email'));
        $password = $_POST['password'] ?? '';
        if (!is_string($password) || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new RuntimeException('Check your email and password, then try again.');
        }
        if ($action === 'student-register') {
            $name = input($_POST, 'display_name');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254
                || $name === '' || mb_strlen($name) > 120 || mb_strlen($password) < 12) {
                throw new RuntimeException('Enter a valid email, your name, and a password with at least 12 characters.');
            }
            query('INSERT INTO student_users (email, display_name, password_hash) VALUES (?, ?, ?)',
                [$email, $name, password_hash($password, PASSWORD_DEFAULT)]);
            $studentId = (int) db()->lastInsertId();
            $student = query('SELECT id, email, display_name, password_hash FROM student_users WHERE id = ?', [$studentId])->fetch();
        } else {
            $student = query('SELECT id, email, display_name, password_hash FROM student_users WHERE email = ?', [$email])->fetch();
            if (!$student || !password_verify($password, $student['password_hash'])) {
                throw new RuntimeException('The email or password is incorrect.');
            }
        }
        session_regenerate_id(true);
        $_SESSION = ['student_id' => $student['id'], 'student_password_stamp' => hash('sha256', $student['password_hash']),
            'csrf' => bin2hex(random_bytes(32))];
        redirect('saved.php');
    }
    if ($action === 'student-logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        redirect('index.php');
    }
    if (!$student) {
        http_response_code(403);
        throw new RuntimeException('Sign in to save titles.');
    }
    if ($action === 'saved-toggle') {
        $studyId = id($_POST['study_id'] ?? null);
        if (!findStudy($studyId)) {
            http_response_code(404);
            throw new RuntimeException('That catalog record is unavailable.');
        }
        $exists = query('SELECT 1 FROM saved_studies WHERE student_id = ? AND study_id = ?', [$student['id'], $studyId])->fetchColumn();
        if ($exists) {
            query('DELETE FROM saved_studies WHERE student_id = ? AND study_id = ?', [$student['id'], $studyId]);
        } else {
            query('INSERT INTO saved_studies (student_id, study_id) VALUES (?, ?)', [$student['id'], $studyId]);
        }
        redirect('study.php?' . http_build_query(['id' => $studyId]));
    }
}
