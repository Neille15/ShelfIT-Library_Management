<?php
declare(strict_types=1);

require __DIR__ . '/../app/database.php';

const STUDIES_SECTION = 'Academic Studies';
const SHELF_BLOCKS = [
    'Information Technology' => [1, 3],
    'Civil Engineering' => [4, 3],
    'Electrical Engineering' => [7, 1],
    '' => [8, 2],
];
// SHA-256 of the approved workbook's import keys paired with their placement codes, in shelf order.
const APPROVED_ASSIGNMENTS = '7c175ae2e8139a1681d5e8fe0cc8057323573a325ea38e7fae9393d95aa23570';

function planAssignments(array $studies): array
{
    $groups = [];
    foreach ($studies as $study) {
        $groups[$study['program']][] = $study;
    }
    $assignments = [];
    foreach (SHELF_BLOCKS as $program => [$firstShelf, $shelfCount]) {
        $group = $groups[$program] ?? [];
        $compartments = $shelfCount * 8;
        if (count($group) < $compartments) {
            throw new RuntimeException('The imported catalog is missing studies for an approved shelf block.');
        }
        usort($group, static fn (array $a, array $b): int =>
            [$a['publication_year'] ?? $a['academic_year'] ?? PHP_INT_MAX, mb_strtolower($a['title']), $a['catalog_import_key']]
            <=> [$b['publication_year'] ?? $b['academic_year'] ?? PHP_INT_MAX, mb_strtolower($b['title']), $b['catalog_import_key']]);
        $cumulative = [0];
        foreach ($group as $index => $study) {
            $cumulative[] = $cumulative[$index] + ($study['reported_copy_count'] ?? 1);
        }
        $titles = count($group);
        $copies = $cumulative[$titles];
        $start = 0;
        for ($compartment = 1; $compartment <= $compartments; $compartment++) {
            $end = $titles;
            if ($compartment < $compartments) {
                $bestDistance = PHP_INT_MAX;
                $lastBoundary = $titles - ($compartments - $compartment);
                for ($boundary = $start + 1; $boundary <= $lastBoundary; $boundary++) {
                    $distance = abs($cumulative[$boundary] * $compartments - $copies * $compartment);
                    if ($distance < $bestDistance) {
                        $bestDistance = $distance;
                        $end = $boundary;
                    }
                }
            }
            $shelf = $firstShelf + intdiv($compartment - 1, 8);
            $row = ($compartment - 1) % 8 + 1;
            $label = sprintf('S%02d-%02d', $shelf, $row);
            for ($index = $start; $index < $end; $index++) {
                $study = $group[$index];
                $position = $index - $start + 1;
                $assignments[] = [
                    'study_id' => (int) $study['id'],
                    'key' => $study['catalog_import_key'],
                    'shelf' => $shelf,
                    'row' => $row,
                    'label' => $label,
                    'position' => $position,
                    'code' => sprintf('%s-%02d', $label, $position),
                ];
            }
            $start = $end;
        }
    }
    if (count($assignments) !== 732 || count($studies) !== 732) {
        throw new RuntimeException('The approved plan requires exactly 732 active imported studies.');
    }
    return $assignments;
}

function ensureLocation(string $table, ?string $parentColumn, ?int $parentId, string $label, int $order): int
{
    $parentClause = $parentColumn === null ? '' : " AND $parentColumn = ?";
    $parentParams = $parentId === null ? [] : [$parentId];
    $current = query("SELECT id, label, sort_order FROM $table WHERE label = ?$parentClause FOR UPDATE",
        [$label, ...$parentParams])->fetch();
    if ($current) {
        if ($current['label'] !== $label || (int) $current['sort_order'] !== $order) {
            throw new RuntimeException("Existing location $label conflicts with the approved plan.");
        }
        return (int) $current['id'];
    }
    $parentField = $parentColumn === null ? '' : ", $parentColumn";
    $parentValue = $parentColumn === null ? '' : ', ?';
    query("INSERT INTO $table (label, sort_order$parentField) VALUES (?, ?$parentValue)", [$label, $order, ...$parentParams]);
    return (int) db()->lastInsertId();
}

function saveAssignments(array $assignments): int
{
    $sectionId = ensureLocation('sections', null, null, STUDIES_SECTION, 10);
    $cabinetIds = [];
    $shelfIds = [];
    $insert = db()->prepare('INSERT INTO study_shelving (study_id, shelf_id, position) VALUES (?, ?, ?)');
    $created = 0;
    foreach ($assignments as $assignment) {
        ['study_id' => $studyId, 'shelf' => $shelf, 'row' => $row, 'label' => $label, 'position' => $position] = $assignment;
        $cabinetId = $cabinetIds[$shelf] ??= ensureLocation('cabinets', 'section_id', $sectionId, "Shelf $shelf", $shelf);
        $shelfId = $shelfIds[$label] ??= ensureLocation('shelves', 'cabinet_id', $cabinetId, $label, $row);
        $existing = query('SELECT shelf_id, position FROM study_shelving WHERE study_id = ? FOR UPDATE', [$studyId])->fetch();
        if ($existing) {
            if ((int) $existing['shelf_id'] !== $shelfId || (int) $existing['position'] !== $position) {
                throw new RuntimeException("Existing planned location differs for study $studyId.");
            }
            continue;
        }
        $insert->execute([$studyId, $shelfId, $position]);
        $created++;
    }
    return $created;
}

function applyShelving(bool $apply): array
{
    $database = query('SELECT DATABASE()')->fetchColumn();
    $lock = 'shelfit-study-shelving:' . substr(hash('sha256', $database), 0, 32);
    if ($apply && (int) query('SELECT GET_LOCK(?, 10)', [$lock])->fetchColumn() !== 1) {
        throw new RuntimeException('Another shelving run holds the database lock.');
    }
    try {
        if ($apply) {
            db()->beginTransaction();
        }
        $sql = "SELECT id, catalog_import_key, title, program, academic_year, publication_year, reported_copy_count
            FROM studies WHERE catalog_import_key IS NOT NULL AND record_kind = 'study' AND archived_at IS NULL";
        $assignments = planAssignments(query($sql . ($apply ? ' FOR UPDATE' : ''))->fetchAll());
        $mapping = array_map(static fn (array $row): string => $row['key'] . ' ' . $row['code'], $assignments);
        $digest = hash('sha256', implode("\n", $mapping));
        if (!hash_equals(APPROVED_ASSIGNMENTS, $digest)) {
            throw new RuntimeException("The live assignments differ from the approved workbook ($digest).");
        }
        $locatedCopies = (int) query("SELECT COUNT(*) FROM copies cp JOIN studies s ON s.id = cp.study_id
            WHERE s.catalog_import_key IS NOT NULL AND s.record_kind = 'study' AND s.archived_at IS NULL
            AND cp.shelf_id IS NOT NULL")->fetchColumn();
        $newAssignments = $apply ? saveAssignments($assignments) : 0;
        if ($apply) {
            db()->commit();
        }
        $shelfTotals = array_count_values(array_column($assignments, 'shelf'));
        return compact('database', 'digest', 'shelfTotals', 'locatedCopies', 'newAssignments');
    } finally {
        if ($apply) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            query('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }
}

if (PHP_SAPI !== 'cli' || $argc !== 2 || !in_array($argv[1], ['--dry-run', '--apply'], true)) {
    file_put_contents('php://stderr', "Usage: php bin/apply-study-shelving.php [--dry-run|--apply]\n");
    exit(1);
}

try {
    echo json_encode(applyShelving($argv[1] === '--apply'), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
} catch (Throwable $error) {
    file_put_contents('php://stderr', $error->getMessage() . PHP_EOL);
    exit(1);
}
