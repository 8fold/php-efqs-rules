<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ConcreteClassesMustBeFinal;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsRules\ConcreteClassesMustBeFinal\Message;

use Eightfold\EfqsRules\ClassesShouldBeFinal\PHPStanRule as ShouldRule;
use Eightfold\EfqsRules\AttributeClass;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\Container;
use stdClass;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * @extends PHPStanRuleMust<Class_>
 */
#[SubclassRationale('Extends the shared analyzer base that owns diagnostic emission.')]
final class PHPStanRule extends PHPStanRuleMust
{
    private static ?Container $container = null;

    #[MagicConstruct]
    public function __construct(?Container $container = null)
    {
        self::$container = $container;
    }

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
        ) {
            return [];
        }

        $diagnostic = new stdClass();
        $diagnostic->line = $node->getStartLine();
        $diagnostic->className = $node->name->toString();
        $diagnostic->shouldVariantActive = self::siblingRuleIsActive();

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
    private static function siblingRuleIsActive(): bool
    {
        foreach (self::$container?->getServicesByTag('phpstan.rules.rule') ?? [] as $rule) {
            if (is_object($rule) && get_class($rule) === ShouldRule::class) {
                return true;
            }
        }

        return false;
    }
}
