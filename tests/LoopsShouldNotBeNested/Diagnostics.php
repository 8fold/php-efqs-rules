<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LoopsShouldNotBeNested;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates the inner loop keyword and records its nesting depth.
     *
     * @return list<stdClass>
     */
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(11, 9, 2, 'foreach'),
            self::diagnostic(19, 9, 2, 'while'),
            self::diagnostic(25, 9, 2, 'for'),
            self::diagnostic(31, 5, 2, 'foreach'),
            self::diagnostic(38, 9, 2, 'for'),
            self::diagnostic(39, 13, 3, 'foreach'),
        ];
    }
    #[Factory]
    private static function diagnostic(int $line, int $column, int $depth, string $loop): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->depth = $depth;
        $diagnostic->loop = $loop;

        return $diagnostic;
    }
}
