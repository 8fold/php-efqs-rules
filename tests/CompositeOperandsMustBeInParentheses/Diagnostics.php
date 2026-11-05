<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CompositeOperandsMustBeInParentheses;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * @return list<array{int, string, string}> Line where the operand begins,
     *                                          the operand's operator, and the
     *                                          enclosing operator.
     */
    public static function noncompliant(): array
    {
        return [
            [17, '&&', '||'],
            [20, '&&', '||'],
            [23, '&&', '||'],
            [26, '&&', '||'],
            [29, '&&', '||'],
            [32, 'instanceof', '&&'],
            [35, '&&', '||'],
            [38, '&&', '||'],
            [43, '&&', '||'],
            [50, 'and', 'or'],
        ];
    }
}
