<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses;

use Eightfold\EfqsContracts\Callables\Query;
use stdClass;

final class Message
{
    #[Query]
    public static function main(stdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'operand') === false
            || is_string($diagnostic->operand) === false
        ) {
            return '';
        }

        $operand = $diagnostic->operand;

        return <<<MESSAGE
        Composite logical operands must be enclosed in parentheses: write `({$operand})`.
        MESSAGE;
    }

    #[Query]
    public static function help(stdClass $diagnostic): string
    {
        if (
            property_exists($diagnostic, 'operator') === false
            || property_exists($diagnostic, 'enclosing') === false
            || is_string($diagnostic->operator) === false
            || is_string($diagnostic->enclosing) === false
        ) {
            return '';
        }

        $operator = $diagnostic->operator;
        $enclosing = $diagnostic->enclosing;

        return <<<MESSAGE
        `{$operator}` binds more tightly than `{$enclosing}`; parentheses make the intended grouping explicit.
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
