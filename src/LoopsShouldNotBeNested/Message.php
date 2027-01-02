<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LoopsShouldNotBeNested;

use Eightfold\EfqsContracts\Callables\Query;
use stdClass;

final class Message
{
    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'depth') === false
            || is_int($diagnostic->depth) === false
        ) {
            return 'Loops SHOULD NOT be nested.';
        }

        return "Loops SHOULD NOT be nested; this loop is at nesting depth `{$diagnostic->depth}`.";
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return 'Extract the inner operation, flatten the data, or delegate with `yield from`;'
            . ' a small deliberate nest may be suppressed when it is clearer.';
    }

    #[Query]
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
