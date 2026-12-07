<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\FilesMustImportClassNames;

use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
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
    protected static function nodeType(): string
    {
        return FileNode::class;
    }

    /**
     * Docblocks are not nodes. Namespace and import names are plain Name
     * nodes but are structural declarations, so they are excluded; trait use
     * remains a code-body name and stays flagged.
     *
     * @param FileNode $node
     * @return list<stdClass>
     */
    protected static function detect(Node $node, Scope $scope): array
    {
        $source = file_get_contents($scope->getFile());
        if ($source === false) {
            throw new RuntimeException('Unable to read PHP source: ' . $scope->getFile());
        }

        $nodes = (new ParserFactory())->createForNewestSupportedVersion()->parse($source) ?? [];

        $diagnostics = [];
        $finder = new NodeFinder();
        $excluded = [];
        foreach ($finder->findInstanceOf($nodes, Namespace_::class) as $declaration) {
            if ($declaration->name instanceof Name) {
                $excluded[spl_object_id($declaration->name)] = true;
            }
        }
        $imports = array_merge(
            $finder->findInstanceOf($nodes, Use_::class),
            $finder->findInstanceOf($nodes, GroupUse::class),
        );
        foreach ($imports as $declaration) {
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: outer finds names, inner checks exclusions. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: outer finds names, inner checks exclusions.)
            foreach ($finder->findInstanceOf([$declaration], Name::class) as $name) {
                $excluded[spl_object_id($name)] = true;
            }
        }

        $names = [];
        foreach ($finder->findInstanceOf($nodes, Name::class) as $name) {
            if (
                str_contains($name->toCodeString(), '\\')
                && isset($excluded[spl_object_id($name)]) === false
            ) {
                $names[] = $name;
            }
        }

        foreach ($names as $name) {
            $diagnostic = new stdClass();
            $diagnostic->line = $name->getStartLine();
            $diagnostic->operand = $name->toCodeString();
            $diagnostics[] = $diagnostic;
        }

        return $diagnostics;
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
