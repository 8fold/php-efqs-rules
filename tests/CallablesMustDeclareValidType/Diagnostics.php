<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareValidType;

use Eightfold\EfqsContracts\Callables\Factory;
use stdClass;

/**
 * The agreed validity diagnostics. PHPStan reports the callable's start line,
 * including its attribute group.
 */
final class Diagnostics
{
    /** @return list<stdClass> */
    #[Factory]
    public static function all(): array
    {
        return [
            self::diagnostic(12, 'function', 'invalidStandalonePredicate', 'Predicate', 'ReturnBool'),
            self::diagnostic(19, 'function', 'invalidMagicFunction', 'MagicToString', 'MagicMethodName'),
            self::diagnostic(28, 'method', 'label', 'Predicate', 'ReturnBool', 'Noncompliant'),
            self::diagnostic(35, 'method', 'store', 'Command', 'ReturnVoid', 'Noncompliant'),
            self::diagnostic(42, 'method', '__get', 'MagicToString', 'MagicMethodName', 'Noncompliant'),
        ];
    }

    #[Factory]
    private static function diagnostic(
        int $line,
        string $kind,
        string $name,
        string $attribute,
        string $constraint,
        string $className = '',
    ): stdClass {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->kind = $kind;
        $diagnostic->className = $className;
        $diagnostic->name = $name;
        $diagnostic->attribute = $attribute;
        $diagnostic->constraint = $constraint;
        $diagnostic->level = 'MUST';
        $diagnostic->evidence = 'the native return type is `string`';
        if ($constraint === 'MagicMethodName') {
            $diagnostic->evidence = 'the declared callable is not method `__toString()`';
        }

        return $diagnostic;
    }
}
