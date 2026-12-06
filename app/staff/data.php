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

function staffStudiesMeta(?array $set = null): array
{
    static $meta = [
        'filters' => ['q' => '', 'kind' => '', 'program' => '', 'year' => null, 'type' => '', 'tag' => null, 'page' => 1],
        'total' => 0,
        'pages' => 1,
        'choices' => ['programs' => [], 'years' => []],
    ];
    if ($set !== null) {
        $meta = $set;
    }
    return $meta;
}

function staffStudiesResults(bool $includeArchived, array &$filters): array
{
    $visibility = $includeArchived ? 's.archived_at IS NOT NULL' : 's.archived_at IS NULL';
    $where = [$visibility];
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

    $rows = query(
        "SELECT s.id, s.title, s.authors, s.program, s.academic_year, s.study_type,
                s.record_kind, s.publisher, s.publication_year, s.archived_at,
                (SELECT COUNT(*) FROM copies cp WHERE cp.study_id = s.id) AS copy_count
         FROM studies s
         WHERE $clause
         ORDER BY s.academic_year DESC, s.title, s.id
         LIMIT ? OFFSET ?",
        [...$params, PAGE_SIZE, $offset]
    )->fetchAll();

    $programs = query("SELECT DISTINCT program FROM studies s WHERE $visibility AND program <> '' ORDER BY program")
        ->fetchAll(PDO::FETCH_COLUMN);
    $years = query("SELECT DISTINCT academic_year FROM studies s WHERE $visibility AND academic_year IS NOT NULL ORDER BY academic_year DESC")
        ->fetchAll(PDO::FETCH_COLUMN);

    return [$rows, $total, $pages, compact('programs', 'years')];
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
        $filters = catalogFilters($_GET);
        [$staffStudies, $total, $pages, $choices] = staffStudiesResults($includeArchived, $filters);
        staffStudiesMeta(compact('filters', 'total', 'pages', 'choices'));
    }
    $tags = in_array($view, ['study', 'tags'], true) ? subjects() : [];
    $assigned = $view === 'study' && $record ? array_column(studyTags($studyId), 'id') : [];
    $copies = $view === 'study' && $record ? studyCopies($studyId) : [];
    $layout = in_array($view, ['study', 'locations'], true) ? locations() : [];
    return compact('record', 'studyMissing', 'staffStudies', 'tags', 'assigned', 'copies', 'layout', 'counts');
}
