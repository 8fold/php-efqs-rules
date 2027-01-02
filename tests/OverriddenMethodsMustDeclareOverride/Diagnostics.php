<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * The agreed diagnostics for the noncompliant fixture.
 */
final class Diagnostics
{
    /** @return list<stdClass> */
    #[Factory]
    public static function noncompliant(): array
    {
        return [
            self::diagnostic(12, 'save', 'Child'),
            self::diagnostic(20, 'save', 'AnonymousClass'),
            self::diagnostic(17, 'protectedSave', 'Child'),
        ];
    }

    #[Factory]
    private static function diagnostic(int $line, string $methodName, string $className): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->methodName = $methodName;
        $diagnostic->className = $className;

        return $diagnostic;
    }
}
