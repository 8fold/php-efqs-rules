<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * The agreed diagnostics for the noncompliant fixtures. PHPStan reports the
 * callable's start line; an attributed method starts at its attribute.
 */
final class Diagnostics
{
    /** @return list<stdClass> */
    #[Factory]
    public static function all(): array
    {
        return [
            self::diagnostic(8, 'function', 'undeclaredStandalone'),
            self::diagnostic(8, 'function', 'undeclaredAnonymousHost'),
            self::diagnostic(10, 'method', 'label', 'UndeclaredContract'),
            self::diagnostic(10, 'method', 'render', 'UndeclaredBase'),
            self::diagnostic(10, 'method', 'isReady', 'UndeclaredOverride'),
            self::diagnostic(10, 'method', 'undeclaredInstance', 'UndeclaredMethods'),
            self::diagnostic(15, 'method', 'undeclaredStatic', 'UndeclaredMethods'),
            self::diagnostic(20, 'method', '__toString', 'UndeclaredMethods'),
            self::diagnostic(26, 'method', 'undeclaredNative', 'UndeclaredMethods'),
            self::diagnostic(11, 'method', 'undeclaredAnonymousMethod', 'class@anonymous'),
        ];
    }

    #[Factory]
    private static function diagnostic(int $line, string $kind, string $name, string $className = ''): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->kind = $kind;
        $diagnostic->name = $name;
        $diagnostic->className = $className;

        return $diagnostic;
    }
}
