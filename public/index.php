<?php
declare(strict_types=1);

require __DIR__ . '/../app/catalog.php';

$filters = catalogFilters($_GET);
[$studies, $total, $pages] = catalogResults($filters);
if (input($_GET, 'fragment') === 'results') {
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    require __DIR__ . '/../templates/catalog-results.php';
    exit;
}
['programs' => $programs, 'years' => $years, 'tags' => $tags] = catalogChoices();
$choices = [
    'program' => ['Program', 'All programs', array_map(static fn ($program) => [$program, $program], $programs)],
    'year' => ['Academic year', 'All years', array_map(static fn ($year) => [$year, academicYear((int) $year)], $years)],
    'type' => ['Paper type', 'All paper types', array_map(static fn ($type) => [$type, $type], STUDY_TYPES)],
    'tag' => ['Subject', 'All subjects', array_map(static fn ($tag) => [$tag['id'], $tag['name']], $tags)],
];
require __DIR__ . '/../templates/catalog.php';
