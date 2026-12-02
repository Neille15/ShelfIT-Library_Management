<section class="staff-dashboard">
    <a class="panel staff-stat" href="<?= h(staffUrl('studies')) ?>"><strong><?= h($counts['books']) ?></strong><span>Books</span></a>
    <a class="panel staff-stat" href="<?= h(staffUrl('studies')) ?>"><strong><?= h($counts['studies']) ?></strong><span>Theses and capstones</span></a>
    <a class="panel staff-stat" href="<?= h(staffUrl('studies')) ?>"><strong><?= h($counts['copies']) ?></strong><span>Physical copies</span></a>
</section>
<div class="actions">
    <a class="button primary" href="<?= h(staffUrl('study', ['kind' => 'book'])) ?>">Add a book</a>
    <a class="button" href="<?= h(staffUrl('study', ['kind' => 'study'])) ?>">Add a thesis or capstone</a>
    <a class="button" href="<?= h(staffUrl('locations')) ?>">Manage shelf locations</a>
</div>
