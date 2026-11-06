<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses;

use stdClass;

final class Message
{
    public static function main(stdClass $violation): string
    {
        if (
            property_exists($violation, 'operand') === false
            || is_string($violation->operand) === false
        ) {
            return '';
        }

        $operand = $violation->operand;

        return <<<MESSAGE
        Composite logical operands must be enclosed in parentheses: write `({$operand})`.
        MESSAGE;
    }

    public static function help(stdClass $violation): string
    {
        if (
            property_exists($violation, 'operator') === false
            || property_exists($violation, 'enclosing') === false
            || is_string($violation->operator) === false
            || is_string($violation->enclosing) === false
        ) {
            return '';
        }

        $operator = $violation->operator;
        $enclosing = $violation->enclosing;

        return <<<MESSAGE
        `{$operator}` binds more tightly than `{$enclosing}`; parentheses make the intended grouping explicit.
        MESSAGE;
    }

    /**
     * For analyzers that cannot report a tip separately.
     */
    public static function combined(stdClass $violation): string
    {
        return self::main($violation) . ' ' . self::help($violation);
    }
}
