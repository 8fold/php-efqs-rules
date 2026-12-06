<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesMustBeStandalone;

use stdClass;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /** @return list<stdClass> */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(8, 1, 'User', 'final'),
            self::diagnostic(13, 1, 'Admin', 'extends'),
            self::diagnostic(18, 1, 'Guest', 'final'),
            self::diagnostic(18, 1, 'Guest', 'extends'),
        ];
    }

    private static function diagnostic(int $line, int $column, string $className, string $violation): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->className = $className;
        $diagnostic->violation = $violation;

        return $diagnostic;
    }
}
