<?php

declare(strict_types=1);

/** @return list<mixed> */
function noncompliantTernaryConditions(
    bool $flag,
    int $value,
    string $status,
): array {
    // A full ternary directly in an if condition is a second branching.
    if ($flag ? true : false) {
        $if = 1;
    }

    // The shorthand ternary is also a ternary operator.
    if ($status ?: 'unknown') {
        $short = 1;
    }

    // elseif conditions have the same readability boundary as if.
    if ($flag) {
        $branch = 1;
    } elseif ($value > 0 ? true : false) {
        $branch = 2;
    }

    // A ternary condition nested inside another ternary condition is included.
    if (($flag ? $value : 0) ? true : false) {
        $nested = 1;
    }

    // Loop conditions are conditional expressions too.
    while ($value > 0 ? true : false) {
        break;
    }

    // do…while conditions are conditional expressions too.
    do {
        $value--;
    } while ($status ?: 'unknown');

    // The for condition is checked even when its initializer and increment
    // contain no ternaries.
    for ($index = 0; $index < ($flag ? $value : 0); ++$index) {
        $for = $index;
    }

    return [$if ?? null, $short ?? null, $branch ?? null, $nested ?? null, $for ?? null];
}
