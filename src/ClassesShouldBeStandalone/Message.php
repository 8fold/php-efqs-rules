<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassesShouldBeStandalone;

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

        return "Declare the class as final or document its rationale: `{$diagnostic->className}`.";
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return 'Classes SHOULD be standalone; add a SubclassRationale attribute'
            . ' when the class extends another by design. This diagnostic can be suppressed when justified.';
    }

    #[Query]
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
