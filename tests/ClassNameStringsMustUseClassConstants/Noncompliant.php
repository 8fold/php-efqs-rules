<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassNameStringsMustUseClassConstants;

use DateTime;
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule;
use Eightfold\EfqsRules\PHPStanRuleMust;

final class Noncompliant
{
    // A fully qualified class name string hides a dependency from refactors.
    private const string RULE = 'Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule';

    // A leading namespace separator does not make the string a class constant.
    private const string DATE = '\DateTime';

    // Class-name strings in executable expressions are covered too.
    public static function names(): array
    {
        return [
            'Eightfold\EfqsRules\PHPStanRuleMust',
            '\DateTime',
        ];
    }

    // Existing imported names still need a class constant when stringified.
    public static function importedNames(): array
    {
        return [
            PHPStanRule::class,
            DateTime::class,
        ];
    }
}
