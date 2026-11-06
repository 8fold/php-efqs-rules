<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustImportClassNames;

/** @return list<object> */
function noncompliantReferences(): array
{
    // Instantiation with a fully qualified name hides the dependency in the body.
    $rule = new \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule();

    // A static call on a fully qualified name is the same hidden dependency.
    $diagnostics = \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\Detector::detect('<?php echo 1;');

    // An instanceof check on a fully qualified name is the same hidden dependency.
    $isRule = $rule instanceof \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule;

    // An extends reference on a fully qualified name hides the heritage.
    $extension = new class extends \Eightfold\EfqsRules\PHPStanRuleMust {
    };

    // A class-name resolution on a fully qualified name is the same hidden dependency.
    $name = \Eightfold\EfqsRules\PHPStanRuleMust::class;

    // SPL classes are not exempt: a fully qualified DateTime hides the dependency.
    $now = new \DateTime();

    return [$rule, $diagnostics, $isRule, $extension, $name, $now];
}

// A fully qualified parameter type is a dependency the import list does not declare.
function noncompliantParameter(\PHPStan\Analyser\Scope $scope): bool
{
    return $scope->getFile() !== '';
}
