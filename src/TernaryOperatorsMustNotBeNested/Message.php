<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\TernaryOperatorsMustNotBeNested;

use stdClass;

final class Message
{
    public static function main(stdClass $diagnostic): string
    {
        return <<<MESSAGE
        Ternary operators must not be nested; extract the inner result before branching again.
        MESSAGE;
    }

    public static function help(stdClass $diagnostic): string
    {
        return <<<MESSAGE
        Assign the inner ternary to a named variable, or use match (true) for visible multi-way selection.
        MESSAGE;
    }

    /**
     * For analyzers that cannot report a tip separately.
     */
    public static function combined(stdClass $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
