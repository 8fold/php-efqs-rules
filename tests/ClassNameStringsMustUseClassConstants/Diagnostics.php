<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassNameStringsMustUseClassConstants;

use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates the string literal and names the resolved class.
     *
     * @return list<stdClass>
     */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(14, 42, 'Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule'),
            self::diagnostic(17, 42, '\DateTime'),
            self::diagnostic(25, 13, 'Eightfold\EfqsRules\PHPStanRuleMust'),
            self::diagnostic(26, 13, '\DateTime'),
        ];
    }

    private static function diagnostic(int $line, int $column, string $className): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->className = $className;

        return $diagnostic;
    }
}
