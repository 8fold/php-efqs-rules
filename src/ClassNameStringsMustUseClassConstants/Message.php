<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassNameStringsMustUseClassConstants;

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

        return "Use `{$diagnostic->className}::class` instead of a class-name string.";
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return 'Class constants remain visible to refactors and are checked by static analysis.';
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
