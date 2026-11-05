<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\LogicalOperandsMustBeInParentheses;

/**
 * The agreed diagnostics for Noncompliant.php, shared by every analyzer's test
 * so the analyzers cannot drift apart.
 */
final class Diagnostics
{
    /**
     * Each entry locates where the ungrouped operand begins, quotes the operand
     * with whitespace collapsed, and names the operand's operator and the
     * operator it is an operand of.
     *
     * @return list<array{line: int, column: int, operand: string, operator: string, enclosing: string}>
     */
    public static function noncompliant(): array
    {
        return [
            [
                'line' => 17, 
                'column' => 21, 
                'operand' => '$isReady && $hasAccess', 
                'operator' => '&&', 
                'enclosing' => '||'
            ],
            [
                'line' => 20, 
                'column' => 33, 
                'operand' => '$isReady && $hasAccess', 
                'operator' => '&&', 
                'enclosing' => '||'
            ],
            [
                'line' => 23, 
                'column' => 25, 
                'operand' => '$isReady && $hasAccess', 
                'operator' => '&&', 
                'enclosing' => '||'
            ],
            [
                'line' => 26, 
                'column' => 45, 
                'operand' => '$isAdmin && $isVerified', 
                'operator' => '&&', 
                'enclosing' => '||'
            ],
            [
                'line' => 29, 
                'column' => 21, 
                'operand' => '$age >= 18 && $hasAccess', 
                'operator' => '&&', 
                'enclosing' => '||'
            ],
            [
                'line' => 32, 
                'column' => 22, 
                'operand' => '$subject instanceof \stdClass', 
                'operator' => 'instanceof', 
                'enclosing' => '&&'
            ],
            [
                'line' => 35, 
                'column' => 46, 
                'operand' => '$isAdmin && $isVerified', 
                'operator' => '&&', 
                'enclosing' => '||'
            ],
            [
                'line' => 38, 
                'column' => 18, 
                'operand' => '$isReady && $hasAccess', 
                'operator' => '&&', 
                'enclosing' => '||'
            ],
            [
                'line' => 43, 
                'column' => 9, 
                'operand' => '$isReady && $hasAccess', 
                'operator' => '&&', 
                'enclosing' => '||'
            ],
            [
                'line' => 50, 
                'column' => 9, 
                'operand' => '$isReady and $hasAccess', 
                'operator' => 'and', 
                'enclosing' => 'or'
            ],
        ];
    }
}
