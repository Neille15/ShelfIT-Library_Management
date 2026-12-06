<?php
declare(strict_types=1);

require __DIR__ . '/../app/catalog.php';

$catalogQueryKeys = ['q', 'kind', 'program', 'year', 'type', 'tag', 'page'];
$hasCatalogQuery = false;
foreach ($catalogQueryKeys as $key) {
    if (isset($_GET[$key]) && $_GET[$key] !== '') {
        $hasCatalogQuery = true;
        break;
    }
}

if (input($_GET, 'view') === 'catalog' || $hasCatalogQuery) {
    $params = array_intersect_key($_GET, array_flip($catalogQueryKeys));
    redirect(url('catalog.php', $params));
}

$student = studentSession();
$featuredStudies = featuredStudies(3);
[$featuredTagsMap, $featuredCopiesMap] = studyCardMeta($featuredStudies);
$landingStats = landingStats();

require __DIR__ . '/../templates/home.php';
