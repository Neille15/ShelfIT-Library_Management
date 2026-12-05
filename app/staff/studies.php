<?php
declare(strict_types=1);

function saveStudy(): never
{
    $studyId = id($_POST['study_id'] ?? null);
    $kind = input($_POST, 'record_kind') === 'book' ? 'book' : 'study';
    $yearInput = input($_POST, 'academic_year');
    $year = id($yearInput);
    $publicationYear = id($_POST['publication_year'] ?? null);
    $type = input($_POST, 'study_type');
    if ($kind === 'study' && (!$studyId || $yearInput !== '') && ($year < 1900 || $year > 2199)) {
        throw new StaffValidation('Enter a starting academic year between 1900 and 2199.');
    }
    if ($kind === 'study' && !in_array($type, STUDY_TYPES, true)) {
        throw new StaffValidation('Choose an academic paper type.');
    }
    if ($kind === 'book' && $publicationYear > 2199) {
        throw new StaffValidation('Enter a publication year before 2200.');
    }
    $coverUrl = input($_POST, 'cover_url');
    if ($coverUrl !== '' && (!filter_var($coverUrl, FILTER_VALIDATE_URL)
        || parse_url($coverUrl, PHP_URL_SCHEME) !== 'https')) {
        throw new StaffValidation('Use a valid HTTPS cover image URL.');
    }
    $copyCount = null;
    $copyCountInput = input($_POST, 'reported_copy_count');
    if ($kind === 'study' && $copyCountInput !== '') {
        $copyCount = filter_var($copyCountInput, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 65535],
        ]);
        if ($copyCount === false) {
            throw new StaffValidation('Enter a whole reported copy count between 0 and 65535.');
        }
    }
    $catalogCode = $kind === 'study' ? textField('catalog_code', 'Catalog code', 80, false) : '';
    $data = [
        textField('title', 'Title', 255),
        textField('authors', 'Authors', 500),
        $kind === 'study' ? textField('adviser', 'Adviser', 255, false) : '',
        $kind === 'study' ? textField('program', 'Degree program', 120, !$studyId)
            : textField(array_key_exists('collection', $_POST) ? 'collection' : 'program', 'Collection', 120, false),
        ($kind === 'study' ? $year : $publicationYear) ?: null,
        $kind === 'study' ? $type : 'Book',
        textField('summary', 'Abstract or summary', 5000, false),
        $kind,
        textField('isbn', 'ISBN', 20, false),
        textField('publisher', 'Publisher', 255, false),
        $coverUrl,
        $catalogCode === '' ? null : $catalogCode,
        $copyCount,
    ];
    $postedTags = $_POST['tags'] ?? [];
    if (!is_array($postedTags)) {
        throw new StaffValidation('Choose subjects from the list.');
    }
    $tagIds = array_unique(array_map('id', $postedTags));
    if (in_array(0, $tagIds, true)) {
        throw new StaffValidation('Choose subjects from the list.');
    }

    db()->beginTransaction();
    try {
        if ($studyId) {
            if (!query('SELECT id FROM studies WHERE id = ? FOR UPDATE', [$studyId])->fetchColumn()) {
                throw new StaffValidation('That study could not be found.');
            }
            query('UPDATE studies SET title = ?, authors = ?, adviser = ?, program = ?,
                academic_year = ?, study_type = ?, summary = ?, record_kind = ?, isbn = ?,
                publisher = ?, cover_url = ?, catalog_code = ?, reported_copy_count = ?
                WHERE id = ?', [...$data, $studyId]);
        } else {
            query('INSERT INTO studies (title, authors, adviser, program, academic_year, study_type, summary,
                record_kind, isbn, publisher, cover_url, catalog_code, reported_copy_count)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $data);
            $studyId = (int) db()->lastInsertId();
        }
        query('DELETE FROM study_tags WHERE study_id = ?', [$studyId]);
        foreach ($tagIds as $tagId) {
            query('INSERT INTO study_tags (study_id, tag_id) VALUES (?, ?)', [$studyId, $tagId]);
        }
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
    staffDone($kind === 'book' ? 'Book saved.' : 'Study saved.', staffUrl('study', ['id' => $studyId]));
}

function saveCopy(): never
{
    $studyId = id($_POST['study_id'] ?? null);
    requireRecord('studies', $studyId);
    $copyId = id($_POST['copy_id'] ?? null);
    if ($copyId && !query('SELECT id FROM copies WHERE id = ? AND study_id = ?', [$copyId, $studyId])->fetchColumn()) {
        throw new StaffValidation('That copy could not be found for this study.');
    }
    $code = textField('copy_code', 'Copy ID', 80);
    $selection = [input($_POST, 'section_id'), input($_POST, 'cabinet_id'), input($_POST, 'shelf_id')];
    $shelfId = null;
    if ($selection !== ['', '', '']) {
        [$sectionId, $cabinetId, $shelfId] = array_map('id', $selection);
        if (!query('SELECT sh.id FROM shelves sh JOIN cabinets c ON c.id = sh.cabinet_id
            WHERE sh.id = ? AND sh.cabinet_id = ? AND c.section_id = ?', [$shelfId, $cabinetId, $sectionId])->fetchColumn()) {
            throw new StaffValidation('Choose a shelf in the selected cabinet and section, or clear all location fields.');
        }
    }
    try {
        if ($copyId) {
            query('UPDATE copies SET copy_code = ?, shelf_id = ? WHERE id = ? AND study_id = ?', [$code, $shelfId, $copyId, $studyId]);
        } else {
            query('INSERT INTO copies (study_id, copy_code, shelf_id) VALUES (?, ?, ?)', [$studyId, $code, $shelfId]);
        }
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? null) === 1062) {
            throw new StaffValidation('That copy ID is already in use.');
        }
        throw $error;
    }
    staffDone('Copy saved.', staffUrl('study', ['id' => $studyId]));
}

function deleteArchivedStudy(int $studyId): never
{
    db()->beginTransaction();
    try {
        $study = query('SELECT archived_at FROM studies WHERE id = ? FOR UPDATE', [$studyId])->fetch();
        if (!$study) {
            throw new StaffValidation('That study could not be found.');
        }
        if ($study['archived_at'] === null) {
            throw new StaffValidation('Archive the study before deleting it permanently.');
        }

        query('DELETE FROM copies WHERE study_id = ?', [$studyId]);
        query('DELETE FROM studies WHERE id = ?', [$studyId]);
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
    staffDone('Archived study permanently deleted.', staffUrl('studies', ['archived' => 1]));
}

function setStudyArchived(bool $archive): never
{
    $studyId = id($_POST['study_id'] ?? null);
    requireRecord('studies', $studyId);

    $timestamp = $archive ? 'CURRENT_TIMESTAMP' : 'NULL';
    query("UPDATE studies SET archived_at = $timestamp WHERE id = ?", [$studyId]);
    staffDone($archive ? 'Study archived.' : 'Study restored.', staffUrl('study', ['id' => $studyId]));
}

function deleteCopy(): never
{
    $studyId = id($_POST['study_id'] ?? null);
    $removed = query('DELETE FROM copies WHERE id = ? AND study_id = ?', [id($_POST['copy_id'] ?? null), $studyId])->rowCount();
    if (!$removed) {
        throw new StaffValidation('That copy could not be found for this study.');
    }
    staffDone('Copy removed.', staffUrl('study', ['id' => $studyId]));
}
