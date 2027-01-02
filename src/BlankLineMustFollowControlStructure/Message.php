<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\BlankLineMustFollowControlStructure;

use Eightfold\EfqsContracts\Callables\Query;
use stdClass;

final class Message
{
    private const string FALLBACK = 'Control structures MUST be followed by a blank line.';

    #[Query]
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return 'Separate a completed control structure from the following statement with one or more blank lines.';
    }

    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        $structure = $diagnostic->structure ?? null;
        if (is_string($structure) === false) {
            return self::FALLBACK;
        }

        return 'The ' . $structure . ' control structure MUST be followed by a blank line.';
    }
}
