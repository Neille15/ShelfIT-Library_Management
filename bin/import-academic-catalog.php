<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/catalog.php';

function workbookXml(ZipArchive $workbook, string $path): SimpleXMLElement
{
    $entry = $workbook->getFromName($path);
    $xml = $entry === false ? false : simplexml_load_string($entry, options: LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    if ($xml === false) {
        throw new RuntimeException("Cannot read workbook entry $path.");
    }
    return $xml;
}

function workbookText(SimpleXMLElement $node): string
{
    $value = (string) $node->t;
    foreach ($node->r as $run) {
        $value .= (string) $run->t;
    }
    return $value;
}

function readWorkbookRows(string $path): array
{
    $workbook = new ZipArchive();
    if ($workbook->open($path, ZipArchive::RDONLY) !== true) {
        throw new RuntimeException('Cannot open the source XLSX workbook.');
    }

    try {
        $sharedStrings = [];
        if ($workbook->locateName('xl/sharedStrings.xml') !== false) {
            foreach (workbookXml($workbook, 'xl/sharedStrings.xml')->si as $item) {
                $sharedStrings[] = workbookText($item);
            }
        }
        $paths = [];
        foreach (workbookXml($workbook, 'xl/_rels/workbook.xml.rels')->Relationship as $relation) {
            $target = (string) $relation['Target'];
            $paths[(string) $relation['Id']] = str_starts_with($target, '/') ? ltrim($target, '/') : "xl/$target";
        }

        $tabs = [];
        $manifest = workbookXml($workbook, 'xl/workbook.xml');
        foreach ($manifest->sheets->sheet as $sheet) {
            $name = (string) $sheet['name'];
            $relationship = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $sheetPath = $paths[(string) $relationship['id']] ?? '';
            if (!preg_match('~^xl/worksheets/[a-z0-9_-]+\.xml$~iD', $sheetPath)) {
                throw new RuntimeException("Cannot resolve the worksheet for $name.");
            }
            $tabs[$name] = [];
            foreach (workbookXml($workbook, $sheetPath)->sheetData->row as $row) {
                $values = [];
                foreach ($row->c as $cell) {
                    $value = (string) $cell->v;
                    $value = match ((string) $cell['t']) {
                        's' => $sharedStrings[(int) $value] ?? throw new RuntimeException('Invalid shared string reference.'),
                        'inlineStr' => workbookText($cell->is),
                        default => $value,
                    };
                    if (trim($value) !== '' && preg_match('/^[A-Z]+/', (string) $cell['r'], $column)) {
                        $values[$column[0]] = trim($value);
                    }
                }
                if ($values) {
                    $tabs[$name][(int) $row['r']] = $values;
                }
            }
        }
        return $tabs;
    } finally {
        $workbook->close();
    }
}

function paperType(string $value, string $source): string
{
    $label = preg_replace('/\s*\|\s*/', '|', strtoupper($value));
    return match ($label) {
        'THESIS' => 'Thesis',
        'CAPSTONE', 'RESEARCH|CAPSTONE' => 'Capstone',
        'RESEARCH', 'RESEACH', 'RESERCH', "RESEARCH\x60" => 'Research',
        'PRACTICUM' => 'Practicum',
        'REPORT' => 'Report',
        'FEASIB' => 'Feasibility Study',
        '' => 'Unclassified',
        default => throw new RuntimeException("$source has an unrecognized paper type: $value."),
    };
}

function recordIdentity(array $record): string
{
    $normalize = static fn (string $value): string => mb_convert_case(
        trim(preg_replace('/[\s\p{Z}]+/u', ' ', $value)), MB_CASE_FOLD, 'UTF-8'
    );

    return hash('sha256', json_encode([
        $normalize($record['title']),
        $normalize(str_replace([',', ';'], ' ', $record['authors'])),
        $record['academic_year'] === null ? null : (int) $record['academic_year'],
        $record['study_type'],
    ], JSON_THROW_ON_ERROR));
}

function collectCatalogRecords(array $tabs, array &$report): array
{
    // Sheet3's header uses a different layout from its data rows.
    $layout = [
        'Sheet1' => ['E', 'N', 'O', 'P', 'Q'],
        'Sheet2' => ['E', 'M', 'N', 'O', 'P'],
        'Sheet3' => ['C', 'M', 'N', 'O', 'P'],
    ];
    if (array_keys($tabs) !== array_keys($layout)) {
        throw new RuntimeException('Expected Sheet1, Sheet2, and Sheet3 in the source workbook.');
    }

    $records = [];
    $catalogCodes = [];
    foreach ($layout as $tab => [$titleHeader, $lastMember, $technicalAdviser, $projectAdviser, $department]) {
        if (($tabs[$tab][2][$titleHeader] ?? '') !== 'APPROVED OFFICIAL LONG TITLE') {
            throw new RuntimeException("$tab has an unexpected heading layout.");
        }
        $report['tabs'][$tab] = ['candidates' => 0, 'types' => []];
        foreach ($tabs[$tab] as $number => $row) {
            if ($number < 3) {
                continue;
            }
            $source = $tab . '!' . $number;
            $title = $row['E'] ?? '';
            if ($title === '') {
                $report['review']['missing_title'][] = $source;
                continue;
            }

            $members = array_filter(array_map(static fn ($column) => $row[$column] ?? '', range('G', $lastMember)),
                static fn (string $member): bool => $member !== '');
            $advisers = array_unique(array_filter([$row[$technicalAdviser] ?? '', $row[$projectAdviser] ?? '']));
            $program = $row[$department] ?? '';
            $program = match (strtoupper($program)) {
                'CIVIL ENGINEERING' => 'Civil Engineering',
                'BSEE', 'ELECTRICAL ENGINEERING' => 'Electrical Engineering',
                'BSIT', 'INFORMATION TECHNOLOGY' => 'Information Technology',
                default => $program,
            };
            $yearText = $row['B'] ?? '';
            if ($yearText !== '' && !preg_match('/^(?:19|20)\d{2}(?:\.0+)?$/D', $yearText)) {
                throw new RuntimeException("$source has an unexpected academic year.");
            }
            $countText = $row['F'] ?? '';
            $count = preg_match('/^\d+(?:\.0+)?$/D', $countText) ? (int) $countText : null;
            if ($countText !== '' && ($count === null || $count > 65535)) {
                $report['review']['invalid_copy_count'][] = $source;
                $count = null;
            }

            $record = [
                'source' => $source,
                'title' => $title,
                'authors' => implode('; ', $members),
                'adviser' => $advisers ? implode('; ', $advisers) : 'not included',
                'program' => $program,
                'academic_year' => $yearText === '' ? null : (int) $yearText,
                'study_type' => paperType($row['C'] ?? '', $source),
                'catalog_code' => $row['D'] ?? null,
                'reported_copy_count' => $count,
            ];
            foreach (['title' => 255, 'authors' => 500, 'adviser' => 255, 'program' => 120, 'catalog_code' => 80] as $field => $limit) {
                if (mb_strlen($record[$field] ?? '') > $limit) {
                    throw new RuntimeException("$source exceeds the database limit for $field.");
                }
            }
            $identity = recordIdentity($record);
            if (isset($records[$identity])) {
                $first = $records[$identity];
                foreach (['program', 'catalog_code', 'reported_copy_count'] as $field) {
                    if ($first[$field] !== $record[$field]) {
                        throw new RuntimeException("$source and {$first['source']} match by paper identity but differ in $field.");
                    }
                }
                $report['review']['duplicate_paper'][$source] = $first['source'];
                continue;
            }
            if (!$members) {
                $report['review']['missing_authors'][] = $source;
            }
            if ($record['academic_year'] === null) {
                $report['review']['missing_year'][] = $source;
            }
            if ($program === '') {
                $report['review']['missing_department'][] = $source;
            }
            if ($record['study_type'] === 'Unclassified') {
                $report['review']['unclassified'][] = $source;
            }
            if ($record['catalog_code'] !== null) {
                $catalogCodes[mb_strtolower($record['catalog_code'])][] = $source;
            }
            $records[$identity] = $record;
            $report['tabs'][$tab]['candidates']++;
            $type = $record['study_type'];
            $report['tabs'][$tab]['types'][$type] = ($report['tabs'][$tab]['types'][$type] ?? 0) + 1;
        }
    }

    $report['review']['reused_catalog_codes'] = array_filter($catalogCodes, static fn (array $rows): bool => count($rows) > 1);
    return $records;
}

function importCatalogRecords(array $records, bool $apply, array &$report): void
{
    $report['database'] = db()->query('SELECT DATABASE()')->fetchColumn();
    $lockName = 'shelfit-academic-import:' . $report['database'];
    if ($apply && (int) query('SELECT GET_LOCK(?, 10)', [$lockName])->fetchColumn() !== 1) {
        throw new RuntimeException('Another catalog import holds the database lock.');
    }

    try {
        if ($apply) {
            db()->beginTransaction();
        }
        $known = [];
        $sql = "SELECT id, title, authors, academic_year, study_type, catalog_import_key FROM studies WHERE record_kind = 'study'";
        foreach (query($sql . ($apply ? ' FOR UPDATE' : '')) as $record) {
            $known[recordIdentity($record)] ??= (int) $record['id'];
            if ($record['catalog_import_key'] !== null) {
                $known[$record['catalog_import_key']] = (int) $record['id'];
            }
        }
        $insert = db()->prepare("INSERT INTO studies (title, authors, adviser, program, academic_year, study_type,
            summary, catalog_code, reported_copy_count, catalog_import_key)
            VALUES (?, ?, ?, ?, ?, ?, '', ?, ?, ?)");

        foreach ($records as $identity => $record) {
            if (isset($known[$identity])) {
                $report['existing_matches'][$record['source']] = $known[$identity];
                continue;
            }
            $tab = explode('!', $record['source'], 2)[0];
            $report['new_by_tab'][$tab] = ($report['new_by_tab'][$tab] ?? 0) + 1;
            $report['new_by_type'][$record['study_type']] = ($report['new_by_type'][$record['study_type']] ?? 0) + 1;
            if ($apply) {
                $insert->execute([
                    $record['title'], $record['authors'], $record['adviser'], $record['program'],
                    $record['academic_year'], $record['study_type'], $record['catalog_code'],
                    $record['reported_copy_count'], $identity,
                ]);
            }
        }
        if ($apply) {
            db()->commit();
        }
    } finally {
        if ($apply) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            query('SELECT RELEASE_LOCK(?)', [$lockName])->closeCursor();
        }
    }
}

if (PHP_SAPI !== 'cli' || $argc !== 3 || !in_array($argv[1], ['--dry-run', '--apply'], true)) {
    fwrite(STDERR, "Usage: php bin/import-academic-catalog.php [--dry-run|--apply] source.xlsx\n");
    exit(1);
}

try {
    $apply = $argv[1] === '--apply';
    $report = [
        'mode' => $apply ? 'apply' : 'dry-run',
        'source_sha256' => hash_file('sha256', $argv[2]),
        'tabs' => [], 'new_by_tab' => [], 'new_by_type' => [], 'existing_matches' => [], 'review' => [],
    ];
    $records = collectCatalogRecords(readWorkbookRows($argv[2]), $report);
    $report['candidates'] = count($records);
    importCatalogRecords($records, $apply, $report);
    $report['new'] = array_sum($report['new_by_tab']);
    echo json_encode($report, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
