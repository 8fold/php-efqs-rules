<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LoopsMustBeDeclaredOnOneLine;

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
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(9, 5, 'foreach'),
            self::diagnostic(17, 5, 'for'),
            self::diagnostic(26, 5, 'while'),
            self::diagnostic(34, 5, 'foreach'),
            self::diagnostic(43, 5, 'foreach'),
        ];
    }

    private static function diagnostic(int $line, int $column, string $loop): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->loop = $loop;

        return $diagnostic;
    }
}
