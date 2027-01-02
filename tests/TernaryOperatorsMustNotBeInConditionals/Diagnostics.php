<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\TernaryOperatorsMustNotBeInConditionals;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates the ternary operator and names its form. Expectations
     * carry no offset because PHPStan reports lines while PHPCS reports columns.
     *
     * @return list<stdClass>
     */
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(12, 15, '?'),
            self::diagnostic(17, 17, '?:'),
            self::diagnostic(24, 26, '?'),
            self::diagnostic(29, 16, '?'),
            self::diagnostic(29, 30, '?'),
            self::diagnostic(34, 23, '?'),
            self::diagnostic(41, 22, '?:'),
            self::diagnostic(45, 38, '?'),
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
