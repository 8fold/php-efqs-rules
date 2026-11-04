<?php

declare(strict_types=1);

namespace Eightfold\Efqs\Rules\Tests\Fixtures\CompositeOperandsMustBeInParentheses;

/** @return list<bool> */
function openQuestions(
    object $subject,
    bool $isReady,
    bool $hasAccess,
    bool $isAdmin,
): array {
    // Open: whether an instanceof logical operand requires its own grouping.
    $typeOperand = $subject instanceof \stdClass && $hasAccess;

    // The grouped form provides a comparison for the same type check.
    $groupedTypeOperand = ($subject instanceof \stdClass) && $hasAccess;

    // Open: whether the word operators and/or belong to this convention.
    if ($isReady and $hasAccess or $isAdmin) {
        $wordOperators = true;
    } else {
        $wordOperators = false;
    }

    return [$typeOperand, $groupedTypeOperand, $wordOperators];
}
