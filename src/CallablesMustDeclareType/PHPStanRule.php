<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallablesMustDeclareType;

use Eightfold\EfqsRules\CallablesMustDeclareType\Message;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use Eightfold\EfqsContracts\SubclassRationale;
use stdClass;

/**
 * @extends PHPStanRuleMust<FileNode>
 */
#[SubclassRationale('Extends the shared analyzer base that owns diagnostic emission.')]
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
