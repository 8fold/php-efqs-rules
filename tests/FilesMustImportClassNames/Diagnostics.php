<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\FilesMustImportClassNames;

use DateTime;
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
            self::diagnostic(11, 17, '\\' . LogicalRule::class),
            self::diagnostic(14, 19, '\\' . LogicalRule::class),
            self::diagnostic(17, 32, '\\' . LogicalRule::class),
            self::diagnostic(20, 36, '\\' . PHPStanRuleMust::class),
            self::diagnostic(24, 13, '\\' . PHPStanRuleMust::class),
            self::diagnostic(27, 16, '\\' . DateTime::class),
            self::diagnostic(30, 22, LogicalRule::class),
            self::diagnostic(33, 28, LogicalRule::class),
            // The operand is the source form as written, not the resolved FQCN.
            self::diagnostic(36, 17, 'namespace\Diagnostics'),
            self::diagnostic(42, 32, '\\' . Scope::class),
            self::diagnostic(48, 41, PHPStanRuleMust::class),
            self::diagnostic(50, 29, PHPStanRuleMust::class),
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
