<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\NamespaceOperatorMustNotBeUsed;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\NamespaceOperatorMustNotBeUsed\Message;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Name\Relative;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use RuntimeException;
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
     * PHP-Parser models every namespace-relative name as Name\Relative, for
     * classes, functions, and constants alike.
     *
     * @param FileNode $node
     * @return list<stdClass>
     */
    #[Query]
    protected static function detect(Node $node, Scope $scope): array
    {
        $source = file_get_contents($scope->getFile());
        if ($source === false) {
            throw new RuntimeException('Unable to read PHP source: ' . $scope->getFile());
        }

        $nodes = (new ParserFactory())->createForNewestSupportedVersion()->parse($source) ?? [];

        $diagnostics = [];
        foreach ((new NodeFinder())->findInstanceOf($nodes, Relative::class) as $name) {
            $diagnostic = new stdClass();
            $diagnostic->line = $name->getStartLine();
            $diagnostic->operand = $name->toCodeString();
            $diagnostics[] = $diagnostic;
        }

        return $diagnostics;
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
