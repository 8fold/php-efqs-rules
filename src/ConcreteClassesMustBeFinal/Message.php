<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ConcreteClassesMustBeFinal;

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
        $help = 'Final classes prevent unintended inheritance; prefer composition over inheritance.';

        if (
            property_exists($diagnostic, 'shouldVariantActive')
            && $diagnostic->shouldVariantActive === true
        ) {
            $help .= ' Only one of ConcreteClassesMustBeFinal or ClassesShouldBeFinal should be enabled;'
                . ' the MUST convention is more restrictive.';
        }

        return $help;
    }

    /**
     * For analyzers that cannot report a tip separately.
     */
    #[Query]
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
