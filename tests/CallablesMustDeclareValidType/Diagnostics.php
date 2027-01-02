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
            self::diagnostic(11, 'function', 'invalidStandalonePredicate', 'Predicate', 'ReturnBool'),
            self::diagnostic(20, 'method', 'label', 'Predicate', 'ReturnBool', 'Noncompliant'),
            self::diagnostic(27, 'method', 'store', 'Command', 'ReturnVoid', 'Noncompliant'),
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

        return $diagnostic;
    }
}
