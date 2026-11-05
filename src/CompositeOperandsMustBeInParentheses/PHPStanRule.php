<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CompositeOperandsMustBeInParentheses;

use PhpParser\Node;
use PhpParser\Node\Expr\BinaryOp;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;

/**
 * Placeholder until the diagnostic tests are approved; reports nothing.
 *
 * @implements Rule<BinaryOp>
 */
final class PHPStanRule implements Rule
{
    public function getNodeType(): string
    {
        return BinaryOp::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        return [];
    }
}
