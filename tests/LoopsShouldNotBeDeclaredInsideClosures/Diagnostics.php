<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LoopsShouldNotBeDeclaredInsideClosures;

use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates a literal loop keyword inside a non-generator closure.
     *
     * @return list<stdClass>
     */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(11, 9, 'foreach'),
            self::diagnostic(16, 9, 'for'),
            self::diagnostic(21, 9, 'while'),
            self::diagnostic(26, 9, 'do'),
            self::diagnostic(32, 9, 'foreach'),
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
