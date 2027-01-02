<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LoopsMustBeDeclaredOnOneLine;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by both analyzers.
 */
final class Diagnostics
{
    /**
     * Each entry locates a wrapped loop keyword. The multiline do-while tail
     * in Compliant.php is intentionally absent from this contract.
     *
     * @return list<stdClass>
     */
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(8, 5, 'foreach'),
            self::diagnostic(15, 5, 'for'),
            self::diagnostic(24, 5, 'while'),
            self::diagnostic(31, 5, 'foreach'),
            self::diagnostic(40, 5, 'foreach'),
        ];
    }

    #[Factory]
    private static function diagnostic(int $line, int $column, string $loop): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->loop = $loop;

        return $diagnostic;
    }
}
