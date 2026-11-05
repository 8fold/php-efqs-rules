<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CompositeOperandsMustBeInParentheses;

final class Message
{
    public static function operandMustBeInParentheses(string $operand, string $operator): string
    {
        return <<<MESSAGE
        Enclose the `{$operand}` expression used as an operand of `{$operator}` in parentheses.
        MESSAGE;
    }
}
