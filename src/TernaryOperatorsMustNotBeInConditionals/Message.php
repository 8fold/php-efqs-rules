<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\TernaryOperatorsMustNotBeInConditionals;

use stdClass;

final class Message
{
    public static function main(stdClass $diagnostic): string
    {
        return <<<MESSAGE
        Ternary operators must not appear in conditional expressions; assign the result before testing it.
        MESSAGE;
    }

    public static function help(stdClass $diagnostic): string
    {
        return <<<MESSAGE
        Extract the ternary into a named variable so the conditional does not combine two branching decisions.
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
