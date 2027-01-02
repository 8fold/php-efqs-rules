<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\BlankLineMustFollowControlStructure;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * Expected Follow diagnostics for Noncompliant.php, shared by both analyzers.
 */
final class Diagnostics
{
    /** @return list<stdClass> */
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(9, 5, 'if'),
            self::diagnostic(18, 5, 'foreach'),
            self::diagnostic(23, 5, 'for'),
            self::diagnostic(28, 5, 'while'),
            self::diagnostic(33, 5, 'do'),
            self::diagnostic(38, 5, 'switch'),
            self::diagnostic(46, 5, 'try'),
            self::diagnostic(55, 5, 'do'),
            self::diagnostic(59, 5, 'if'),
            self::diagnostic(62, 5, 'if'),
            self::diagnostic(68, 5, 'if'),
        ];
    }

    #[Factory]
    private static function diagnostic(int $line, int $column, string $structure): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->structure = $structure;

        return $diagnostic;
    }
}
