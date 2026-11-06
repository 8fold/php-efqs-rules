<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses;

use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use stdClass;

/**
 * @extends PHPStanRuleMust<FileNode>
 */
final class PHPStanRule extends PHPStanRuleMust
{
    /** @return class-string<FileNode> */
    protected static function nodeType(): string
    {
        return FileNode::class;
    }

    /**
     * @param FileNode $node
     * @return list<stdClass>
     */
    protected static function detect(Node $node, Scope $scope): array
    {
        return Detector::detect(static::source($scope));
    }

    protected static function main(stdClass $diagnostic): string
    {
        return Message::main($diagnostic);
    }

    protected static function help(stdClass $diagnostic): string
    {
        return Message::help($diagnostic);
    }
}
