<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\TernaryConditionsMustBeInParentheses;

/** @return list<mixed> */
function noncompliantCases(
    object $subject,
    bool $isAdult,
    bool $isReady,
    bool $hasAccess,
    int $age,
    ?string $name,
): array {
    // A single-variable condition is not grouped.
    $single = $isAdult ? 'adult' : 'minor';

    // A comparison condition is not grouped.
    $comparison = $age >= 18 ? 'adult' : 'minor';

    // The shorthand ternary condition is not grouped.
    $shorthand = $name ?: 'anonymous';

    // Parenthesizing the whole ternary does not group its condition.
    $whole = ($isAdult ? 'adult' : 'minor');

    // A function call's parentheses are its argument list, not condition grouping.
    $call = is_string($name) ? 'string' : 'other';

    // A logical condition without enclosing parentheses is not grouped.
    $logical = $isReady && $hasAccess ? 'allowed' : 'denied';

    // An instanceof condition is not grouped.
    $typed = $subject instanceof \stdClass ? 'object' : 'other';

    // The outer condition is grouped, but the nested ternary condition is not.
    $nested = ($isReady) ? ($hasAccess ? 'full' : 'partial') : 'none';

    // The nested ternary in the else branch is not grouped.
    $chained = ($isReady) ? 'ready' : ($hasAccess ? 'access' : 'none');

    // A ternary embedded in an argument is not grouped.
    $argument = strtoupper($isAdult ? 'adult' : 'minor');

    // A multiline condition without enclosing parentheses is not grouped; the
    // diagnostic is reported at the `?`, not where the condition begins.
    $multiline = $isReady
        && $hasAccess
        ? 'allowed'
        : 'denied';

    // A return expression is checked like any other context.
    $returned = (static fn(bool $flag): string => $flag ? 'yes' : 'no')($isAdult);

    return [
        $single,
        $comparison,
        $shorthand,
        $whole,
        $call,
        $logical,
        $typed,
        $nested,
        $chained,
        $argument,
        $multiline,
        $returned,
    ];
}
