<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\TernaryOperatorsMustNotBeNested;

use Eightfold\EfqsContracts\Callables\Query;
use stdClass;

final class Message
{
    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        return <<<MESSAGE
        Ternary operators must not be nested; extract the inner result before branching again.
        MESSAGE;
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return <<<MESSAGE
        Assign the inner ternary to a named variable, or use match (true) for visible multi-way selection.
        MESSAGE;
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
