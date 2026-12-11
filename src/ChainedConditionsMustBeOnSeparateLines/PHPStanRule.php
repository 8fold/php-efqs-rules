<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ChainedConditionsMustBeOnSeparateLines;

use Eightfold\EfqsRules\ChainedConditionsMustBeOnSeparateLines\Message;
use Eightfold\EfqsRules\PHPStanRuleMust;
use Eightfold\EfqsContracts\SubclassRationale;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use stdClass;

/** @extends PHPStanRuleMust<FileNode> */
#[SubclassRationale('Extends the shared analyzer base that owns diagnostic emission.')]
final class PHPStanRule extends PHPStanRuleMust
{
    /** @return class-string<FileNode> */
    protected static function nodeType(): string
    {
        return FileNode::class;
    }

    /** @return list<stdClass> */
    protected static function detect(Node $node, Scope $scope): array
    {
        return [];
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
