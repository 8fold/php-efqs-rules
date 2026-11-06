<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassNamesMustBeStudlyCaps;

use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use StdClass;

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
     * @return list<StdClass>
     */
    protected static function detect(Node $node, Scope $scope): array
    {
        return [];
    }

    protected static function main(StdClass $diagnostic): string
    {
        return Message::main($diagnostic);
    }

    protected static function help(StdClass $diagnostic): string
    {
        return Message::help($diagnostic);
    }
}
