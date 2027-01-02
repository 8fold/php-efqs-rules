<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\TernaryConditionsMustBeInParentheses;

use Eightfold\EfqsContracts\Callables\StandaloneFunction;
use DateTimeImmutable;
use stdClass;

/** @return list<mixed> */
#[StandaloneFunction]
function compliantCases(
    object $subject,
    ?DateTimeImmutable $when,
    bool $isAdult,
    bool $isReady,
    bool $hasAccess,
    bool $isAdmin,
    int $age,
    ?string $name,
): array {
    // A single-variable condition is explicitly grouped.
    $single = ($isAdult) ? 'adult' : 'minor';

    // A comparison condition is explicitly grouped.
    $comparison = ($age >= 18) ? 'adult' : 'minor';

    // The shorthand ternary groups its condition too.
    $shorthand = ($name) ?: 'anonymous';

    // Grouping applies outside assignments, such as in a return value.
    $returned = (static fn(bool $flag): string => ($flag) ? 'yes' : 'no')($isAdult);

    // Logical grouping inside the condition is governed by its own convention.
    $logical = (($isReady && $hasAccess) || $isAdmin) ? 'allowed' : 'denied';

    // The condition may span lines; the parentheses still enclose all of it.
    $multiline = (
        $isReady
        && $hasAccess
    ) ? 'allowed' : 'denied';

    // The condition is grouped on its own line, with the branches below it.
    $multilineBranches = ($isReady && $hasAccess)
        ? 'allowed'
        : 'denied';

    // Multiline condition and multiline branches; the inner operand parentheses
    // belong to the logical-grouping convention, not this one.
    $multilineBoth = (
        ($isReady && $hasAccess)
        || ($isAdmin && $isAdult)
    )
        ? 'allowed'
        : 'denied';

    // A function call's own parentheses are the argument list, so the call is
    // wrapped in condition parentheses of its own.
    $call = (strlen((string) $name) > 0) ? 'set' : 'empty';
    $wrappedCall = (is_string($name)) ? 'string' : 'other';

    // An instanceof condition is grouped.
    $typed = ($subject instanceof stdClass) ? 'object' : 'other';

    // Extract the inner decision before the outer ternary; both conditions
    // remain explicitly grouped without nesting ternary operators.
    $access = ($hasAccess) ? 'full' : 'partial';
    $nested = ($isReady) ? $access : 'none';

    // Extraction also keeps an else-branch decision flat.
    $fallback = ($hasAccess) ? 'access' : 'none';
    $chained = ($isReady) ? 'ready' : $fallback;

    // A ternary embedded in an argument groups its condition.
    $argument = strtoupper(($isAdult) ? 'adult' : 'minor');

    // Parentheses around the whole ternary are allowed when the condition is also grouped.
    $wholeAndCondition = (($isAdult) ? 'adult' : 'minor');

    // Null coalescing is not a ternary.
    $coalesced = $name ?? 'anonymous';

    // Question marks in nullable types are not ternary operators.
    $nullable = static fn(?string $value): ?string => $value;

    // Question marks and colons inside strings are not ternary operators.
    $text = 'is it? yes: no';

    // The nullsafe operator is not a ternary.
    $nullsafe = $when?->format('c');

    return [
        $single,
        $comparison,
        $shorthand,
        $returned,
        $logical,
        $multiline,
        $multilineBranches,
        $multilineBoth,
        $call,
        $wrappedCall,
        $typed,
        $nested,
        $chained,
        $argument,
        $wholeAndCondition,
        $coalesced,
        $nullable,
        $text,
        $nullsafe,
    ];
}
