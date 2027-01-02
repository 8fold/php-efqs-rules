<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassNameStringsMustUseClassConstants;

use Eightfold\EfqsContracts\Callables\Factory;
use DateTime;
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule as LogicalRule;
use Eightfold\EfqsRules\PHPStanRuleMust;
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
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(14, 33, LogicalRule::class),
            self::diagnostic(17, 33, '\\' . DateTime::class),
            self::diagnostic(23, 13, PHPStanRuleMust::class),
            self::diagnostic(24, 13, '\\' . DateTime::class),
        ];
    }

    #[Factory]
    private static function diagnostic(int $line, int $column, string $className): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->className = $className;

        return $diagnostic;
    }
}
