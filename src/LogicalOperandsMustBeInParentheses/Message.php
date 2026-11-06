<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses;

final class Message
{
    public static function main(Violation $violation): string
    {
        return <<<MESSAGE
        Composite logical operands must be enclosed in parentheses: write `({$violation->operand})`.
        MESSAGE;
    }

    public static function help(Violation $violation): string
    {
        $operator = $violation->operator;
        $enclosing = $violation->enclosing;

        return <<<MESSAGE
        `{$operator}` binds more tightly than `{$enclosing}`; parentheses make the intended grouping explicit.
        MESSAGE;
    }

    /**
     * For analyzers that cannot report a tip separately.
     */
    public static function combined(Violation $violation): string
    {
        return self::main($violation) . ' ' . self::help($violation);
    }
}
