<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/shelving.php';

const STUDY_TYPES = ['Thesis', 'Capstone', 'Research', 'Practicum', 'Report', 'Feasibility Study', 'Unclassified'];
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
            OR s.isbn LIKE ? ESCAPE '!' OR s.publisher LIKE ? ESCAPE '!' OR s.catalog_code LIKE ? ESCAPE '!'
            OR s.adviser LIKE ? ESCAPE '!' OR EXISTS (
                SELECT 1 FROM study_tags st JOIN tags t ON t.id = st.tag_id
                WHERE st.study_id = s.id AND t.name LIKE ? ESCAPE '!'
            ))";
        array_push($params, $like, $like, $like, $like, $like, $like, $like);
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

function studyCardMeta(array $studies): array
{
    $studyTagsMap = [];
    $studyCopiesMap = [];
    if (!$studies) {
        return [$studyTagsMap, $studyCopiesMap];
    }

    $studyIds = array_values(array_unique(array_map(static fn (array $row): int => (int) $row['id'], $studies)));
    $placeholders = implode(', ', array_fill(0, count($studyIds), '?'));

    $tagRows = query(
        "SELECT st.study_id, t.id, t.name
         FROM study_tags st
         JOIN tags t ON t.id = st.tag_id
         WHERE st.study_id IN ($placeholders)
         ORDER BY t.name",
        $studyIds
    )->fetchAll();
    foreach ($tagRows as $tagRow) {
        $studyTagsMap[(int) $tagRow['study_id']][] = $tagRow;
    }

    $copyRows = query(
        "SELECT cp.study_id,
                COUNT(*) AS copy_count,
                SUM(cp.shelf_id IS NOT NULL) AS located_count,
                MIN(sh.label) AS sample_shelf
         FROM copies cp
         LEFT JOIN shelves sh ON sh.id = cp.shelf_id
         WHERE cp.study_id IN ($placeholders)
         GROUP BY cp.study_id",
        $studyIds
    )->fetchAll();
    foreach ($copyRows as $copyRow) {
        $studyCopiesMap[(int) $copyRow['study_id']] = $copyRow;
    }

    return [$studyTagsMap, $studyCopiesMap];
}

function featuredStudies(int $limit = 3): array
{
    $limit = max(1, min(12, $limit));
    $rows = query(
        "SELECT s.id, s.title, s.authors, s.program, s.academic_year, s.study_type,
                s.record_kind, s.publisher, s.publication_year, s.cover_url
         FROM studies s
         WHERE s.archived_at IS NULL AND s.record_kind = 'study'
         ORDER BY s.academic_year DESC, s.id DESC
         LIMIT ?",
        [$limit]
    )->fetchAll();

    if (count($rows) < $limit) {
        $existingIds = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $excludeClause = '';
        $params = [];
        if ($existingIds) {
            $excludeClause = ' AND s.id NOT IN (' . implode(', ', array_fill(0, count($existingIds), '?')) . ')';
            $params = $existingIds;
        }
        $params[] = $limit - count($rows);
        $fallback = query(
            "SELECT s.id, s.title, s.authors, s.program, s.academic_year, s.study_type,
                    s.record_kind, s.publisher, s.publication_year, s.cover_url
             FROM studies s
             WHERE s.archived_at IS NULL$excludeClause
             ORDER BY s.academic_year DESC, s.id DESC
             LIMIT ?",
            $params
        )->fetchAll();
        $rows = array_merge($rows, $fallback);
    }

    return $rows;
}

function landingStats(): array
{
    return [
        'titles' => (int) query('SELECT COUNT(*) FROM studies WHERE archived_at IS NULL')->fetchColumn(),
        'located_copies' => (int) query(
            'SELECT COUNT(*) FROM copies cp JOIN studies s ON s.id = cp.study_id
             WHERE s.archived_at IS NULL AND cp.shelf_id IS NOT NULL'
        )->fetchColumn(),
        'subjects' => (int) query(
            'SELECT COUNT(DISTINCT st.tag_id) FROM study_tags st
             JOIN studies s ON s.id = st.study_id
             WHERE s.archived_at IS NULL'
        )->fetchColumn(),
    ];
}

function studyTags(int $studyId): array
{
    return query('SELECT t.id, t.name FROM tags t JOIN study_tags st ON st.tag_id = t.id
        WHERE st.study_id = ? ORDER BY t.name', [$studyId])->fetchAll();
}

function studyCopies(int $studyId): array
{
    return copiesForStudies([$studyId]);
}

function copiesForStudies(array $studyIds): array
{
    if (!$studyIds) {
        return [];
    }
    $placeholders = implode(', ', array_fill(0, count($studyIds), '?'));
    return query('SELECT cp.*, sh.label AS shelf_label, c.id AS cabinet_id, c.label AS cabinet_label,
        sec.id AS section_id, sec.label AS section_label
        FROM copies cp
        LEFT JOIN shelves sh ON sh.id = cp.shelf_id
        LEFT JOIN cabinets c ON c.id = sh.cabinet_id
        LEFT JOIN sections sec ON sec.id = c.section_id
        WHERE cp.study_id IN (' . $placeholders . ') ORDER BY cp.copy_code, cp.id', $studyIds)->fetchAll();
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
    $compartment = academicCompartment($copy);
    return $compartment ? compartmentText($compartment)
        : implode(' → ', [$copy['section_label'], $copy['cabinet_label'], $copy['shelf_label']]);
}

function catalogChoices(): array
{
    $programs = query("SELECT DISTINCT program FROM studies
        WHERE archived_at IS NULL AND record_kind = 'study' AND program <> '' ORDER BY program")->fetchAll(PDO::FETCH_COLUMN);
    $years = query("SELECT DISTINCT academic_year FROM studies WHERE archived_at IS NULL AND academic_year IS NOT NULL ORDER BY academic_year DESC")->fetchAll(PDO::FETCH_COLUMN);
    $tags = query('SELECT t.id, t.name FROM tags t WHERE EXISTS (
        SELECT 1 FROM study_tags st JOIN studies s ON s.id = st.study_id
        WHERE st.tag_id = t.id AND s.archived_at IS NULL
    ) ORDER BY t.name')->fetchAll();
    return compact('programs', 'years', 'tags');
}

function findStudy(int $studyId, bool $publicOnly = true): array
{
    $visibility = $publicOnly ? ' AND s.archived_at IS NULL' : '';
    $study = query("SELECT s.*, plan.shelf_id, plan.position, sh.label AS shelf_label,
            c.label AS cabinet_label, sec.label AS section_label
        FROM studies s
        LEFT JOIN study_shelving plan ON plan.study_id = s.id AND s.record_kind = 'study'
        LEFT JOIN shelves sh ON sh.id = plan.shelf_id
        LEFT JOIN cabinets c ON c.id = sh.cabinet_id
        LEFT JOIN sections sec ON sec.id = c.section_id
        WHERE s.id = ?$visibility", [$studyId])->fetch() ?: [];
    if ($study) {
        $study['planned_location'] = plannedLocation($study);
    }
    return $study;
}

function bookCover(array $record): string
{
    $title = h(mb_substr((string) ($record['title'] ?? 'Library book'), 0, 34));
    $colors = [['#115c4d', '#d8eee4'], ['#55457e', '#eee8fa'], ['#8a492e', '#f8e0c8'], ['#2a5875', '#dcecf2']];
    [$background, $accent] = $colors[((int) ($record['id'] ?? 0)) % count($colors)];
    return '<svg class="book-cover" viewBox="0 0 120 160" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Illustrated cover for ' . $title . '">'
        . '<rect width="120" height="160" fill="' . $background . '"/>'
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
