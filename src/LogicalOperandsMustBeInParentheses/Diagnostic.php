<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses;

final readonly class Diagnostic
{
    public function __construct(
        public int $offset,
        public int $line,
        public int $column,
        public string $operand,
        public string $operator,
        public string $enclosing,
    ) {
    }
}
