<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * The agreed diagnostic for the noncompliant fixture, shared by every
 * analyzer test so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /** @return list<stdClass> */
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(8, 1, 'User'),
            self::diagnostic(8, 1, 'AnotherUser'),
        ];
    }

    #[Factory]
    private static function diagnostic(int $line, int $column, string $className): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->className = $className;

        return $diagnostic;
    }
}
