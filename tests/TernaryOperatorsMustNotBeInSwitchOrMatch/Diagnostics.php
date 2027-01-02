<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\TernaryOperatorsMustNotBeInSwitchOrMatch;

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
            self::diagnostic(12, 21, '?'),
            self::diagnostic(21, 23, '?:'),
            self::diagnostic(30, 29, '?'),
            self::diagnostic(35, 36, '?:'),
            self::diagnostic(41, 30, '?'),
            self::diagnostic(41, 46, '?'),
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
