<?php
declare(strict_types=1);

function staffView(string $requested): string
{
    if ($requested === '') {
        return 'dashboard';
    }
    return in_array($requested, ['dashboard', 'studies', 'study', 'tags', 'locations', 'account'], true)
        ? $requested : 'studies';
}

function staffPageData(string $view, int $studyId, bool $includeArchived): array
{
    $counts = $view === 'dashboard' ? [
        'books' => (int) query("SELECT COUNT(*) FROM studies WHERE record_kind = 'book' AND archived_at IS NULL")->fetchColumn(),
        'studies' => (int) query("SELECT COUNT(*) FROM studies WHERE record_kind = 'study' AND archived_at IS NULL")->fetchColumn(),
        'copies' => (int) query('SELECT COUNT(*) FROM copies')->fetchColumn(),
    ] : [];
    $record = $view === 'study' && $studyId ? findStudy($studyId, false) : [];
    $studyMissing = $view === 'study' && $studyId && !$record;
    $staffStudies = [];
    if ($view === 'studies') {
        $state = $includeArchived ? 'archived_at IS NOT NULL' : 'archived_at IS NULL';
        $staffStudies = query("SELECT id, title, authors, archived_at, record_kind FROM studies WHERE $state
            ORDER BY academic_year DESC, title, id")->fetchAll();
    }
    $tags = in_array($view, ['study', 'tags'], true) ? subjects() : [];
    $assigned = $view === 'study' && $record ? array_column(studyTags($studyId), 'id') : [];
    $copies = $view === 'study' && $record ? studyCopies($studyId) : [];
    $layout = in_array($view, ['study', 'locations'], true) ? locations() : [];
    return compact('record', 'studyMissing', 'staffStudies', 'tags', 'assigned', 'copies', 'layout', 'counts');
}
