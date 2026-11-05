<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses;

final class Message
{
    public static function main(string $operand): string
    {
        return <<<MESSAGE
        Composite logical operands must be enclosed in parentheses: write `({$operand})`.
        MESSAGE;
    }

    public static function help(string $operator, string $enclosing): string
    {
        return <<<MESSAGE
        `{$operator}` binds more tightly than `{$enclosing}`; parentheses make the intended grouping explicit.
        MESSAGE;
    }

    /**
     * For analyzers that cannot report a tip separately.
     */
    public static function combined(string $operand, string $operator, string $enclosing): string
    {
        return self::main($operand) . ' ' . self::help($operator, $enclosing);
    }
}
