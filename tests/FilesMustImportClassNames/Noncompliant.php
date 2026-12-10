<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustImportClassNames;

/** @return list<object|string> */
function noncompliantReferences(): array
{
    // Instantiation with a fully qualified name hides the dependency in the body.
    $rule = new \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule();

    // A static call on a fully qualified name is the same hidden dependency.
    $identifier = \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule::identifier();

    // An instanceof check on a fully qualified name is the same hidden dependency.
    $isRule = $rule instanceof \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule;

    // An extends reference on a fully qualified name hides the heritage.
    $extension = new class extends \Eightfold\EfqsRules\PHPStanRuleMust {
    };

    // A class-name resolution on a fully qualified name is the same hidden dependency.
    $name = \Eightfold\EfqsRules\PHPStanRuleMust::class;

    // SPL classes are not exempt: a fully qualified DateTime hides the dependency.
    $now = new \DateTime();

    // A qualified name hides the dependency just like a fully qualified name.
    $qualified = new Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule();

    // Qualified static references also belong in the import list.
    $qualifiedIdentifier = Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule::identifier();

    // A name anchored to the current namespace by the operator is also an undeclared dependency.
    $contract = namespace\Diagnostics::noncompliant();

    return [$rule, $identifier, $isRule, $extension, $name, $now, $qualified, $qualifiedIdentifier, $contract];
}

// A fully qualified parameter type is a dependency the import list does not declare.
function noncompliantParameter(\PHPStan\Analyser\Scope $scope): bool
{
    return $scope->getFile() !== '';
}

// A qualified parameter type is also a dependency the import list does not declare.
function noncompliantQualifiedParameter(Eightfold\EfqsRules\PHPStanRuleMust $rule): bool
{
    return $rule instanceof Eightfold\EfqsRules\PHPStanRuleMust;
}
