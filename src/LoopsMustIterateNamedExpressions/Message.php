<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LoopsMustIterateNamedExpressions;

use Eightfold\EfqsContracts\Callables\Query;
use stdClass;

final class Message
{
    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'loop') === false
            || is_string($diagnostic->loop) === false
        ) {
            return 'Loops MUST iterate named expressions.';
        }

        return "The {$diagnostic->loop} loop MUST iterate a named expression.";
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return 'Assign the array literal to a named variable or class constant before the loop header.';
    }

    #[Query]
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
