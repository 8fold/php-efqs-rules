<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\AbstractClassesMustDeclareRationale;

use Eightfold\EfqsContracts\AbstractRationale;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use RuntimeException;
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
     * NameResolver gives imported, aliased, and fully-qualified attributes the
     * same comparison target before the detector checks the class declarations.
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
        $traverser = new NodeTraverser();
        $traverser->addVisitor(new NameResolver());
        $resolvedNodes = $traverser->traverse($nodes);

        $diagnostics = [];
        foreach ((new NodeFinder())->findInstanceOf($resolvedNodes, Class_::class) as $class) {
            if (
                $class->isAbstract() === false
                || $class->name === null
                || self::hasRationale($class) === true
            ) {
                continue;
            }

            $diagnostic = new stdClass();
            $diagnostic->line = $class->getStartLine();
            $diagnostic->className = $class->name->toString();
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

    private static function hasRationale(Class_ $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $name = $attribute->name;
                if (ltrim($name->toString(), '\\') === AbstractRationale::class) {
                    return true;
                }
            }
        }

        return false;
    }
}
