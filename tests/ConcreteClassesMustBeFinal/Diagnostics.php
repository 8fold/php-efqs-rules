<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ConcreteClassesMustBeFinal;

use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates the class declaration and names the class.
     *
     * @return list<stdClass>
     */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(8, 1, 'User'),
        ];
    }

    /** @return list<stdClass> */
    public static function readonlyNoncompliant(): array
    {
        return [
            self::diagnostic(8, 10, 'ValueObject'),
        ];
    }

    /** @return list<stdClass> */
    public static function extendingNoncompliant(): array
    {
        return [
            self::diagnostic(8, 1, 'Child'),
        ];
    }

    private static function diagnostic(int $line, int $column, string $className): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->className = $className;

        return $diagnostic;
    }
}
