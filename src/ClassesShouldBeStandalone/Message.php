<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassesShouldBeStandalone;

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

        return "Declare the class as final or document its rationale: `{$diagnostic->className}`.";
    }

    public static function help(stdClass $diagnostic): string
    {
        return 'Classes SHOULD be standalone; add an AbstractRationale or SubclassRationale attribute'
            . ' when the non-final declaration is intentional. This diagnostic can be suppressed when justified.';
    }

    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
