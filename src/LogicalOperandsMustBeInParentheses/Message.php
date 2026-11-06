<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses;

final class Message
{
    public static function main(Diagnostic $diagnostic): string
    {
        return <<<MESSAGE
        Composite logical operands must be enclosed in parentheses: write `({$diagnostic->operand})`.
        MESSAGE;
    }

    public static function help(Diagnostic $diagnostic): string
    {
        $operator = $diagnostic->operator;
        $enclosing = $diagnostic->enclosing;

        return <<<MESSAGE
        `{$operator}` binds more tightly than `{$enclosing}`; parentheses make the intended grouping explicit.
        MESSAGE;
    }

    /**
     * For analyzers that cannot report a tip separately.
     */
    public static function combined(Diagnostic $diagnostic): string
    {
        return self::main($diagnostic) . ' ' . self::help($diagnostic);
    }
}
