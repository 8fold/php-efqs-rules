<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassesShouldBeStandalone;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\ClassesShouldBeStandalone\Message;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\AttributeClass;
use Eightfold\EfqsRules\ClassesMustBeStandalone\PHPStanRule as MustRule;
use Eightfold\EfqsRules\SubclassesMustDeclareRationale\PHPStanRule as SubclassMustRule;
use Eightfold\EfqsRules\PHPStanRuleShould;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use stdClass;

/**
 * @extends PHPStanRuleShould<Class_>
 */
#[SubclassRationale('Extends the shared analyzer base that owns diagnostic emission.')]
final class PHPStanRule extends PHPStanRuleShould
{
    /** @return class-string<Class_> */
    #[Query]
    protected static function nodeType(): string
    {
        return Class_::class;
    }

    /**
     * @param Class_ $node
     * @return list<stdClass>
     */
    #[Query]
    protected static function detect(Node $node, Scope $scope): array
    {
        if (
            $node->isAnonymous()
            || $node->isAbstract()
            || $node->isFinal()
            || $node->name === null
            || AttributeClass::isDecorated($node, $scope)
            || self::hasRationale($node, $scope)
            || self::mustVariantIsActive()
            || (
                $node->extends !== null
                && self::subclassMustVariantIsActive()
            )
        ) {
            return [];
        }

        $diagnostic = new stdClass();
        $diagnostic->line = $node->getStartLine();
        $diagnostic->className = $node->name->toString();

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
    private static function hasRationale(Class_ $class, Scope $scope): bool
    {
        foreach ($class->attrGroups as $group) {
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: outer scans class attributes, inner resolves each attribute. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: outer scans class attributes, inner resolves each attribute.)
            foreach ($group->attrs as $attribute) {
                $name = $scope->resolveName($attribute->name);
                if ($name === SubclassRationale::class) {
                    return true;
                }
            }
        }

        return false;
    }

    #[Query]
    private static function mustVariantIsActive(): bool
    {
        return self::siblingRuleIsActive(MustRule::class);
    }

    /**
     * An extending class without its rationale is the subclass MUST
     * convention's diagnostic; this advisory convention stays silent on it
     * when that sibling is active.
     */
    #[Query]
    private static function subclassMustVariantIsActive(): bool
    {
        return self::siblingRuleIsActive(SubclassMustRule::class);
    }
}
