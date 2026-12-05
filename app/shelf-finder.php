<?php
declare(strict_types=1);

require_once __DIR__ . '/catalog.php';

function shelfFinderMap(): array
{
    $locations = query('SELECT sh.id, sh.label, c.label AS cabinet_label, sec.label AS section_label
        FROM shelves sh JOIN cabinets c ON c.id = sh.cabinet_id
        JOIN sections sec ON sec.id = c.section_id WHERE sec.label = ?', [ACADEMIC_STUDIES_SECTION])->fetchAll();
    $map = [];
    foreach ($locations as $location) {
        if ($compartment = academicCompartment($location)) {
            $map[$compartment['shelf']][$compartment['side']][$compartment['row']] = $compartment;
        }
    }
    ksort($map);
    return $map;
}

function shelfFinderResults(string $search, ?array $compartment, int $page): array
{
    $where = ['s.archived_at IS NULL'];
    $params = [];
    $order = 's.title, s.id';
    $orderParams = [];
    if ($search !== '') {
        $like = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $matches = [
            "s.title LIKE ? ESCAPE '!'",
            "s.catalog_code LIKE ? ESCAPE '!'",
            "EXISTS (SELECT 1 FROM copies match_copy WHERE match_copy.study_id = s.id AND match_copy.copy_code LIKE ? ESCAPE '!')",
        ];
        $params = [$like, $like, $like];
        if ($placement = lookupPlacementCode($search)) {
            $matches[] = '(sh.label = ? AND plan.position = ? AND c.label = ? AND sec.label = ?)';
            $params = [...$params, ...$placement, ACADEMIC_STUDIES_SECTION];
        }
        $where[] = '(' . implode(' OR ', $matches) . ')';
    }
    if ($compartment !== null) {
        $where[] = '(plan.shelf_id = ? OR EXISTS (SELECT 1 FROM copies shelf_copy
            WHERE shelf_copy.study_id = s.id AND shelf_copy.shelf_id = ?))';
        array_push($params, $compartment['shelf_id'], $compartment['shelf_id']);
        $order = 'CASE WHEN plan.shelf_id = ? THEN plan.position ELSE 100 END, ' . $order;
        $orderParams[] = $compartment['shelf_id'];
    }
    $joins = 'FROM studies s
        LEFT JOIN study_shelving plan ON plan.study_id = s.id AND s.record_kind = \'study\'
        LEFT JOIN shelves sh ON sh.id = plan.shelf_id
        LEFT JOIN cabinets c ON c.id = sh.cabinet_id
        LEFT JOIN sections sec ON sec.id = c.section_id WHERE ' . implode(' AND ', $where);
    $total = (int) query("SELECT COUNT(*) $joins", $params)->fetchColumn();
    $pages = max(1, (int) ceil($total / PAGE_SIZE));
    $page = min($page, $pages);
    $records = query("SELECT s.id, s.title, s.catalog_code, plan.shelf_id, plan.position, sh.label AS shelf_label,
            c.label AS cabinet_label, sec.label AS section_label $joins
        ORDER BY $order LIMIT ? OFFSET ?", [...$params, ...$orderParams, PAGE_SIZE, ($page - 1) * PAGE_SIZE])->fetchAll();

    $copies = copiesForStudies(array_column($records, 'id'));
    $copiesByStudy = [];
    foreach ($copies as $copy) {
        $copiesByStudy[$copy['study_id']][] = $copy;
    }
    foreach ($records as &$record) {
        $record['planned_location'] = plannedLocation($record);
        $record['copies'] = $copiesByStudy[$record['id']] ?? [];
    }
    unset($record);
    return [$records, $total, $page, $pages];
}
