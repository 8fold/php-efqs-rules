<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\BlankLineMustPrecedeControlStructure;

use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by both analyzers.
 */
final class Diagnostics
{
    /** @return list<stdClass> */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(9, 5, 'if'),
            self::diagnostic(12, 5, 'foreach'),
            self::diagnostic(15, 5, 'for'),
            self::diagnostic(18, 5, 'while'),
            self::diagnostic(25, 5, 'switch'),
            self::diagnostic(31, 5, 'try'),
        ];
    }

    private static function diagnostic(int $line, int $column, string $structure): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->structure = $structure;

        return $diagnostic;
    }
}
