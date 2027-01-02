<?php

declare(strict_types=1);

use Eightfold\EfqsContracts\Callables\StandaloneFunction;

/** @return list<mixed> */
#[StandaloneFunction]
function compliantNestedTernaries(
    bool $isReady,
    bool $hasAccess,
    ?string $name,
): array {
    // A flat ternary is compliant when its condition is grouped.
    $state = ($isReady) ? 'ready' : 'waiting';

    // Extraction keeps each ternary to one branching level.
    $access = ($hasAccess) ? 'full' : 'partial';
    $label = ($isReady) ? $access : 'none';

    // match (true) is the documented visible form for multi-way selection.
    $description = match (true) {
        $isReady && $hasAccess => 'full',
        $isReady => 'partial',
        default => 'none',
    };

    // Null coalescing is not a ternary operator.
    $fallback = $name ?? 'anonymous';

    return [$state, $label, $description, $fallback];
}
