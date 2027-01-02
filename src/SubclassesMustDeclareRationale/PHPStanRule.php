<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\SubclassesMustDeclareRationale;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\SubclassesMustDeclareRationale\Message;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use stdClass;

/**
 * @extends PHPStanRuleMust<Class_>
 */
#[SubclassRationale('Extends the shared analyzer base that owns diagnostic emission.')]
final class PHPStanRule extends PHPStanRuleMust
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
            || $node->name === null
        ) {
            return [];
        }

        $hasRationale = self::hasRationale($node, $scope);
        if ($node->extends === null) {
            if ($hasRationale === false) {
                return [];
            }

            $kind = 'misuse';
        } elseif ($hasRationale) {
            return [];
        } else {
            $kind = 'missing';
        }

        $diagnostic = new stdClass();
        $diagnostic->line = $node->getStartLine();
        $diagnostic->className = $node->name->toString();
        $diagnostic->kind = $kind;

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
                if ($scope->resolveName($attribute->name) === SubclassRationale::class) {
                    return true;
                }
            }
        }

        return false;
    }
}
