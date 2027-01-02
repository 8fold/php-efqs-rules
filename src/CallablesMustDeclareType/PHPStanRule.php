<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallablesMustDeclareType;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\Callables\Method;
use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\CallablesMustDeclareType\Message;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Reflection\ReflectionProvider;
use stdClass;

/**
 * @extends PHPStanRuleMust<FileNode>
 */
#[SubclassRationale('Extends the shared analyzer base that owns diagnostic emission.')]
final class PHPStanRule extends PHPStanRuleMust
{
    private const string TAXONOMY_NAMESPACE = 'Eightfold\EfqsContracts\Callables\\';

    private static ?ReflectionProvider $reflectionProvider = null;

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
     * @param FileNode $node
     * @return list<stdClass>
     */
    #[Query]
    protected static function detect(Node $node, Scope $scope): array
    {
        if (self::isOutOfScope($scope->getFile())) {
            return [];
        }

        $diagnostics = array_merge(
            self::undeclaredFunctions($node, $scope),
            self::undeclaredMethods($node, $scope),
        );
        usort(
            $diagnostics,
            static fn (stdClass $left, stdClass $right): int => $left->offset <=> $right->offset,
        );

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

    #[Query]
    private static function isOutOfScope(string $file): bool
    {
        return str_contains($file, '/vendor/') || str_ends_with($file, 'Test.php');
    }

    /** @return list<stdClass> */
    #[Query]
    private static function undeclaredFunctions(FileNode $node, Scope $scope): array
    {
        $functions = (new NodeFinder())->findInstanceOf($node->getNodes(), Function_::class);
        $undeclared = array_filter(
            $functions,
            static fn (Function_ $function): bool => self::hasTaxonomy($function->attrGroups, $scope) === false,
        );

        return array_values(array_map(
            static fn (Function_ $function): stdClass => self::diagnostic(
                'function',
                '',
                $function->name->toString(),
                $function,
            ),
            $undeclared,
        ));
    }

    /** @return list<stdClass> */
    #[Query]
    private static function undeclaredMethods(FileNode $node, Scope $scope): array
    {
        $classLikes = (new NodeFinder())->findInstanceOf($node->getNodes(), ClassLike::class);

        return array_merge(...array_map(
            static fn (ClassLike $classLike): array => self::undeclaredClassMethods($classLike, $scope),
            $classLikes,
        ));
    }

    /** @return list<stdClass> */
    #[Query]
    private static function undeclaredClassMethods(ClassLike $classLike, Scope $scope): array
    {
        $className = $classLike->name?->toString() ?? 'class@anonymous';
        $undeclared = array_filter(
            $classLike->getMethods(),
            static fn (ClassMethod $method): bool => self::hasTaxonomy($method->attrGroups, $scope) === false,
        );

        return array_values(array_map(
            static fn (ClassMethod $method): stdClass => self::diagnostic(
                'method',
                $className,
                $method->name->toString(),
                $method,
            ),
            $undeclared,
        ));
    }

    #[Query]
    private static function diagnostic(string $kind, string $className, string $name, Node $callable): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $callable->getStartLine();
        $diagnostic->offset = $callable->getStartFilePos();
        $diagnostic->kind = $kind;
        $diagnostic->className = $className;
        $diagnostic->name = $name;

        return $diagnostic;
    }

    /** @param array<AttributeGroup> $groups */
    #[Query]
    private static function hasTaxonomy(array $groups, Scope $scope): bool
    {
        $attributes = array_merge(...array_map(
            static fn (AttributeGroup $group): array => $group->attrs,
            $groups,
        ));

        return array_any(
            $attributes,
            static fn (Attribute $attribute): bool => self::isTaxonomyAttribute($scope->resolveName($attribute->name)),
        );
    }

    #[Query]
    private static function isTaxonomyAttribute(string $name): bool
    {
        if (self::$reflectionProvider === null || self::$reflectionProvider->hasClass($name) === false) {
            return false;
        }

        return self::isTaxonomyMember($name)
            || self::$reflectionProvider->getClass($name)->isSubclassOf(Method::class);
    }

    #[Query]
    private static function isTaxonomyMember(string $name): bool
    {
        if (str_starts_with($name, self::TAXONOMY_NAMESPACE) === false) {
            return false;
        }

        return str_contains(substr($name, strlen(self::TAXONOMY_NAMESPACE)), '\\') === false;
    }
}
