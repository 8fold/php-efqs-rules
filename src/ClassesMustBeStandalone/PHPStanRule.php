<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassesMustBeStandalone;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\ClassesMustBeStandalone\Message;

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
            || AttributeClass::isDecorated($node, $scope)
        ) {
            return [];
        }

        $diagnostics = [];
        if ($node->isFinal() === false) {
            $diagnostics[] = self::diagnostic($node, 'final');
        }

        if ($node->extends !== null) {
            $diagnostics[] = self::diagnostic($node, 'extends');
        }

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
    private static function diagnostic(Class_ $node, string $violation): stdClass
    {
        $diagnostic = new stdClass();
        $diagnostic->line = $node->getStartLine();
        $diagnostic->className = $node->name?->toString();
        $diagnostic->violation = $violation;

        return $diagnostic;
    }
}
