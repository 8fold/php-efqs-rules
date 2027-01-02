<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\CallablesMustDeclareValidType;

use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\Callables\Method;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\CallablesMustDeclareValidType\Message;
use Eightfold\EfqsRules\CallableTaxonomy\ReflectedConstraint;
use Eightfold\EfqsRules\CallableTaxonomy\TaxonomyConstraints;
use Eightfold\EfqsRules\CallableTaxonomy\VoterRegistry;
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

        $constraints = new TaxonomyConstraints();
        $voters = new VoterRegistry();
        $diagnostics = array_merge(
            self::functionDiagnostics($node, $scope, $constraints, $voters),
            self::methodDiagnostics($node, $scope, $constraints, $voters),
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
    private static function functionDiagnostics(
        FileNode $node,
        Scope $scope,
        TaxonomyConstraints $constraints,
        VoterRegistry $voters,
    ): array {
        $functions = (new NodeFinder())->findInstanceOf($node->getNodes(), Function_::class);

        return array_merge(...array_map(
            static fn (Function_ $function): array => self::callableDiagnostics(
                $function,
                $scope,
                $constraints,
                $voters,
                'function',
                '',
                $function->name->toString(),
            ),
            $functions,
        ));
    }

    /** @return list<stdClass> */
    #[Query]
    private static function methodDiagnostics(
        FileNode $node,
        Scope $scope,
        TaxonomyConstraints $constraints,
        VoterRegistry $voters,
    ): array {
        $classLikes = (new NodeFinder())->findInstanceOf($node->getNodes(), ClassLike::class);

        return array_merge(...array_map(
            static fn (ClassLike $classLike): array => self::classMethodDiagnostics(
                $classLike,
                $scope,
                $constraints,
                $voters,
            ),
            $classLikes,
        ));
    }

    /** @return list<stdClass> */
    #[Query]
    private static function classMethodDiagnostics(
        ClassLike $classLike,
        Scope $scope,
        TaxonomyConstraints $constraints,
        VoterRegistry $voters,
    ): array {
        $className = $classLike->name?->toString() ?? 'class@anonymous';

        return array_merge(...array_map(
            static fn (ClassMethod $method): array => self::callableDiagnostics(
                $method,
                $scope,
                $constraints,
                $voters,
                'method',
                $className,
                $method->name->toString(),
            ),
            $classLike->getMethods(),
        ));
    }

    /** @return list<stdClass> */
    #[Query]
    private static function callableDiagnostics(
        Function_|ClassMethod $callable,
        Scope $scope,
        TaxonomyConstraints $constraints,
        VoterRegistry $voters,
        string $kind,
        string $className,
        string $name,
    ): array {
        $attributes = array_merge(...array_map(
            static fn (AttributeGroup $group): array => $group->attrs,
            $callable->attrGroups,
        ));
        $diagnostics = [];
        foreach ($attributes as $attribute) {
            $diagnostics = array_merge(
                $diagnostics,
                self::attributeDiagnostics(
                    $attribute,
                    $callable,
                    $scope,
                    $constraints,
                    $voters,
                    $kind,
                    $className,
                    $name,
                ),
            );
        }

        return $diagnostics;
    }

    /** @return list<stdClass> */
    #[Query]
    private static function attributeDiagnostics(
        Attribute $attribute,
        Function_|ClassMethod $callable,
        Scope $scope,
        TaxonomyConstraints $constraints,
        VoterRegistry $voters,
        string $kind,
        string $className,
        string $name,
    ): array {
        $attributeClass = $scope->resolveName($attribute->name);
        if (self::isTaxonomyAttribute($attributeClass) === false) {
            return [];
        }

        $diagnostics = [];
        foreach ($constraints->forAttribute($attributeClass) as $constraint) {
            $diagnostic = self::constraintDiagnostic(
                $constraint,
                $callable,
                $scope,
                $voters,
                $attributeClass,
                $kind,
                $className,
                $name,
            );
            if ($diagnostic !== null) {
                $diagnostics[] = $diagnostic;
            }
        }

        return $diagnostics;
    }

    #[Query]
    private static function constraintDiagnostic(
        ReflectedConstraint $constraint,
        Function_|ClassMethod $callable,
        Scope $scope,
        VoterRegistry $voters,
        string $attributeClass,
        string $kind,
        string $className,
        string $name,
    ): ?stdClass {
        $vote = $voters->voterFor($constraint)->vote($callable, $scope, $constraint);
        if ($vote->contradicts($constraint->level) === false) {
            return null;
        }

        $diagnostic = new stdClass();
        $diagnostic->line = $callable->getStartLine();
        $diagnostic->offset = $callable->getStartFilePos();
        $diagnostic->kind = $kind;
        $diagnostic->className = $className;
        $diagnostic->name = $name;
        $diagnostic->attribute = self::shortName($attributeClass);
        $diagnostic->constraint = $constraint->shortName();
        $diagnostic->level = $constraint->level->value;
        $diagnostic->evidence = $vote->evidence;
        if ($vote->recommendation !== null) {
            $diagnostic->recommendation = $vote->recommendation;
        }

        return $diagnostic;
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

    #[Query]
    private static function shortName(string $className): string
    {
        return array_last(explode('\\', $className)) ?? $className;
    }
}
