<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\FilesMustNotGroupImportedClassNames;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\FilesMustNotGroupImportedClassNames\Message;

use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use RuntimeException;
use stdClass;
use Eightfold\EfqsContracts\SubclassRationale;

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
     * The operand quotes the declaration as written, from after `use`
     * through the closing brace, so spacing survives verbatim.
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
        foreach ((new NodeFinder())->findInstanceOf($nodes, GroupUse::class) as $groupUse) {
            $start = $groupUse->getStartFilePos();
            $end = $groupUse->getEndFilePos();

            $diagnostic = new stdClass();
            $diagnostic->line = $groupUse->getStartLine();
            $diagnostic->operand = substr($source, $start + 4, $end - $start - 4);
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
