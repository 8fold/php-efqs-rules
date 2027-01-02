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
            self::diagnostic(14, 'function', 'invalidStandalonePredicate', 'Predicate', 'ReturnBool'),
            self::diagnostic(
                21,
                'function',
                'invalidMagicFunction',
                'MagicToString',
                'MagicMethodName',
                recommendation: 'Declare #[StandaloneFunction] instead; '
                    . 'a standalone function cannot be a magic method.',
            ),
            self::diagnostic(30, 'method', 'label', 'Predicate', 'ReturnBool', 'Noncompliant'),
            self::diagnostic(
                37,
                'method',
                'store',
                'Command',
                'ReturnVoid',
                'Noncompliant',
                'Declare #[CommandWithStatus] with native #[NoDiscard]; '
                    . 'the native `string` return provides a non-void status result.',
            ),
            self::diagnostic(
                44,
                'method',
                '__get',
                'MagicToString',
                'MagicMethodName',
                'Noncompliant',
                'Declare #[MagicGet] instead; the method name matches that taxonomy attribute.',
            ),
            self::diagnostic(
                51,
                'method',
                'collect',
                'Query',
                'ReturnVoid',
                'Noncompliant',
                'Declare #[Command] instead; the callable returns void rather than a query result.',
                'MUST NOT',
                'the native return type is `void`',
            ),
            self::diagnostic(
                57,
                'method',
                'assertReady',
                'Query',
                'ReturnVoid',
                'Noncompliant',
                'Declare #[Assertion] instead; the callable returns void and contains a throw expression.',
                'MUST NOT',
                'the native return type is `void`',
            ),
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
        ?string $recommendation = null,
        ?string $level = null,
        ?string $evidence = null,
    ): stdClass {
        $diagnostic = new stdClass();
        $diagnostic->line = $line;
        $diagnostic->kind = $kind;
        $diagnostic->className = $className;
        $diagnostic->name = $name;
        $diagnostic->attribute = $attribute;
        $diagnostic->constraint = $constraint;
        $diagnostic->level = $level ?? 'MUST';
        $diagnostic->evidence = $evidence ?? 'the native return type is `string`';
        if ($constraint === 'MagicMethodName') {
            $diagnostic->evidence = 'the declared callable is not method `__toString()`';
        }

        if ($recommendation !== null) {
            $diagnostic->recommendation = $recommendation;
        }

        return $diagnostic;
    }
}
