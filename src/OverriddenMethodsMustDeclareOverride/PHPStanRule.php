<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use stdClass;

/**
 * @extends PHPStanRuleMust<ClassMethod>
 */
final class PHPStanRule extends PHPStanRuleMust
{
    /** @return class-string<ClassMethod> */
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
    protected static function detect(Node $node, Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();
        if ($classReflection === null) {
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

    protected static function main(stdClass $diagnostic): string
    {
        return Message::main($diagnostic);
    }

    protected static function help(stdClass $diagnostic): string
    {
        return Message::help($diagnostic);
    }

    private static function hasOverrideAttribute(ClassMethod $method, Scope $scope): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($scope->resolveName($attribute->name) === 'Override') {
                    return true;
                }
            }
        }

        return false;
    }

    private static function hasConcreteParentMethod(
        ClassReflection $classReflection,
        string $methodName,
        Scope $scope,
    ): bool {
        for (
            $ancestor = $classReflection->getParentClass();
            $ancestor !== null;
            $ancestor = $ancestor->getParentClass()
        ) {
            if ($ancestor->hasMethod($methodName) === false) {
                continue;
            }

            $ancestorMethod = $ancestor->getMethod($methodName, $scope);
            if ($ancestorMethod->isPrivate() || $ancestorMethod->isAbstract()) {
                continue;
            }

            return true;
        }

        return false;
    }
}
