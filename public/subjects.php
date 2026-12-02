<?php
declare(strict_types=1);
require __DIR__ . '/../app/catalog.php';
$student = studentSession();
$tags = query('SELECT t.id, t.name, COUNT(s.id) AS item_count FROM tags t
    LEFT JOIN study_tags st ON st.tag_id = t.id LEFT JOIN studies s ON s.id = st.study_id AND s.archived_at IS NULL
    GROUP BY t.id, t.name ORDER BY t.name')->fetchAll();
pageStart('Browse subjects');
?>
<section class="hero"><h1>Browse subjects</h1><p>Explore the library by topic.</p></section>
<ul class="subject-grid">
<?php foreach ($tags as $tag): ?><li class="panel"><a href="index.php?tag=<?= h($tag['id']) ?>"><strong><?= h($tag['name']) ?></strong><span><?= h($tag['item_count']) ?> titles</span></a></li><?php endforeach; ?>
</ul>
<?php pageEnd(); ?>
