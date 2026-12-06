<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\AbstractClassesMustDeclareRationale;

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

        if (
            property_exists($diagnostic, 'kind')
            && $diagnostic->kind === 'misuse'
        ) {
            return "Remove AbstractRationale from the concrete class: `{$diagnostic->className}`,"
                . ' or declare the class abstract.';
        }

        return "Declare the rationale for the abstract class: `{$diagnostic->className}`.";
    }

    public static function help(stdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'kind')
            && $diagnostic->kind === 'misuse'
        ) {
            return 'AbstractRationale MUST only decorate abstract classes.';
        }

        return 'Abstract classes MUST declare an AbstractRationale attribute'
            . ' explaining why the class is an extension point.';
    }

    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
