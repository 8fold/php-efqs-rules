<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\OverriddenMethodsMustDeclareOverride\Message;

use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\TrinaryLogic;
use stdClass;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * @extends PHPStanRuleMust<ClassMethod>
 */
#[SubclassRationale('Extends the shared analyzer base that owns diagnostic emission.')]
final class PHPStanRule extends PHPStanRuleMust
{
    /** @return class-string<ClassMethod> */
    #[Query]
    protected static function nodeType(): string
    {
        return ClassMethod::class;
    }

    /**
     * Scope::resolveName gives imported, aliased, and fully-qualified attribute
     * names a single comparison target without reparsing the file.
     *
     * @param ClassMethod $node
     * @return list<stdClass>
     */
    #[Query]
    protected static function detect(Node $node, Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();
        if ($classReflection === null) {
            return [];
        }

        if ($node->getAttribute('originalTraitMethodName') !== null) {
            return [];
        }

        $methodName = $node->name->toString();
        if (
            $methodName === '__construct'
            || self::hasOverrideAttribute($node, $scope)
            || self::hasConcreteParentMethod($classReflection, $methodName, $scope) === false
        ) {
            return [];
        }

        $diagnostic = new stdClass();
        $diagnostic->line = $node->getStartLine();
        $diagnostic->methodName = $methodName;

        return [$diagnostic];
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
    private static function hasOverrideAttribute(ClassMethod $method, Scope $scope): bool
    {
        foreach ($method->attrGroups as $group) {
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: outer finds methods, inner checks ancestors. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: outer finds methods, inner checks ancestors.)
            foreach ($group->attrs as $attribute) {
                if ($scope->resolveName($attribute->name) === 'Override') {
                    return true;
                }
            }
        }

        return false;
    }

    #[Query]
    private static function hasConcreteParentMethod(
        ClassReflection $classReflection,
        string $methodName,
        Scope $scope,
    ): bool {
        $parent = $classReflection->getParentClass();
        for ($ancestor = $parent; $ancestor !== null; $ancestor = $ancestor->getParentClass()) {
            if ($ancestor->hasMethod($methodName) === false) {
                continue;
            }

            $ancestorMethod = $ancestor->getMethod($methodName, $scope);
            if (
                self::affirmative($ancestorMethod->isPrivate())
                || self::affirmative($ancestorMethod->isAbstract())
            ) {
                continue;
            }

            return true;
        }

        return false;
    }

    /**
     * ExtendedMethodReflection::isPrivate() and ::isAbstract() return TrinaryLogic|bool;
     * a TrinaryLogic object in a boolean context is always truthy, so normalize explicitly.
     */
    #[Query]
    private static function affirmative(TrinaryLogic|bool $value): bool
    {
        if ($value instanceof TrinaryLogic) {
            return $value->yes();
        }

        return $value;
    }
}
