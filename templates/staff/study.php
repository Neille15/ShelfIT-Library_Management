    <?php
    $fields = $record;
    $additionalAuthors = preg_split('/\s*;\s*/u', $record['authors'] ?? '') ?: [''];
    $author = array_shift($additionalAuthors);
    if ($error && $action === 'study-save') {
        $fields = [];
        foreach (['title', 'adviser', 'program', 'year', 'study_type', 'summary',
            'record_kind', 'isbn', 'publisher', 'cover_url', 'catalog_code', 'reported_copy_count'] as $field) {
            $fields[$field] = input($_POST, $field);
        }
        $author = input($_POST, 'authors');
        $postedAuthors = $_POST['additional_authors'] ?? [];
        $additionalAuthors = is_array($postedAuthors) ? array_filter($postedAuthors, 'is_string') : [];
        if (!array_key_exists('year', $_POST)) {
            $fields['year'] = input($_POST, $fields['record_kind'] === 'book' ? 'publication_year' : 'academic_year');
        }
        if (!array_key_exists('program', $_POST) && $fields['record_kind'] === 'book') {
            $fields['program'] = input($_POST, 'collection');
        }
        $assigned = is_array($_POST['tags'] ?? null) ? array_map('id', $_POST['tags']) : [];
    }
    $kind = ($fields['record_kind'] ?? input($_GET, 'kind')) === 'study' ? 'study' : 'book';
    $isBook = $kind === 'book';
    $originalKind = $record['record_kind'] ?? $kind;
    $required = catalogRecordRequirements($record, $kind);
    $normalRequired = catalogRecordRequirements($record, $originalKind);
    ?>
    <div class="split">
        <section class="stack">
            <h2><?= $studyId ? 'Edit catalog record' : 'Add to catalog' ?></h2>
            <form method="post" action="<?= h(staffProcessUrl($view, $studyId)) ?>" class="panel stack" data-validate>
                <?php staffForm('study-save'); ?>
                <input type="hidden" name="study_id" value="<?= h($studyId ?: null) ?>">
                <label>Record type <select name="record_kind" data-record-kind data-original-kind="<?= h($originalKind) ?>">
                    <option value="book" <?= $isBook ? 'selected' : '' ?>>Book</option>
                    <option value="study" <?= !$isBook ? 'selected' : '' ?>>Academic paper</option>
                </select></label>
                <label>Title <input name="title" maxlength="255" value="<?= h($fields['title'] ?? '') ?>" required></label>
                <div class="stack" data-author-fields>
                    <label>Author <input name="authors" maxlength="500" value="<?= h($author) ?>" required></label>
                    <div class="stack author-list" data-additional-authors><?php foreach ($additionalAuthors as $name) additionalAuthorRow($name); ?></div>
                    <div><button type="button" data-add-author hidden>Add author</button></div>
                    <template data-author-template><?php additionalAuthorRow(''); ?></template>
                </div>
                <label>Adviser <input name="adviser" maxlength="255" value="<?= h($fields['adviser'] ?? '') ?>"
                    <?= $required['adviser'] ? 'required' : '' ?> <?= !$normalRequired['adviser'] ? 'data-required-on-kind-change' : '' ?>></label>
                <div class="fields two-fields">
                    <label>Degree program <input name="program" maxlength="120" value="<?= h($fields['program'] ?? '') ?>"
                        <?= $required['program'] ? 'required' : '' ?> <?= !$normalRequired['program'] ? 'data-required-on-kind-change' : '' ?>></label>
                    <label><span data-record-year-label><?= $isBook ? 'Publication year' : 'Academic year starts in' ?></span>
                        <input name="year" type="number" min="<?= $isBook ? '1' : '1900' ?>" max="2199" step="1"
                            value="<?= h($fields['year'] ?? catalogRecordYear($record)) ?>"
                            <?= $required['year'] ? 'required' : '' ?> <?= !$normalRequired['year'] ? 'data-required-on-kind-change' : '' ?>>
                    </label>
                </div>
                <div data-study-fields class="stack">
                    <label>Paper type <select name="study_type" <?= !$isBook ? 'required' : '' ?>>
                        <option value="">Choose a paper type</option>
                        <?php foreach (STUDY_TYPES as $type): ?>
                            <option <?= $type === ($fields['study_type'] ?? '') ? 'selected' : '' ?>><?= h($type) ?></option>
                        <?php endforeach; ?>
                    </select></label>
                    <div class="fields two-fields">
                        <label>Catalog code <input name="catalog_code" maxlength="80" value="<?= h($fields['catalog_code'] ?? '') ?>"></label>
                        <label>Reported copy count <input name="reported_copy_count" type="number" min="0" max="65535" value="<?= h($fields['reported_copy_count'] ?? '') ?>"></label>
                    </div>
                </div>
                <div class="stack" data-book-fields>
                    <label>ISBN <input name="isbn" maxlength="20" value="<?= h($fields['isbn'] ?? '') ?>"></label>
                    <label>Publisher <input name="publisher" maxlength="255" value="<?= h($fields['publisher'] ?? '') ?>"></label>
                    <label>Cover image URL <input name="cover_url" type="url" maxlength="500" value="<?= h($fields['cover_url'] ?? '') ?>" placeholder="Optional HTTPS image URL"></label>
                </div>
                <label>Abstract or summary <textarea name="summary" maxlength="5000" rows="4"><?= h($fields['summary'] ?? '') ?></textarea></label>
                <?php if ($tags): ?>
                    <fieldset><legend>Subjects</legend><div class="choices">
                        <?php foreach ($tags as $tag): ?>
                            <label><input type="checkbox" name="tags[]" value="<?= h($tag['id']) ?>"
                                <?= in_array($tag['id'], $assigned, true) ? 'checked' : '' ?>> <?= h($tag['name']) ?></label>
                        <?php endforeach; ?>
                    </div></fieldset>
                <?php else: ?>
                    <p class="muted">You can add subject tags from <a href="<?= h(staffUrl('tags')) ?>">Subjects</a>.</p>
                <?php endif; ?>
                <div><button class="primary" type="submit">Save record</button></div>
            </form>
            <?php if ($studyId): ?>
                <div class="actions">
                    <?php if ($record['archived_at'] === null): ?>
                        <a class="button" href="<?= h(url('../study.php', ['id' => $studyId])) ?>">View in catalog</a>
                    <?php endif; ?>
                    <form method="post" action="<?= h(staffProcessUrl($view, $studyId)) ?>">
                        <?php staffForm($record['archived_at'] === null ? 'study-archive' : 'study-restore'); ?>
                        <input type="hidden" name="study_id" value="<?= h($studyId) ?>">
                        <button type="submit"><?= $record['archived_at'] === null ? 'Archive study' : 'Restore to catalog' ?></button>
                    </form>
                </div>
                <?php if ($record['archived_at'] !== null): ?>
                    <details class="panel">
                        <summary>Delete permanently</summary>
                        <form method="post" action="<?= h(staffProcessUrl($view, $studyId)) ?>" class="stack detail-body">
                            <?php staffForm('study-delete'); ?>
                            <input type="hidden" name="study_id" value="<?= h($studyId) ?>">
                            <p>This permanently removes the study and its physical copy records. This action cannot be undone.</p>
                            <div><button class="danger" type="submit">Permanently delete study</button></div>
                        </form>
                    </details>
                <?php endif; ?>
            <?php endif; ?>
        </section>
        <section class="stack">
            <h2>Physical copies</h2>
            <?php if ($studyId): ?>
                <?php if ($plan = $record['planned_location'] ?? null): ?>
                    <div class="panel stack">
                        <p><strong>Planned location</strong></p>
                        <p><?= h($plan['text']) ?><?php if ($plan['code'] !== null): ?> <span class="location-code"><?= h($plan['code']) ?></span><?php endif; ?></p>
                    </div>
                <?php endif; ?>
                <?php foreach ($copies as $copy) copyForm($studyId, $copy, $layout, $error && $action === 'copy-save' && $copy['id'] === id($_POST['copy_id'] ?? null)); ?>
                <?php copyForm($studyId, [], $layout, !$copies || ($error && $action === 'copy-save' && !id($_POST['copy_id'] ?? null))); ?>
            <?php else: ?>
                <p class="panel">Save the record to start adding physical copies.</p>
            <?php endif; ?>
        </section>
    </div>
