<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use stdClass;

/**
 * The agreed diagnostics for the noncompliant fixture.
 */
final class Diagnostics
{
    /** @return list<stdClass> */
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(37, 'save', 'Child'),
            self::diagnostic(42, 'protectedSave', 'Child'),
            self::diagnostic(60, 'save', 'AnonymousClass'),
        ];
    }

    private static function diagnostic(int $line, string $methodName, string $className): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->methodName = $methodName;
        $diagnostic->className = $className;

        return $diagnostic;
    }
}
