<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LoopsMustBeDeclaredOnOneLine;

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
            return 'Loop headers MUST be declared on one line.';
        }

        return "The {$diagnostic->loop} loop MUST be declared on one line.";
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return 'Keep the loop header on one line by naming or shortening its expressions before the loop.';
    }

    #[Query]
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
