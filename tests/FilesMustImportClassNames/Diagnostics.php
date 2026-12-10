<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustImportClassNames;

use DateTime;
use Eightfold\EfqsRules\FilesMustImportClassNames\Message;
use Eightfold\EfqsRules\FilesMustImportClassNames\PHPStanRule;
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule as LogicalRule;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PHPStan\Analyser\Scope;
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
            self::diagnostic(18, 17, '\\' . LogicalRule::class),
            self::diagnostic(21, 19, '\\' . LogicalRule::class),
            self::diagnostic(24, 32, '\\' . LogicalRule::class),
            self::diagnostic(27, 36, '\\' . PHPStanRuleMust::class),
            self::diagnostic(31, 13, '\\' . PHPStanRuleMust::class),
            self::diagnostic(34, 16, '\\' . DateTime::class),
            self::diagnostic(37, 22, LogicalRule::class),
            self::diagnostic(40, 28, LogicalRule::class),
            self::diagnostic(46, 32, '\\' . Scope::class),
            self::diagnostic(52, 41, PHPStanRuleMust::class),
            self::diagnostic(54, 29, PHPStanRuleMust::class),
            self::diagnostic(58, 34, 'Child'),
            self::diagnostic(61, 20, 'Child'),
            self::diagnostic(64, 32, 'ConcreteParent'),
            self::diagnostic(68, 34, 'Child'),
            self::diagnostic(73, 24, 'Contract'),
            self::diagnostic(73, 42, 'Child'),
            self::diagnostic(82, 30, 'Contract'),
            self::diagnostic(84, 44, 'Contract'),
            self::diagnostic(85, 13, 'SuppliesMarkedSave'),
            self::diagnostic(91, 38, 'Contract'),
            self::diagnostic(99, 14, 'Contract'),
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
