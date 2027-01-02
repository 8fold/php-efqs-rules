<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassesShouldBeFinal;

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

        return "Declare the class as final: `{$diagnostic->className}`.";
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return 'Classes SHOULD be final to prevent unintended inheritance;'
            . ' this diagnostic can be suppressed when justified.';
    }

    #[Query]
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
