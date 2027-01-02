<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LogicalOperandsMustBeInParentheses;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates where the ungrouped operand begins, quotes the operand
     * with whitespace collapsed, and names the operand's operator and the
     * operator it is an operand of. Expectations carry no offset.
     *
     * @return list<stdClass>
     */
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(17, 21, '$isReady && $hasAccess', '&&', '||'),
            self::diagnostic(20, 33, '$isReady && $hasAccess', '&&', '||'),
            self::diagnostic(23, 25, '$isReady && $hasAccess', '&&', '||'),
            self::diagnostic(26, 45, '$isAdmin && $isVerified', '&&', '||'),
            self::diagnostic(29, 21, '$age >= 18 && $hasAccess', '&&', '||'),
            self::diagnostic(32, 22, '$subject instanceof \stdClass', 'instanceof', '&&'),
            self::diagnostic(35, 46, '$isAdmin && $isVerified', '&&', '||'),
            self::diagnostic(38, 18, '$isReady && $hasAccess', '&&', '||'),
            self::diagnostic(43, 9, '$isReady && $hasAccess', '&&', '||'),
            self::diagnostic(50, 9, '$isReady and $hasAccess', 'and', 'or'),
        ];
    }

    #[Factory]
    private static function diagnostic(
        int $line,
        int $column,
        string $operand,
        string $operator,
        string $enclosing,
    ): stdClass {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->operand = $operand;
        $diagnostic->operator = $operator;
        $diagnostic->enclosing = $enclosing;

        return $diagnostic;
    }
}
