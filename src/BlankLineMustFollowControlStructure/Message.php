<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\BlankLineMustFollowControlStructure;

use stdClass;

final class Message
{
    public static function main(stdClass $diagnostic): string
    {
        if (property_exists($diagnostic, 'structure') && is_string($diagnostic->structure)) {
            return "The {$diagnostic->structure} control structure MUST be followed by a blank line.";
        }

        return 'Control structures MUST be followed by a blank line.';
    }

    public static function help(stdClass $diagnostic): string
    {
        return 'Separate a completed control structure from the following statement with one or more blank lines.';
    }

    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
