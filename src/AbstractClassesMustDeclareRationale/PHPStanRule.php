<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\AbstractClassesMustDeclareRationale;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\AbstractClassesMustDeclareRationale\Message;

use Eightfold\EfqsContracts\AbstractRationale;
use Eightfold\EfqsRules\AttributeClass;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use stdClass;
use Eightfold\EfqsContracts\SubclassRationale;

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
     * Scope::resolveName gives imported, aliased, and fully-qualified attribute
     * names a single comparison target — no re-parse of the file PHPStan has
     * already analyzed.
     *
     * @param Class_ $node
     * @return list<stdClass>
     */
    #[Query]
    protected static function detect(Node $node, Scope $scope): array
    {
        if ($node->name === null) {
            return [];
        }

        $hasRationale = self::hasRationale($node, $scope);
        if ($node->isAbstract()) {
            if (AttributeClass::isDecorated($node, $scope) || $hasRationale) {
                return [];
            }

            $kind = 'missing';
        } elseif ($hasRationale) {
            $kind = 'misuse';
        } else {
            return [];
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
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: outer finds abstract classes, inner checks @phpstan-ignore efqs.loopsShouldNotBeNested (AST: outer finds abstract classes, inner checks)
            foreach ($group->attrs as $attribute) {
                if ($scope->resolveName($attribute->name) === AbstractRationale::class) {
                    return true;
                }
            }
        }

        return false;
    }
}
