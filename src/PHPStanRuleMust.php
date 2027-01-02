<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\AbstractRationale;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use stdClass;

/**
 * Base for MUST-level conventions: diagnostics are non-ignorable, and the
 * identifier derives from the convention name, so a rename propagates.
 *
 * A convention implements the seams: nodeType(), detect(), main(), and
 * help() — all static, so tests can exercise messages directly. nodeType()
 * declares the observed node — FileNode::class for whole-file conventions,
 * or for example Class_::class for class declarations. detect() receives
 * the node and scope; whole-file conventions read the source from the
 * scope there.
 *
 * @template TNode of Node
 * @implements Rule<TNode>
 */
#[AbstractRationale('MUST-level conventions are extension points for analyzer-specific rules.')]
abstract class PHPStanRuleMust implements Rule
{
    /**
     * `efqs.` plus the lower-camel convention name, derived from the
     * convention's namespace segment (Eightfold\EfqsRules\<ConventionName>).
     */
    #[Query]
    final public static function identifier(): string
    {
        return static::class
            |> (fn ($y) => explode('\\', $y))
            |> (fn ($z) => array_slice($z, 2, -1))
            |> 'array_first'
            |> (fn ($s) => $s ?? 'conventionNotFound')
            |> 'lcfirst'
            |> (fn ($a) => 'efqs.' . $a);
    }

    /** @return class-string<TNode> */
    #[Query]
    public function getNodeType(): string
    {
        return static::nodeType();
    }

    /**
     * The PhpParser node type the convention observes: FileNode::class for
     * whole-file conventions, or for example Class_::class to analyze class
     * declarations.
     *
     * @return class-string<TNode>
     */
    #[Query]
    abstract protected static function nodeType(): string;

    /** @param TNode $node */
    #[Query]
    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];
        foreach (static::detect($node, $scope) as $diagnostic) {
            $line = 1;
            $message = 'The detector returned a result without a usable line number; reporting defaults to line 1.';
            $help = '';

            if (
                property_exists($diagnostic, 'line')
                && is_int($diagnostic->line)
            ) {
                $line = $diagnostic->line;
                $message = static::main($diagnostic);
                $help = static::help($diagnostic);
            }

            $errors[] = RuleErrorBuilder::message($message)
                ->line($line)
                ->tip($help)
                ->identifier(static::identifier())
                ->nonIgnorable()
                ->build();
        }

        return $errors;
    }

    /**
     * @param TNode $node
     * @return list<stdClass>
     */
    #[Query]
    abstract protected static function detect(Node $node, Scope $scope): array;

    #[Query]
    abstract protected static function main(stdClass $diagnostic): string;

    #[Query]
    abstract protected static function help(stdClass $diagnostic): string;
}
