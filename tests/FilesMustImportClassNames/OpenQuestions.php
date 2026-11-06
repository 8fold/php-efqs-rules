<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustImportClassNames;

/**
 * Undecided cases, recorded for the open questions on the convention issue.
 * This file is removed before activation, once each case is decided.
 */
function openQuestions(object $subject): bool
{
    // UNDECIDED (open question): global-namespace classes. Is `instanceof
    // \stdClass` noncompliant, or are global classes exempt from importing?
    $isStandard = $subject instanceof \stdClass;

    // UNDECIDED (open question): fully qualified names in docblocks. Is the
    // @var below in scope for the convention, or code bodies only?
    /** @var \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule|null */
    $rule = null;

    return $isStandard;
}
