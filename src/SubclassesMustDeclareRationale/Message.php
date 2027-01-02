<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\SubclassesMustDeclareRationale;

use Eightfold\EfqsContracts\Callables\Query;
use stdClass;

final class Message
{
    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'className') === false
            || is_string($diagnostic->className) === false
        ) {
            return '';
        }

        if (
            property_exists($diagnostic, 'kind')
            && $diagnostic->kind === 'misuse'
        ) {
            return "Remove SubclassRationale from the non-subclass: `{$diagnostic->className}`,"
                . ' or add an extends clause.';
        }

        return "Declare the rationale for the subclass: `{$diagnostic->className}`.";
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'kind')
            && $diagnostic->kind === 'misuse'
        ) {
            return 'SubclassRationale MUST only decorate classes that extend another class.';
        }

        return 'Concrete classes that extend another class MUST declare a SubclassRationale attribute'
            . ' explaining why inheritance is required instead of composition.';
    }

    #[Query]
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
