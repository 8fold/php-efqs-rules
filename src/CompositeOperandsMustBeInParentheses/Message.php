<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CompositeOperandsMustBeInParentheses;

final class Message
{
    public static function violation(string $operand): string
    {
        return <<<MESSAGE
        Composite logical operands must be enclosed in parentheses: write `({$operand})`.
        MESSAGE;
    }

    public static function tip(string $operator, string $enclosing): string
    {
        return <<<MESSAGE
        `{$operator}` binds more tightly than `{$enclosing}`; parentheses make the intended grouping explicit.
        MESSAGE;
    }

    /**
     * For analyzers that cannot report a tip separately.
     */
    public static function full(string $operand, string $operator, string $enclosing): string
    {
        return self::violation($operand) . ' ' . self::tip($operator, $enclosing);
    }
}
