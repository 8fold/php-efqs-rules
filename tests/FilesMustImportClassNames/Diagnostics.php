<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustImportClassNames;

use StdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates where the fully qualified name begins and quotes it.
     *
     * @return list<StdClass>
     */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(11, 17, '\Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule'),
            self::diagnostic(14, 20, '\Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\Detector'),
            self::diagnostic(17, 32, '\Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule'),
            self::diagnostic(20, 36, '\Eightfold\EfqsRules\PHPStanRuleMust'),
            self::diagnostic(24, 13, '\Eightfold\EfqsRules\PHPStanRuleMust'),
            self::diagnostic(27, 16, '\DateTime'),
            self::diagnostic(33, 32, '\PHPStan\Analyser\Scope'),
        ];
    }

    private static function diagnostic(int $line, int $column, string $operand): StdClass
    {
        $diagnostic = new StdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->operand = $operand;

        return $diagnostic;
    }
}
