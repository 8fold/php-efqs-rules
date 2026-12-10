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
            self::diagnostic(13, 17, '\\' . LogicalRule::class),
            self::diagnostic(16, 19, '\\' . LogicalRule::class),
            self::diagnostic(19, 32, '\\' . LogicalRule::class),
            self::diagnostic(22, 36, '\\' . PHPStanRuleMust::class),
            self::diagnostic(26, 13, '\\' . PHPStanRuleMust::class),
            self::diagnostic(29, 16, '\\' . DateTime::class),
            self::diagnostic(32, 22, LogicalRule::class),
            self::diagnostic(35, 28, LogicalRule::class),
            self::diagnostic(41, 32, '\\' . Scope::class),
            self::diagnostic(47, 41, PHPStanRuleMust::class),
            self::diagnostic(49, 29, PHPStanRuleMust::class),
            self::diagnostic(53, 34, PHPStanRule::class),
            self::diagnostic(56, 20, PHPStanRule::class),
            self::diagnostic(59, 32, PHPStanRule::class),
            self::diagnostic(63, 34, PHPStanRule::class),
            self::diagnostic(68, 24, Message::class),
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
