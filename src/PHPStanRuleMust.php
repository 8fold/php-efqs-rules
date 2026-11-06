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
 * help(). nodeType() declares the observed node — FileNode::class for
 * whole-file conventions, or for example Class_::class for class
 * declarations.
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
        $source = file_get_contents($scope->getFile());
        if ($source === false) {
            throw new RuntimeException('Unable to read PHP source: ' . $scope->getFile());
        }

        $errors = [];
        foreach ($this->detect($source) as $diagnostic) {
            if (
                property_exists($diagnostic, 'line') === false
                || is_int($diagnostic->line) === false
            ) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message($this->main($diagnostic))
                ->line($diagnostic->line)
                ->tip($this->help($diagnostic))
                ->identifier(static::identifier())
                ->nonIgnorable()
                ->build();
        }

        return $errors;
    }

    /** @return list<stdClass> */
    abstract protected function detect(string $source): array;

    abstract protected function main(stdClass $diagnostic): string;

    abstract protected function help(stdClass $diagnostic): string;
}
