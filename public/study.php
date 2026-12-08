<?php
declare(strict_types=1);

require __DIR__ . '/../app/catalog.php';

$student = studentSession();

$studyId = id($_GET['id'] ?? null);
$study = findStudy($studyId);
if (!$study) {
    http_response_code(404);
    require __DIR__ . '/../templates/study-missing.php';
    exit;
}

$filters = catalogFilters($_GET);
$tags = studyTags($studyId);
$copies = array_column(studyCopies($studyId), null, 'id');
$selected = $copies[id($_GET['copy'] ?? null)] ?? reset($copies) ?: null;
$fromFinder = input($_GET, 'from') === 'finder';
$finderParams = [
    'q' => mb_substr(input($_GET, 'finder_q'), 0, 150),
    'compartment' => input($_GET, 'finder_compartment'),
    'page' => id($_GET['finder_page'] ?? null) ?: null,
];
$returnUrl = $fromFinder ? url('shelf-finder.php', $finderParams) . '#finder-results' : url('index.php', $filters);
$copyPickerParams = $fromFinder ? [
    'from' => 'finder',
    'finder_q' => $finderParams['q'],
    'finder_compartment' => $finderParams['compartment'],
    'finder_page' => $finderParams['page'],
] : $filters;
$layout = locations();
$saved = $student ? in_array($studyId, savedStudyIds((int) $student['id']), true) : false;

require __DIR__ . '/../templates/study.php';
