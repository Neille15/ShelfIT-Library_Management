<?php
declare(strict_types=1);

function catalogRecordRequirements(array $record, string $kind): array
{
    // Older records with incomplete metadata can still be edited in their current record type.
    $newKind = ($record['record_kind'] ?? null) !== $kind;
    return [
        'adviser' => $newKind || $record['adviser'] !== '',
        'program' => $newKind || $record['program'] !== '',
        'year' => $newKind || catalogRecordYear($record) !== null,
    ];
}

function catalogAuthors(): string
{
    $authors = [textField('authors', 'Author', 500)];
    $additional = $_POST['additional_authors'] ?? [];
    if (!is_array($additional)) {
        throw new StaffValidation('Enter each additional author as text.');
    }
    foreach ($additional as $author) {
        if (!is_string($author)) {
            throw new StaffValidation('Enter each additional author as text.');
        }
        if (trim($author) !== '') {
            $authors[] = trim($author);
        }
    }
    $authors = implode('; ', $authors);
    if (!mb_check_encoding($authors, 'UTF-8') || mb_strlen($authors) > 500) {
        throw new StaffValidation('Author names must contain at most 500 characters in total.');
    }
    return $authors;
}

function catalogRecordFields(array $record, string $kind): array
{
    $isBook = $kind === 'book';
    $required = catalogRecordRequirements($record, $kind);
    $title = textField('title', 'Title', 255);
    $authors = catalogAuthors();
    $adviser = textField('adviser', 'Adviser', 255, $required['adviser']);
    $programField = $isBook && !array_key_exists('program', $_POST) ? 'collection' : 'program';
    $program = textField($programField, 'Degree program', 120, $required['program']);
    $yearField = array_key_exists('year', $_POST) ? 'year' : ($isBook ? 'publication_year' : 'academic_year');
    $yearInput = input($_POST, $yearField);
    $year = id($yearInput) ?: null;
    $yearLabel = $isBook ? 'Publication year' : 'Academic year';
    $minimumYear = $isBook ? 1 : 1900;
    if ($yearInput === '' && $required['year']) {
        throw new StaffValidation("$yearLabel is required.");
    }
    if ($yearInput !== '' && ($year === null || $year < $minimumYear || $year > 2199)) {
        throw new StaffValidation("$yearLabel must be a whole number between $minimumYear and 2199.");
    }
    $type = input($_POST, 'study_type');
    if (!$isBook && !in_array($type, STUDY_TYPES, true)) {
        throw new StaffValidation('Choose an academic paper type.');
    }
    $coverUrl = $isBook ? textField('cover_url', 'Cover image URL', 500, false) : '';
    if ($coverUrl !== '' && (!filter_var($coverUrl, FILTER_VALIDATE_URL)
        || parse_url($coverUrl, PHP_URL_SCHEME) !== 'https')) {
        throw new StaffValidation('Use a valid HTTPS cover image URL.');
    }
    $copyCount = null;
    $copyCountInput = input($_POST, 'reported_copy_count');
    if (!$isBook && $copyCountInput !== '') {
        $copyCount = filter_var($copyCountInput, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 65535],
        ]);
        if ($copyCount === false) {
            throw new StaffValidation('Enter a whole reported copy count between 0 and 65535.');
        }
    }
    $catalogCode = $isBook ? '' : textField('catalog_code', 'Catalog code', 80, false);
    return [
        $title,
        $authors,
        $adviser,
        $program,
        $year >= 1900 ? $year : null,
        $isBook ? $year : null,
        $isBook ? 'Book' : $type,
        textField('summary', 'Abstract or summary', 5000, false),
        $kind,
        $isBook ? textField('isbn', 'ISBN', 20, false) : '',
        $isBook ? textField('publisher', 'Publisher', 255, false) : '',
        $coverUrl,
        $catalogCode === '' ? null : $catalogCode,
        $copyCount,
    ];
}

function saveStudy(): never
{
    $studyId = id($_POST['study_id'] ?? null);
    $kind = input($_POST, 'record_kind');
    if (!in_array($kind, ['book', 'study'], true)) {
        throw new StaffValidation('Choose a record type.');
    }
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
        $record = [];
        if ($studyId) {
            $record = query('SELECT record_kind, adviser, program, academic_year, publication_year
                FROM studies WHERE id = ? FOR UPDATE', [$studyId])->fetch();
            if (!$record) {
                throw new StaffValidation('That study could not be found.');
            }
        }
        $data = catalogRecordFields($record, $kind);
        if ($studyId) {
            query('UPDATE studies SET title = ?, authors = ?, adviser = ?, program = ?,
                academic_year = ?, publication_year = ?, study_type = ?, summary = ?, record_kind = ?, isbn = ?,
                publisher = ?, cover_url = ?, catalog_code = ?, reported_copy_count = ?
                WHERE id = ?', [...$data, $studyId]);
        } else {
            query('INSERT INTO studies (title, authors, adviser, program, academic_year, publication_year, study_type, summary,
                record_kind, isbn, publisher, cover_url, catalog_code, reported_copy_count)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $data);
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
