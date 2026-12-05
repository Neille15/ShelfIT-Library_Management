<?php
declare(strict_types=1);

function h(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(array $source, string $name): string
{
    return is_string($source[$name] ?? null) ? trim($source[$name]) : '';
}

function id(mixed $value): int
{
    return (int) (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
}

function url(string $path, array $params = []): string
{
    $params = array_filter($params, static fn ($value) => $value !== '' && $value !== null);
    return $path . ($params ? '?' . http_build_query($params) : '');
}

function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

function academicYear(int|string|null $year): string
{
    return $year === null ? 'Year unknown' : $year . '–' . ($year + 1);
}

function catalogRecordYear(array $record): ?int
{
    $year = $record['academic_year'] ?? null;
    if (($record['record_kind'] ?? null) === 'book') {
        $year = $record['publication_year'] ?? $year;
    }
    return $year === null ? null : (int) $year;
}

function academicRecordMetadata(array $record): string
{
    return implode(' · ', array_filter([
        $record['program'],
        academicYear($record['academic_year']),
        $record['study_type'],
    ]));
}
