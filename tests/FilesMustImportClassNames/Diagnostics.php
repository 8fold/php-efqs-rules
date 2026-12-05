<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustImportClassNames;

use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates where the qualified name begins and quotes it.
     *
     * @return list<stdClass>
     */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(11, 17, '\Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule'),
            self::diagnostic(14, 19, '\Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule'),
            self::diagnostic(17, 32, '\Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule'),
            self::diagnostic(20, 36, '\Eightfold\EfqsRules\PHPStanRuleMust'),
            self::diagnostic(24, 13, '\Eightfold\EfqsRules\PHPStanRuleMust'),
            self::diagnostic(27, 16, '\DateTime'),
            self::diagnostic(30, 21, 'Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule'),
            self::diagnostic(33, 33, 'Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule'),
            self::diagnostic(39, 32, '\PHPStan\Analyser\Scope'),
            self::diagnostic(48, 42, 'Eightfold\EfqsRules\PHPStanRuleMust'),
            self::diagnostic(50, 25, 'Eightfold\EfqsRules\PHPStanRuleMust'),
        ];
    }

    private static function diagnostic(int $line, int $column, string $operand): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->operand = $operand;

        return $diagnostic;
    }
}
