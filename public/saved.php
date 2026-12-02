<?php
declare(strict_types=1);
require __DIR__ . '/../app/catalog.php';
$student = studentSession();
if (!$student) {
    redirect('account.php');
}
$items = query('SELECT s.id, s.title, s.authors, s.program, s.academic_year, s.study_type,
    s.record_kind, s.publisher, s.publication_year, s.cover_url
    FROM saved_studies ss JOIN studies s ON s.id = ss.study_id
    WHERE ss.student_id = ? AND s.archived_at IS NULL ORDER BY ss.saved_at DESC',
    [$student['id']])->fetchAll();
pageStart('Saved books');
?>
<section class="hero"><h1>Your saved shelf</h1><p>Titles you want to find again.</p></section>
<?php require __DIR__ . '/../templates/item-list.php'; ?>
<?php pageEnd(); ?>
