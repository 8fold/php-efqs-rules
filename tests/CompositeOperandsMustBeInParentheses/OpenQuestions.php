<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CompositeOperandsMustBeInParentheses;

/** @return list<bool> */
function openQuestions(
    object $subject,
    bool $isReady,
    bool $hasAccess,
    bool $isAdmin,
): array {
    // The instanceof logical operand needs grouping.
    $typeOperand = $subject instanceof \stdClass && $hasAccess;

    // The grouped form is compliant; the ungrouped form above is not.
    $groupedTypeOperand = ($subject instanceof \stdClass) && $hasAccess;

    // The unparenthesized word-operator expression is noncompliant.
    if ($isReady and $hasAccess or $isAdmin) {
        $wordOperators = true;
    } else {
        $wordOperators = false;
    }

    return [$typeOperand, $groupedTypeOperand, $wordOperators];
}
