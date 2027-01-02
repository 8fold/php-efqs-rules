<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\TernaryConditionsMustBeInParentheses;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates the ternary's `?` token and names the operator form:
     * `?` for the full ternary, `?:` for the shorthand. Expectations carry no
     * offset.
     *
     * @return list<stdClass>
     */
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(17, 24, '?'),
            self::diagnostic(20, 30, '?'),
            self::diagnostic(23, 24, '?:'),
            self::diagnostic(26, 24, '?'),
            self::diagnostic(29, 30, '?'),
            self::diagnostic(32, 39, '?'),
            self::diagnostic(35, 44, '?'),
            self::diagnostic(38, 40, '?'),
            self::diagnostic(41, 51, '?'),
            self::diagnostic(44, 37, '?'),
            self::diagnostic(50, 9, '?'),
            self::diagnostic(54, 57, '?'),
        ];
    }

    #[Factory]
    private static function diagnostic(int $line, int $column, string $operator): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->operator = $operator;

        return $diagnostic;
    }
}
