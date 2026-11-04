<?php

declare(strict_types=1);

namespace Eightfold\Efqs\Rules\Tests\Fixtures\CompositeOperandsMustBeInParentheses;

/** @return list<bool> */
function noncompliantCases(
    bool $isReady,
    bool $hasAccess,
    bool $isAdmin,
    bool $isVerified,
    int $age,
): array {
    // The conjunction inside the disjunction is not explicitly grouped.
    $readyOrAdmin = $isReady && $hasAccess || $isAdmin;

    // Reversing the operands still leaves the nested conjunction ungrouped.
    $adminOrReady = $isAdmin || $isReady && $hasAccess;

    // Parenthesizing the whole expression does not group its nested conjunction.
    $wholeExpression = ($isReady && $hasAccess || $isAdmin);

    // Grouping one conjunction leaves the other nested conjunction ungrouped.
    $oneGroup = ($isReady && $hasAccess) || $isAdmin && $isVerified;

    // The comparison may remain ungrouped, but the mixed logical group may not.
    $adultOrAdmin = $age >= 18 && $hasAccess || $isAdmin;

    // The inner disjunction still contains an ungrouped conjunction.
    $innerMixed = $isReady && ($hasAccess || $isAdmin && $isVerified);

    // Line breaks do not make the nested conjunction explicit.
    $multiline = $isReady
        && $hasAccess
        || $isAdmin;

    // The conditional's required parentheses do not group the nested conjunction.
    if ($isReady && $hasAccess || $isAdmin) {
        $condition = true;
    } else {
        $condition = false;
    }

    return [
        $readyOrAdmin,
        $adminOrReady,
        $wholeExpression,
        $oneGroup,
        $adultOrAdmin,
        $innerMixed,
        $multiline,
        $condition,
    ];
}
