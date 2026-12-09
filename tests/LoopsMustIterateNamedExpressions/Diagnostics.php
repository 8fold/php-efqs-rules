<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LoopsMustIterateNamedExpressions;

use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by both analyzers.
 */
final class Diagnostics
{
    /**
     * Each entry locates the loop keyword whose direct header expression is an
     * anonymous array literal. Nested literals and do-while body cases stay out
     * of the contract.
     *
     * @return list<stdClass>
     */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(9, 5, 'foreach'),
            self::diagnostic(13, 5, 'while'),
            self::diagnostic(17, 5, 'for'),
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
