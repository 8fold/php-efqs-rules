<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassesShouldBeFinal;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\ClassesShouldBeFinal\Message;

use Eightfold\EfqsRules\ConcreteClassesMustBeFinal\PHPStanRule as MustRule;
use Eightfold\EfqsRules\AttributeClass;
use Eightfold\EfqsRules\PHPStanRuleShould;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use stdClass;
use Eightfold\EfqsContracts\SubclassRationale;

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
            || self::mustVariantIsActive()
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
    private static function mustVariantIsActive(): bool
    {
        return self::siblingRuleIsActive(MustRule::class);
    }
}
