<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustImportClassNames;

use Eightfold\EfqsContracts\Callables\Factory;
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
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(21, 37, 'LocalInterface'),
            self::diagnostic(34, 17, '\\' . LogicalRule::class),
            self::diagnostic(37, 19, '\\' . LogicalRule::class),
            self::diagnostic(40, 32, '\\' . LogicalRule::class),
            self::diagnostic(43, 36, '\\' . PHPStanRuleMust::class),
            self::diagnostic(47, 13, '\\' . PHPStanRuleMust::class),
            self::diagnostic(50, 16, '\\' . DateTime::class),
            self::diagnostic(53, 22, LogicalRule::class),
            self::diagnostic(56, 28, LogicalRule::class),
            self::diagnostic(59, 17, 'namespace\Diagnostics'),
            self::diagnostic(63, 17, 'PHPStanRule'),
            self::diagnostic(81, 32, '\\' . Scope::class),
            self::diagnostic(87, 41, PHPStanRuleMust::class),
            self::diagnostic(89, 29, PHPStanRuleMust::class),
            self::diagnostic(93, 34, 'Child'),
            self::diagnostic(96, 20, 'Child'),
            self::diagnostic(99, 32, 'ConcreteParent'),
            self::diagnostic(103, 34, 'Child'),
            self::diagnostic(108, 24, 'Contract'),
            self::diagnostic(108, 42, 'Child'),
            self::diagnostic(117, 30, 'Contract'),
            self::diagnostic(119, 44, 'Contract'),
            self::diagnostic(119, 54, 'ExtendedInterface'),
            self::diagnostic(120, 13, 'SuppliesMarkedSave'),
            self::diagnostic(126, 38, 'Contract'),
            self::diagnostic(131, 35, 'widget'),
            self::diagnostic(132, 35, 'WIDGET'),
            self::diagnostic(136, 14, 'Contract'),
        ];
    }

    #[Factory]
    private static function diagnostic(int $line, int $column, string $operand): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->operand = $operand;

        return $diagnostic;
    }
}
