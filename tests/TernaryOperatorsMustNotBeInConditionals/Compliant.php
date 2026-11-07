<?php

declare(strict_types=1);

/** @return list<mixed> */
function compliantTernaryConditions(
    bool $flag,
    int $value,
    ?string $status,
): array {
    // Extracting the ternary before the condition keeps the conditional flat.
    $ready = ($flag) ? true : false;
    if ($ready) {
        $result = 1;
    }

    // Ternaries outside conditional conditions remain valid.
    $label = ($flag) ? 'ready' : 'waiting';

    // Null coalescing is not a ternary.
    $name = $status ?? 'unknown';

    // switch and match subjects are excluded from this convention.
    switch (($flag) ? 'ready' : 'waiting') {
        case 'ready':
            $switch = true;
            break;
        default:
            $switch = false;
    }

    $match = match (($flag) ? 'ready' : 'waiting') {
        'ready' => true,
        default => false,
    };

    // A ternary in a conditional body is not in the condition.
    if ($flag) {
        $body = ($value > 0) ? $value : 0;
    }

    return [$result ?? null, $label, $name, $switch, $match, $body ?? null];
}
