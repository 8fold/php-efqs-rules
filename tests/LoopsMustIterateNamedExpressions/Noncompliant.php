<?php

declare(strict_types=1);

/**
 * @return iterable<int>
 */
function noncompliantNamedLoopExpressions(): iterable
{
    foreach ([1, 2, 3] as $value) { // Direct array iterable: the collection is unnamed.
        yield $value;
    }

    while ([4, 5]) { // Direct array condition: the loop header builds its input.
        break;
    }

    for ([6, 7]; false; ++$index) { // Direct array initializer: the loop header builds its input.
        break;
    }

    foreach (([8, 9]) as $value) { // Parentheses around a direct array do not make it named.
        yield $value;
    }

    foreach ([10, 11] + $extra as $value) { // A binary expression is not a direct array iterable.
        yield $value;
    }

    // phpcs:ignore EfqsPHPCS.Operators.TernaryConditionsMustBeInParentheses.Diagnostic,EfqsPHPCS.Operators.TernaryOperatorsMustNotBeInConditionals.Diagnostic -- Probe a compound while condition for direct-expression matching.
    while ([12, 13] ?: [14, 15]) { // A ternary expression is not a direct array condition.
        break;
    }

    foreach ($named = [[8, 9]] as $value) { // Nested arrays inside a named assignment are out of scope.
        yield $value;
    }

    for ($index = 0; $index < count([[16, 17]]); ++$index) { // Nested literal is not direct.
        yield $index;
    }

    do {
        $value = 18;
    } while ([20, 21]); // The do-while tail has no iterated expression.
}
