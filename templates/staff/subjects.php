<?php
declare(strict_types=1);

$tagUsage = [];
if ($tags && function_exists('query')) {
    $rows = query('SELECT tag_id, COUNT(*) AS item_count FROM study_tags GROUP BY tag_id')->fetchAll();
    foreach ($rows as $row) {
        $tagUsage[(int) $row['tag_id']] = (int) $row['item_count'];
    }
}

$tagErrorOpen = $error !== '' && $action === 'tag-save';
$drawerTagId = $tagErrorOpen ? (id($_POST['record_id'] ?? null) ?: '') : '';
$drawerTagName = $tagErrorOpen ? input($_POST, 'name') : '';
?>
<div class="section-header-bar">
    <span class="badge badge-info"><?= count($tags) ?> <?= count($tags) === 1 ? 'subject tag' : 'subject tags' ?></span>
    <button
        type="button"
        class="btn btn-primary btn-sm"
        data-drawer-open="subjectDrawer"
        data-drawer-title="Add subject tag"
        data-drawer-submit="Add subject"
        data-record-id=""
        data-name="">+ Add Subject</button>
</div>

<?php if (!$tags): ?>
    <div class="panel empty-state">
        <h3>No subject tags yet</h3>
        <p class="muted">Create subject keywords to classify books, theses, and capstones.</p>
        <button
            type="button"
            class="btn btn-primary btn-sm"
            data-drawer-open="subjectDrawer"
            data-drawer-title="Add subject tag"
            data-drawer-submit="Add subject"
            data-record-id=""
            data-name="">+ Add first subject</button>
    </div>
<?php else: ?>
    <div class="panel staff-table-wrap">
        <table class="staff-table">
            <thead>
                <tr>
                    <th scope="col">Subject Name</th>
                    <th scope="col">Assigned Titles</th>
                    <th scope="col" class="table-actions-col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tags as $tag): ?>
                    <?php $usage = $tagUsage[(int) $tag['id']] ?? 0; ?>
                    <tr>
                        <td><strong><?= h($tag['name']) ?></strong></td>
                        <td>
                            <span class="badge <?= $usage > 0 ? 'badge-success' : '' ?>">
                                <?= h($usage) ?> <?= $usage === 1 ? 'title' : 'titles' ?>
                            </span>
                        </td>
                        <td class="table-actions-col">
                            <div class="table-row-actions">
                                <button
                                    type="button"
                                    class="btn btn-subtle btn-sm"
                                    data-drawer-open="subjectDrawer"
                                    data-drawer-title="Edit subject tag"
                                    data-drawer-submit="Save subject"
                                    data-record-id="<?= h($tag['id']) ?>"
                                    data-name="<?= h($tag['name']) ?>">Edit</button>
                                <form method="post" action="<?= h(staffProcessUrl($view, $studyId)) ?>" data-confirm="Remove subject &ldquo;<?= h($tag['name']) ?>&rdquo; and its study assignments?">
                                    <?php staffForm('tag-delete'); ?>
                                    <input type="hidden" name="record_id" value="<?= h($tag['id']) ?>">
                                    <button class="btn btn-danger btn-sm" type="submit">Remove</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<dialog class="drawer" id="subjectDrawer" aria-labelledby="subjectDrawerTitle" <?= $tagErrorOpen ? 'data-auto-open="true"' : '' ?>>
    <div class="drawer-header">
        <h2 id="subjectDrawerTitle"><?= $drawerTagId ? 'Edit subject tag' : 'Add subject tag' ?></h2>
        <button type="button" class="drawer-close" data-drawer-close aria-label="Close panel">&times;</button>
    </div>
    <form method="post" action="<?= h(staffProcessUrl($view, $studyId)) ?>" class="drawer-body stack" data-validate>
        <?php staffForm('tag-save'); ?>
        <input type="hidden" name="record_id" value="<?= h($drawerTagId) ?>">

        <label>Subject name
            <input name="name" maxlength="100" required placeholder="e.g. Machine Learning" value="<?= h($drawerTagName) ?>">
        </label>

        <div class="drawer-footer">
            <button type="button" class="btn btn-subtle" data-drawer-close>Cancel</button>
            <button class="btn btn-primary" type="submit" data-drawer-submit-btn><?= $drawerTagId ? 'Save subject' : 'Add subject' ?></button>
        </div>
    </form>
</dialog>
