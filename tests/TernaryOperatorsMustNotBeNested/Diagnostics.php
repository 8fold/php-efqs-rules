<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\TernaryOperatorsMustNotBeNested;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates a participating ternary operator and names its form.
     *
     * @return list<stdClass>
     */
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(13, 31, '?'),
            self::diagnostic(14, 9, '?'),
            self::diagnostic(19, 9, '?'),
            self::diagnostic(19, 25, '?'),
            self::diagnostic(24, 9, '?'),
            self::diagnostic(25, 25, '?'),
            self::diagnostic(29, 9, '?'),
            self::diagnostic(29, 18, '?:'),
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
