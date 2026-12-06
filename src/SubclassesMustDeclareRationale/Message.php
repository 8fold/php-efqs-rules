<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\SubclassesMustDeclareRationale;

use stdClass;

final class Message
{
    public static function main(stdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'className') === false
            || is_string($diagnostic->className) === false
        ) {
            return '';
        }

        return "Declare the rationale for the subclass: `{$diagnostic->className}`.";
    }

    public static function help(stdClass $diagnostic): string
    {
        return 'Classes that extend another class MUST declare an InheritanceRationale attribute'
            . ' explaining why inheritance is required instead of composition.';
    }

    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
