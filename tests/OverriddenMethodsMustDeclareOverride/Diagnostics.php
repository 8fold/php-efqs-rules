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
            self::diagnostic(12, 'save', 'Child'),
            self::diagnostic(14, 'save', 'AnonymousClass'),
            self::diagnostic(17, 'protectedSave', 'Child'),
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
