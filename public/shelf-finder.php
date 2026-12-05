<?php
declare(strict_types=1);

require __DIR__ . '/../app/shelf-finder.php';

$search = mb_substr(input($_GET, 'q'), 0, 150);
$requestedCompartment = input($_GET, 'compartment');
$map = shelfFinderMap();
$compartment = null;
if (preg_match('/^([1-9])-([LR])([1-4])$/D', $requestedCompartment, $parts)) {
    $compartment = $map[(int) $parts[1]][$parts[2]][(int) $parts[3]] ?? null;
}
$invalidCompartment = $requestedCompartment !== '' && $compartment === null;
$showResults = $search !== '' || $compartment !== null;
if ($showResults) {
    [$records, $total, $page, $pages] = shelfFinderResults($search, $compartment, id($_GET['page'] ?? null) ?: 1);
}
require __DIR__ . '/../templates/shelf-finder.php';
