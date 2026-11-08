<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassesMustBeFinal;

use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use stdClass;

/**
 * @extends PHPStanRuleMust<Class_>
 */
final class PHPStanRule extends PHPStanRuleMust
{
    /** @return class-string<Class_> */
    protected static function nodeType(): string
    {
        return Class_::class;
    }

    /**
     * @param Class_ $node
     * @return list<stdClass>
     */
    protected static function detect(Node $node, Scope $scope): array
    {
        if (
            $node->isAnonymous()
            || $node->isAbstract()
            || $node->isFinal()
            || $node->name === null
        ) {
            return [];
        }

        $diagnostic = new stdClass();
        $diagnostic->line = $node->getStartLine();
        $diagnostic->className = $node->name->toString();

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
}
