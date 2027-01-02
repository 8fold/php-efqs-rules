<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallablesMustDeclareType;

use Eightfold\EfqsContracts\Callables\Query;
use stdClass;

final class Message
{
    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        if (self::kind($diagnostic) === 'method') {
            return 'Method `' . self::className($diagnostic) . '::' . self::name($diagnostic)
                . '()` MUST declare at least one EFQS callable taxonomy attribute directly.';
        }

        return 'Function `' . self::name($diagnostic)
            . '()` MUST declare at least one EFQS callable taxonomy attribute directly.';
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        if (self::kind($diagnostic) === 'method') {
            return 'Declare the method\'s role on the method itself, for example #[InstanceMethod], '
                . '#[StaticMethod], #[NamedConstructor], #[AbstractMethod], or #[MagicToString]. '
                . 'A parent class or parent method cannot supply it, and native attributes such as '
                . '#[\Override] do not satisfy it.';
        }

        return 'Declare the function\'s role on the function itself, for example #[Predicate], #[Command], '
            . 'or #[StandaloneFunction].';
    }

    #[Query]
    private static function kind(stdClass $diagnostic): string
    {
        return (property_exists($diagnostic, 'kind') && is_string($diagnostic->kind))
            ? $diagnostic->kind
            : 'function';
    }

    #[Query]
    private static function name(stdClass $diagnostic): string
    {
        return (property_exists($diagnostic, 'name') && is_string($diagnostic->name))
            ? $diagnostic->name
            : '__unknown';
    }

    #[Query]
    private static function className(stdClass $diagnostic): string
    {
        return (property_exists($diagnostic, 'className') && is_string($diagnostic->className))
            ? $diagnostic->className
            : '__unknown';
    }
}
