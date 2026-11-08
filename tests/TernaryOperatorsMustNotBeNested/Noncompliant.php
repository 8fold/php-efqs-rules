<?php

declare(strict_types=1);

/** @return list<mixed> */
function noncompliantNestedTernaries(
    bool $isReady,
    bool $hasAccess,
    ?string $name,
): array {
    // The inner ternary is nested in the outer condition; both operators are
    // reported because both participate in the nested expression.
    $condition = ((($isReady) ? 'ready' : 'waiting') === 'ready')
        ? 'active'
        : 'inactive';

    // The inner ternary is nested in the then branch.
    $then = ($isReady)
        ? (($hasAccess) ? 'full' : 'partial')
        : 'none';

    // The inner ternary is nested in the else branch.
    $else = ($isReady)
        ? 'ready'
        : (($hasAccess) ? 'access' : 'none');

    // A shorthand ternary is still nested when it appears in a branch.
    $shorthand = ($isReady)
        ? ($name ?: 'anonymous')
        : 'missing';

    return [$condition, $then, $else, $shorthand];
}
