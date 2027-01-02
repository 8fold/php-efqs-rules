<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\AbstractRationale;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\Container;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use stdClass;

/**
 * Base for SHOULD-level conventions: diagnostics remain ignorable, and the
 * identifier derives from the convention name so a rename propagates.
 *
 * A convention implements the seams: nodeType(), detect(), main(), and
 * help(). The optional PHPStan rule registry is available to subclasses that
 * need to negotiate with an active sibling convention.
 *
 * @template TNode of Node
 * @implements Rule<TNode>
 */
#[AbstractRationale('SHOULD-level conventions are extension points for analyzer-specific rules.')]
abstract class PHPStanRuleShould implements Rule
{
    protected static ?Container $container = null;

    #[MagicConstruct]
    public function __construct(?Container $container = null)
    {
        static::$container = $container;
    }

    #[Query]
    public static function identifier(): string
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

    /** @return class-string<TNode> */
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
                ->build();
        }

        return $errors;
    }

    #[Query]
    protected static function siblingRuleIsActive(string $ruleClass): bool
    {
        foreach (static::$container?->getServicesByTag('phpstan.rules.rule') ?? [] as $rule) {
            if (is_object($rule) && get_class($rule) === $ruleClass) {
                return true;
            }
        }

        return false;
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
