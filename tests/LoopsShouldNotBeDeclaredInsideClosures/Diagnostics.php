<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LoopsShouldNotBeDeclaredInsideClosures;

use Eightfold\EfqsContracts\Callables\Factory;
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
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(11, 9, 'foreach'),
            self::diagnostic(15, 9, 'for'),
            self::diagnostic(19, 9, 'while'),
            self::diagnostic(23, 9, 'do'),
            self::diagnostic(29, 9, 'foreach'),
            self::diagnostic(36, 13, 'foreach'),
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
