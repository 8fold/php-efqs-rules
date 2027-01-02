<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\FilesMustImportClassNames;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsRules\FilesMustImportClassNames\Message;

use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\Node\Stmt\TraitUse;
use PHPStan\Reflection\ReflectionProvider;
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
    private const array CLASS_LIKE_NODE_TYPES = [
        Class_::class,
        Enum_::class,
        Interface_::class,
        Trait_::class,
    ];

    private static ?ReflectionProvider $reflectionProvider = null;

    private const array REFERENCE_FIELDS = ['class', 'extends', 'implements', 'traits', 'name', 'types'];

    private const array TYPE_FIELDS = ['type', 'returnType'];

    #[MagicConstruct]
    public function __construct(ReflectionProvider $reflectionProvider)
    {
        self::$reflectionProvider = $reflectionProvider;
    }

    /** @return class-string<FileNode> */
    #[Query]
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
    #[Query]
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

        $namespace = '';
        foreach ($finder->findInstanceOf($nodes, Namespace_::class) as $declaration) {
            if ($declaration->name instanceof Name) {
                $namespace = $declaration->name->toCodeString();
            }

            break;
        }

        $importedNames = [];
        foreach ($imports as $declaration) {
            $defaultType = $declaration->type;
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: outer iterates import declarations, inner records their class aliases. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: outer iterates import declarations, inner records their class aliases.)
            foreach ($declaration->uses as $use) {
                $type = ($use->type === Use_::TYPE_UNKNOWN) ? $defaultType : $use->type;
                if ($type === Use_::TYPE_NORMAL) {
                    $importedNames[$use->alias?->toString() ?? $use->name->getLast()] = true;
                }
            }
        }

        $declaredNameIds = [];
        foreach (self::CLASS_LIKE_NODE_TYPES as $classLike) {
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: outer iterates class-like node types, inner records declarations. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: outer iterates class-like node types, inner records declarations.)
            foreach ($finder->findInstanceOf($nodes, $classLike) as $declaration) {
                if ($declaration->name !== null) {
                    $declaredNameIds[spl_object_id($declaration->name)] = true;
                }
            }
        }

        $names = [];
        $classReferences = self::classReferenceNames($nodes, $finder);
        foreach ($finder->findInstanceOf($nodes, Name::class) as $name) {
            if (isset($excluded[spl_object_id($name)])) {
                continue;
            }

            if (str_contains($name->toCodeString(), '\\')) {
                $names[] = $name;
                continue;
            }

            if (
                isset($classReferences[spl_object_id($name)])
                && isset($importedNames[$name->toString()]) === false
                && isset($declaredNameIds[spl_object_id($name)]) === false
                && self::resolvesToSameNamespaceClass($name, $namespace)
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

    #[Query]
    private static function resolvesToSameNamespaceClass(Name $name, string $namespace): bool
    {
        if ($namespace === '' || self::$reflectionProvider === null) {
            return false;
        }

        return self::$reflectionProvider->hasClass($namespace . '\\' . $name->toString());
    }

    /**
     * @param array<Node> $nodes
     * @return array<int, true>
     */
    #[Query]
    private static function classReferenceNames(array $nodes, NodeFinder $finder): array
    {
        $referenceParents = array_merge(
            $finder->findInstanceOf($nodes, New_::class),
            $finder->findInstanceOf($nodes, Instanceof_::class),
            $finder->findInstanceOf($nodes, StaticCall::class),
            $finder->findInstanceOf($nodes, ClassConstFetch::class),
            $finder->findInstanceOf($nodes, Attribute::class),
            $finder->findInstanceOf($nodes, Class_::class),
            $finder->findInstanceOf($nodes, Enum_::class),
            $finder->findInstanceOf($nodes, Interface_::class),
            $finder->findInstanceOf($nodes, TraitUse::class),
            $finder->findInstanceOf($nodes, Catch_::class),
        );
        $typeParents = array_merge(
            $finder->findInstanceOf($nodes, Param::class),
            $finder->findInstanceOf($nodes, Property::class),
            $finder->findInstanceOf($nodes, ClassMethod::class),
            $finder->findInstanceOf($nodes, Function_::class),
            $finder->findInstanceOf($nodes, Closure::class),
            $finder->findInstanceOf($nodes, ArrowFunction::class),
        );
        $references = [];
        foreach ($referenceParents as $parent) {
            $fields = self::REFERENCE_FIELDS;
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: outer iterates reference parents, inner checks the finite class-reference fields. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: outer iterates reference parents, inner checks the finite class-reference fields.)
            foreach ($fields as $field) {
                self::collectReferenceField($references, $parent, $field);
            }
        }

        foreach ($typeParents as $parent) {
            $fields = self::TYPE_FIELDS;
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: outer iterates type parents, inner checks the finite type fields. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: outer iterates type parents, inner checks the finite type fields.)
            foreach ($fields as $field) {
                if (
                    property_exists($parent, $field)
                    && ($parent->{$field} instanceof Node)
                ) {
                    // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: iterate type roots and collect nested Name nodes. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: iterate type roots and collect nested Name nodes.)
                    foreach ($finder->findInstanceOf([$parent->{$field}], Name::class) as $name) {
                        $references[spl_object_id($name)] = true;
                    }
                }
            }
        }

        return $references;
    }

    /**
     * @param array<int, true> $references
     */
    #[Command]
    private static function collectReferenceField(array &$references, Node $parent, string $field): void
    {
        if (property_exists($parent, $field) === false) {
            return;
        }

        $value = $parent->{$field};
        if ($value instanceof Name) {
            $references[spl_object_id($value)] = true;
            return;
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                if ($item instanceof Name) {
                    $references[spl_object_id($item)] = true;
                }
            }
        }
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
