<?php

declare(strict_types=1);

/**
 * @param list<int> $values
 */
function noncompliantNestedLoops(array $values): void
{
    foreach ($values as $outer) {
        foreach ($values as $inner) { // Nested foreach: depth 2 is the boundary.
            if ($outer === $inner) {
                continue;
            }
        }
    }

    for ($index = 0; $index < count($values); ++$index) {
        while ($index < 1) { // Nested while: a different loop form is still nested.
            break;
        }
    }

    do {
        for ($index = 0; $index < 1; ++$index) { // Nested for inside do...while.
            break;
        }
    } while (false);

    while (false) // phpcs:ignore Generic.ControlStructures.InlineControlStructure.NotAllowed -- no outer block
    foreach ($values as $value) { // Nested statement without an outer block.
        if ($value === 0) {
            continue;
        }
    }

    for ($outer = 0; $outer < 1; ++$outer) {
        for ($middle = 0; $middle < 1; ++$middle) { // Depth 2.
            foreach ($values as $inner) { // Depth 3, reported once.
                if ($inner === $middle) {
                    continue;
                }
            }
        }
    }
}
