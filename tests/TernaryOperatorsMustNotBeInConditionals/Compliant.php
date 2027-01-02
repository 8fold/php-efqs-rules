<?php

declare(strict_types=1);

use Eightfold\EfqsContracts\Callables\StandaloneFunction;

/** @return list<mixed> */
#[StandaloneFunction]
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

    // Extract the subject before switch; selection subjects have their own convention.
    $switchState = ($flag) ? 'ready' : 'waiting';
    switch ($switchState) {
        case 'ready':
            $switch = true;
            break;
        default:
            $switch = false;
    }

    $matchState = ($flag) ? 'ready' : 'waiting';
    $match = match ($matchState) {
        'ready' => true,
        default => false,
    };

    // A ternary in a conditional body is not in the condition.
    if ($flag) {
        $body = ($value > 0) ? $value : 0;
    }

    return [$result ?? null, $label, $name, $switch, $match, $body ?? null];
}
