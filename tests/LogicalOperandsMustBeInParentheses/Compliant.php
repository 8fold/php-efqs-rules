<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LogicalOperandsMustBeInParentheses;

use Eightfold\EfqsContracts\Callables\StandaloneFunction;
use stdClass;

/** @return list<bool|string|list<bool>> */
#[StandaloneFunction]
function compliantCases(
    object $subject,
    bool $isReady,
    bool $hasAccess,
    bool $isAdmin,
    bool $isVerified,
    int $age,
): array {
    // The conjunction inside the disjunction is explicitly grouped.
    $readyOrAdmin = ($isReady && $hasAccess) || $isAdmin;

    // The alternative grouping is also explicit and can produce a different result.
    $readyAndAllowed = $isReady && ($hasAccess || $isAdmin);

    // Each nested conjunction is grouped independently.
    $twoConjunctions = ($isReady && $hasAccess) || ($isAdmin && $isVerified);

    // Each nested disjunction is grouped independently.
    $twoDisjunctions = ($isReady || $hasAccess) && ($isAdmin || $isVerified);

    // Same-operator chains do not need additional grouping.
    $allRequired = $isReady && $hasAccess && $isVerified;
    $anyAllowed = $isReady || $hasAccess || $isAdmin;

    // Additional grouping in a same-operator chain is still allowed.
    $groupedChain = ($isReady && $hasAccess) && $isVerified;

    // A comparison used as a logical operand does not need its own parentheses.
    $adultWithAccess = $age >= 18 && $hasAccess;

    // The comparison remains ungrouped inside an explicitly grouped conjunction.
    $adultOrAdmin = ($age >= 18 && $hasAccess) || $isAdmin;

    // An instanceof expression used as a logical operand is grouped independently.
    $typeAndAccess = ($subject instanceof stdClass) && $hasAccess;

    // Separate array elements are independent expressions, not one mixed chain.
    $independent = [$isReady && $hasAccess, $isAdmin || $isVerified];

    // Operator characters inside a string are not logical expressions.
    $operatorText = '&& ||';

    // Line breaks do not change the explicit grouping.
    $multiline = (
        $isReady && $hasAccess
    ) || $isAdmin;

    // The same grouping is explicit in a conditional.
    if (($isReady && $hasAccess) || $isAdmin) {
        $condition = true;
    } else {
        $condition = false;
    }

    return [
        $readyOrAdmin,
        $readyAndAllowed,
        $twoConjunctions,
        $twoDisjunctions,
        $allRequired,
        $anyAllowed,
        $groupedChain,
        $adultWithAccess,
        $adultOrAdmin,
        $typeAndAccess,
        $independent,
        $operatorText,
        $multiline,
        $condition,
    ];
}
