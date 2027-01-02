<?php

declare(strict_types=1);

use Eightfold\EfqsContracts\Callables\StandaloneFunction;

/** @return list<mixed> */
#[StandaloneFunction]
function compliantTernarySwitchMatch(
    bool $flag,
    ?string $status,
): array {
    // Extracting the ternary before selection keeps the subject flat.
    $state = ($flag) ? 'ready' : 'waiting';
    switch ($state) {
        case 'ready':
            $switch = true;
            break;
        default:
            $switch = false;
    }

    $subject = ($status !== null) ? $status : 'unknown';
    $match = match ($subject) {
        'ready' => true,
        default => false,
    };

    // Null coalescing is not a ternary.
    $fallback = $status ?? 'unknown';

    return [$switch, $match, $fallback];
}
