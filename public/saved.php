<?php
declare(strict_types=1);

require __DIR__ . '/../app/catalog.php';

$student = studentSession();
if (!$student) {
    redirect('account.php');
}

$ids = savedStudyIds((int) $student['id']);
$items = [];
if ($ids) {
    $placeholders = implode(', ', array_fill(0, count($ids), '?'));
    $items = query("SELECT id, title, authors, program, academic_year, study_type, record_kind,
            publisher, publication_year, cover_url
        FROM studies WHERE archived_at IS NULL AND id IN ($placeholders)", $ids)->fetchAll();
    $order = array_flip($ids);
    usort($items, static fn (array $left, array $right): int => ($order[(int) $left['id']] ?? 0) <=> ($order[(int) $right['id']] ?? 0));
}

pageStart('Saved titles');
?>
<section class="hero">
    <span class="badge badge-info">Reader account</span>
    <h1>Your saved titles</h1>
    <p class="muted">Keep a short list of books, theses, and capstones to revisit.</p>
</section>
<?php require __DIR__ . '/../templates/item-list.php'; ?>
<?php pageEnd(); ?>
