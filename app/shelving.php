<?php
declare(strict_types=1);

const ACADEMIC_STUDIES_SECTION = 'Academic Studies';

function academicCompartment(array $location): ?array
{
    if (($location['section_label'] ?? null) !== ACADEMIC_STUDIES_SECTION
        || !preg_match('/^S0([1-9])-0([1-8])$/D', $location['shelf_label'] ?? $location['label'] ?? '', $parts)) {
        return null;
    }
    $shelf = (int) $parts[1];
    if (($location['cabinet_label'] ?? null) !== "Shelf $shelf") {
        return null;
    }
    $slot = (int) $parts[2];
    return [
        'shelf_id' => (int) ($location['shelf_id'] ?? $location['id']),
        'shelf' => $shelf,
        'side' => $slot <= 4 ? 'L' : 'R',
        'row' => ($slot - 1) % 4 + 1,
    ];
}

function compartmentCode(array $compartment): string
{
    return sprintf('%d-%s%d', $compartment['shelf'], $compartment['side'], $compartment['row']);
}

function compartmentText(array $compartment): string
{
    return sprintf('Shelf %d · %s · Row %d', $compartment['shelf'],
        $compartment['side'] === 'L' ? 'Left' : 'Right', $compartment['row']);
}

function plannedLocation(array $location): ?array
{
    if ($location['position'] === null) {
        return null;
    }
    $compartment = academicCompartment($location);
    $position = (int) $location['position'];
    if (!$compartment) {
        return [
            'text' => locationText($location) . ' · Book ' . $position,
            'code' => null,
            'compartment' => null,
        ];
    }
    return [
        'text' => compartmentText($compartment) . ' · Book ' . $position,
        'code' => sprintf('%s-%02d', compartmentCode($compartment), $position),
        'compartment' => compartmentCode($compartment),
    ];
}

function lookupPlacementCode(string $search): ?array
{
    if (preg_match('/^([1-9])-([LRlr])([1-4])-([0-9]{1,2})$/D', $search, $parts)) {
        $side = strtoupper($parts[2]);
        $position = (int) $parts[4];
        $slot = (int) $parts[3] + ($side === 'R' ? 4 : 0);
        $shelf = (int) $parts[1];
    } elseif (preg_match('/^S0([1-9])-0([1-8])-([0-9]{1,2})$/Di', $search, $parts)) {
        $shelf = (int) $parts[1];
        $slot = (int) $parts[2];
        $position = (int) $parts[3];
    } else {
        return null;
    }
    return $position > 0 ? [sprintf('S%02d-%02d', $shelf, $slot), $position, "Shelf $shelf"] : null;
}
