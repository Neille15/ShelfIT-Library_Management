<?php
declare(strict_types=1);

$fields = $record;
if ($error && $action === 'study-save') {
    $fields = [];
    foreach (['title', 'authors', 'adviser', 'program', 'academic_year', 'study_type', 'summary', 'record_kind', 'isbn', 'publisher', 'cover_url', 'publication_year'] as $field) {
        $fields[$field] = input($_POST, $field);
    }
    $assigned = is_array($_POST['tags'] ?? null) ? array_map('id', $_POST['tags']) : [];
}

$copyErrorOpen = $error !== '' && $action === 'copy-save';
$drawerCopy = [
    'id' => $copyErrorOpen ? (id($_POST['copy_id'] ?? null) ?: '') : '',
    'copy_code' => $copyErrorOpen ? input($_POST, 'copy_code') : '',
    'section_id' => $copyErrorOpen ? (id($_POST['section_id'] ?? null) ?: '') : '',
    'cabinet_id' => $copyErrorOpen ? (id($_POST['cabinet_id'] ?? null) ?: '') : '',
    'shelf_id' => $copyErrorOpen ? (id($_POST['shelf_id'] ?? null) ?: '') : '',
];
?>
<div class="split staff-study-split">
    <section class="stack">
        <h2><?= $studyId ? 'Edit catalog record' : 'Add to catalog' ?></h2>
        <form method="post" action="<?= h(staffProcessUrl($view, $studyId)) ?>" class="panel stack" data-validate>
            <?php staffForm('study-save'); ?>
            <input type="hidden" name="study_id" value="<?= h($studyId ?: null) ?>">
            <label>Record type
                <select name="record_kind" data-record-kind>
                    <option value="book" <?= ($fields['record_kind'] ?? input($_GET, 'kind')) === 'book' ? 'selected' : '' ?>>Book</option>
                    <option value="study" <?= ($fields['record_kind'] ?? input($_GET, 'kind') ?: 'study') === 'study' ? 'selected' : '' ?>>Thesis or capstone</option>
                </select>
            </label>
            <label>Title <input name="title" maxlength="255" value="<?= h($fields['title'] ?? '') ?>" required></label>
            <label>Author or authors <input name="authors" maxlength="500" value="<?= h($fields['authors'] ?? '') ?>" required></label>

            <div data-study-fields class="stack">
                <label>Adviser <input name="adviser" maxlength="255" value="<?= h($fields['adviser'] ?? '') ?>"></label>
                <label>Degree program <input name="program" maxlength="120" value="<?= h($fields['program'] ?? '') ?>" required></label>
                <div class="fields two-fields">
                    <label>Academic year starts in
                        <input name="academic_year" type="number" min="1900" max="2199" placeholder="2025" value="<?= h($fields['academic_year'] ?? '') ?>" required>
                    </label>
                    <label>Study type
                        <select name="study_type" required>
                            <option value="">Choose a study type</option>
                            <?php foreach (STUDY_TYPES as $type): ?>
                                <option <?= $type === ($fields['study_type'] ?? '') ? 'selected' : '' ?>><?= h($type) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </div>

            <div class="stack" data-book-fields>
                <label>ISBN <input name="isbn" maxlength="20" value="<?= h($fields['isbn'] ?? '') ?>"></label>
                <label>Publisher <input name="publisher" maxlength="255" value="<?= h($fields['publisher'] ?? '') ?>"></label>
                <div class="fields two-fields">
                    <label>Publication year <input name="publication_year" type="number" min="1" max="2199" value="<?= h($fields['publication_year'] ?? '') ?>"></label>
                    <label>Collection <input name="program" maxlength="120" value="<?= h($fields['program'] ?? '') ?>"></label>
                </div>
                <label>Cover image URL <input name="cover_url" type="url" maxlength="500" value="<?= h($fields['cover_url'] ?? '') ?>" placeholder="Optional HTTPS image URL"></label>
            </div>

            <label>Abstract or summary <textarea name="summary" maxlength="5000" rows="4"><?= h($fields['summary'] ?? '') ?></textarea></label>

            <?php if ($tags): ?>
                <fieldset>
                    <legend>Subjects</legend>
                    <div class="choices">
                        <?php foreach ($tags as $tag): ?>
                            <label>
                                <input type="checkbox" name="tags[]" value="<?= h($tag['id']) ?>" <?= in_array($tag['id'], $assigned, true) ? 'checked' : '' ?>>
                                <?= h($tag['name']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php else: ?>
                <p class="muted">You can add subject tags from <a href="<?= h(staffUrl('tags')) ?>">Subject Tags</a>.</p>
            <?php endif; ?>

            <div class="actions">
                <button class="btn btn-primary" type="submit">Save record</button>
            </div>
        </form>

        <?php if ($studyId): ?>
            <div class="panel stack">
                <h3>Record status &amp; visibility</h3>
                <div class="actions">
                    <?php if ($record['archived_at'] === null): ?>
                        <a class="btn btn-subtle btn-sm" href="<?= h(url('../study.php', ['id' => $studyId])) ?>">View in catalog ↗</a>
                    <?php endif; ?>
                    <form method="post" action="<?= h(staffProcessUrl($view, $studyId)) ?>">
                        <?php staffForm($record['archived_at'] === null ? 'study-archive' : 'study-restore'); ?>
                        <input type="hidden" name="study_id" value="<?= h($studyId) ?>">
                        <button type="submit" class="btn btn-subtle btn-sm"><?= $record['archived_at'] === null ? 'Archive record' : 'Restore to catalog' ?></button>
                    </form>
                    <?php if ($record['archived_at'] !== null): ?>
                        <form method="post" action="<?= h(staffProcessUrl($view, $studyId)) ?>" data-confirm="Permanently delete this archived record and all its physical copies? This action cannot be undone.">
                            <?php staffForm('study-delete'); ?>
                            <input type="hidden" name="study_id" value="<?= h($studyId) ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Permanently delete</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="stack" id="physical-copies">
        <div class="section-header-bar">
            <div>
                <h2>Physical copies</h2>
                <?php if ($studyId): ?>
                    <p class="muted"><?= count($copies) ?> <?= count($copies) === 1 ? 'copy' : 'copies' ?> registered</p>
                <?php endif; ?>
            </div>
            <?php if ($studyId): ?>
                <button
                    type="button"
                    class="btn btn-primary btn-sm"
                    data-drawer-open="copyDrawer"
                    data-drawer-title="Add physical copy"
                    data-drawer-submit="Add copy"
                    data-copy-id=""
                    data-copy-code=""
                    data-section-id=""
                    data-cabinet-id=""
                    data-shelf-id="">+ Add Copy</button>
            <?php endif; ?>
        </div>

        <?php if (!$studyId): ?>
            <div class="panel empty-state">
                <p class="muted">Save the catalog record first to start adding physical copies and assigning shelves.</p>
            </div>
        <?php elseif (!$copies): ?>
            <div class="panel empty-state">
                <h3>No physical copies yet</h3>
                <p class="muted">Add a copy ID and assign its section, cabinet, and shelf location.</p>
                <button
                    type="button"
                    class="btn btn-primary btn-sm"
                    data-drawer-open="copyDrawer"
                    data-drawer-title="Add physical copy"
                    data-drawer-submit="Add copy"
                    data-copy-id=""
                    data-copy-code=""
                    data-section-id=""
                    data-cabinet-id=""
                    data-shelf-id="">+ Add first copy</button>
            </div>
        <?php else: ?>
            <div class="panel staff-table-wrap">
                <table class="staff-table">
                    <thead>
                        <tr>
                            <th scope="col">Copy ID</th>
                            <th scope="col">Shelf Location</th>
                            <th scope="col" class="table-actions-col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($copies as $copy): ?>
                            <tr>
                                <td><strong><code><?= h($copy['copy_code']) ?></code></strong></td>
                                <td>
                                    <span class="badge <?= $copy['shelf_id'] !== null ? 'badge-success' : 'badge-warning' ?>">
                                        <?= h($copy['shelf_id'] !== null ? locationText($copy) : 'Location unverified') ?>
                                    </span>
                                </td>
                                <td class="table-actions-col">
                                    <div class="table-row-actions">
                                        <button
                                            type="button"
                                            class="btn btn-subtle btn-sm"
                                            data-drawer-open="copyDrawer"
                                            data-drawer-title="Edit copy: <?= h($copy['copy_code']) ?>"
                                            data-drawer-submit="Save copy"
                                            data-copy-id="<?= h($copy['id']) ?>"
                                            data-copy-code="<?= h($copy['copy_code']) ?>"
                                            data-section-id="<?= h($copy['section_id'] ?? '') ?>"
                                            data-cabinet-id="<?= h($copy['cabinet_id'] ?? '') ?>"
                                            data-shelf-id="<?= h($copy['shelf_id'] ?? '') ?>">Edit</button>
                                        <form method="post" action="<?= h(staffProcessUrl('study', $studyId)) ?>" data-confirm="Remove copy <?= h($copy['copy_code']) ?> from the catalog?">
                                            <?php staffForm('copy-delete'); ?>
                                            <input type="hidden" name="study_id" value="<?= h($studyId) ?>">
                                            <input type="hidden" name="copy_id" value="<?= h($copy['id']) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php if ($studyId): ?>
    <dialog class="drawer" id="copyDrawer" aria-labelledby="copyDrawerTitle" <?= $copyErrorOpen ? 'data-auto-open="true"' : '' ?>>
        <div class="drawer-header">
            <h2 id="copyDrawerTitle"><?= $drawerCopy['id'] ? 'Edit physical copy' : 'Add physical copy' ?></h2>
            <button type="button" class="drawer-close" data-drawer-close aria-label="Close panel">&times;</button>
        </div>
        <form method="post" action="<?= h(staffProcessUrl('study', $studyId)) ?>" class="drawer-body stack" data-location-form data-validate>
            <?php staffForm('copy-save'); ?>
            <input type="hidden" name="study_id" value="<?= h($studyId) ?>">
            <input type="hidden" name="copy_id" value="<?= h($drawerCopy['id']) ?>">

            <label>Copy ID
                <input name="copy_code" required maxlength="80" placeholder="e.g. CEIT-2025-001" value="<?= h($drawerCopy['copy_code']) ?>">
            </label>

            <p class="muted">Select Section, Cabinet, and Shelf—or leave all three blank when the shelf is unverified.</p>

            <div class="stack">
                <label>Section
                    <select name="section_id">
                        <option value="">No section</option>
                        <?php foreach ($layout['sections'] as $section): ?>
                            <option value="<?= h($section['id']) ?>" <?= (string) $section['id'] === (string) $drawerCopy['section_id'] ? 'selected' : '' ?>>
                                <?= h($section['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Cabinet
                    <select name="cabinet_id">
                        <option value="">No cabinet</option>
                        <?php foreach ($layout['cabinets'] as $cabinet): ?>
                            <option data-parent="<?= h($cabinet['section_id']) ?>" value="<?= h($cabinet['id']) ?>"
                                <?= (string) $cabinet['id'] === (string) $drawerCopy['cabinet_id'] ? 'selected' : '' ?>>
                                <?= h($cabinet['section_label']) ?> → <?= h($cabinet['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Shelf
                    <select name="shelf_id">
                        <option value="">No shelf</option>
                        <?php foreach ($layout['shelves'] as $shelf): ?>
                            <option data-parent="<?= h($shelf['cabinet_id']) ?>" value="<?= h($shelf['id']) ?>"
                                <?= (string) $shelf['id'] === (string) $drawerCopy['shelf_id'] ? 'selected' : '' ?>>
                                <?= h($shelf['section_label']) ?> → <?= h($shelf['cabinet_label']) ?> → <?= h($shelf['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div class="drawer-footer">
                <button type="button" class="btn btn-subtle" data-drawer-close>Cancel</button>
                <button class="btn btn-primary" type="submit" data-drawer-submit-btn><?= $drawerCopy['id'] ? 'Save copy' : 'Add copy' ?></button>
            </div>
        </form>
    </dialog>
<?php endif; ?>
