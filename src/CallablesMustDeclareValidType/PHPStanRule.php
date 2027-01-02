<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallablesMustDeclareValidType;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\CallablesMustDeclareValidType\Message;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use stdClass;

/**
 * @extends PHPStanRuleMust<FileNode>
 */
#[SubclassRationale('Extends the shared analyzer base that owns diagnostic emission.')]
final class PHPStanRule extends PHPStanRuleMust
{
    /** @return class-string<FileNode> */
    #[Query]
    protected static function nodeType(): string
    {
        return FileNode::class;
    }

    /**
     * @param FileNode $node
     * @return list<stdClass>
     */
    #[Query]
    protected static function detect(Node $node, Scope $scope): array
    {
        return [];
    }

    #[Query]
    protected static function main(stdClass $diagnostic): string
    {
        return Message::main($diagnostic);
    }

    #[Query]
    protected static function help(stdClass $diagnostic): string
    {
        return Message::help($diagnostic);
    }
}
