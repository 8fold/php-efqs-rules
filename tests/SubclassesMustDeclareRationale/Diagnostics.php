<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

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
            self::diagnostic(8, 1, 'AdminUser'),
        ];
    }

    /** @return list<stdClass> */
    public static function guestNoncompliant(): array
    {
        return [
            self::diagnostic(8, 1, 'GuestUser'),
        ];
    }

    /** @return list<stdClass> */
    public static function misuseNoncompliant(): array
    {
        return [
            self::diagnostic(10, 66, 'StandaloneUser', 'misuse'),
        ];
    }

    private static function diagnostic(
        int $line,
        int $column,
        string $className,
        string $kind = 'missing',
    ): stdClass {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->column = $column;
        $diagnostic->className = $className;
        $diagnostic->kind = $kind;

        return $diagnostic;
    }
}
