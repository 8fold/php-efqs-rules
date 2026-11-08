<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\AbstractClassesMustDeclareRationale;

use stdClass;

/**
 * The agreed diagnostics for the noncompliant fixtures, shared by every
 * analyzer test so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /** @return list<stdClass> */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(8, 1, 'User'),
        ];
    }

    public static function service(): stdClass
    {
        return self::diagnostic(8, 1, 'Service');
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
