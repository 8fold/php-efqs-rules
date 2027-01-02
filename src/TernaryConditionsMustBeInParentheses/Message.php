<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\TernaryConditionsMustBeInParentheses;

use Eightfold\EfqsContracts\Callables\Query;
use stdClass;

final class Message
{
    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'operator') === false
            || is_string($diagnostic->operator) === false
        ) {
            return '';
        }

        $operator = $diagnostic->operator;

        return <<<MESSAGE
        Ternary conditions must be enclosed in parentheses: write `(condition) {$operator} …`.
        MESSAGE;
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        return <<<MESSAGE
        Parentheses around the whole ternary do not group its condition; enclose the expression immediately before `?`.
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
