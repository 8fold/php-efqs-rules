<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use RuntimeException;
use stdClass;

/**
 * Base for MUST-level conventions: diagnostics are non-ignorable, and the
 * identifier derives from the convention name, so a rename propagates.
 *
 * A convention implements the seams: nodeType(), detect(), main(), and
 * help() — all static, so tests can exercise messages directly. nodeType()
 * declares the observed node — FileNode::class for whole-file conventions,
 * or for example Class_::class for class declarations. detect() receives
 * the node and scope; whole-file conventions read the source via
 * static::source($scope).
 *
 * @template TNode of Node
 * @implements Rule<TNode>
 */
abstract class PHPStanRuleMust implements Rule
{
    /**
     * `efqs.` plus the lower-camel convention name, derived from the
     * convention's namespace segment (Eightfold\EfqsRules\<ConventionName>).
     */
    final public static function identifier(): string
    {
        return static::class
            |> (fn ($y) => explode('\\', $y))
            |> (fn ($z) => array_slice($z, 2, -1))
            |> 'array_first'
            |> (fn ($s) => $s ?? '')
            |> 'lcfirst'
            |> (fn ($a) => 'efqs.' . $a);
    }

    /** @return class-string<TNode> */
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
    abstract protected static function nodeType(): string;

    /** @param TNode $node */
    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];
        foreach (static::detect($node, $scope) as $diagnostic) {
            if (
                property_exists($diagnostic, 'line') === false
                || is_int($diagnostic->line) === false
            ) {
                $errors[] = RuleErrorBuilder::message(
                    'The detector returned a result without a usable line number; reporting defaults to line 1.'
                )
                    ->line(1)
                    ->identifier('efqs.conventionNotFound')
                    ->nonIgnorable()
                    ->build();

                continue;
            }

            $errors[] = RuleErrorBuilder::message(static::main($diagnostic))
                ->line($diagnostic->line)
                ->tip(static::help($diagnostic))
                ->identifier(static::identifier())
                ->nonIgnorable()
                ->build();
        }

        return $errors;
    }

    /**
     * The full source of the file under analysis, for whole-file
     * conventions.
     */
    final protected static function source(Scope $scope): string
    {
        $source = file_get_contents($scope->getFile());
        if ($source === false) {
            throw new RuntimeException('Unable to read PHP source: ' . $scope->getFile());
        }

        return $source;
    }

    /**
     * @param TNode $node
     * @return list<stdClass>
     */
    abstract protected static function detect(Node $node, Scope $scope): array;

    abstract protected static function main(stdClass $diagnostic): string;

    abstract protected static function help(stdClass $diagnostic): string;
}
