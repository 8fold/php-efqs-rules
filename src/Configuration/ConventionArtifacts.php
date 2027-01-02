<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Configuration;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\PHPCSSniffCategory;
use RuntimeException;

/**
 * The single derivation point behind the ID-keyed efqs registry: every
 * artifact lookup flows from the lowerCamel convention ID, so renaming a
 * convention is a one-line registry change and these lookups follow.
 */
final class ConventionArtifacts
{
    #[Query]
    public static function phpstanRuleClass(string $conventionId): string
    {
        return 'Eightfold\\EfqsRules\\' . ucfirst($conventionId) . '\\PHPStanRule';
    }

    #[Query]
    public static function phpcsSniffClass(string $conventionId): string
    {
        return 'Eightfold\\EfqsRules\\' . ucfirst($conventionId) . '\\PHPCSSniff';
    }

    /**
     * The PHPCS rule category a sniff declares through categoryName(); the
     * enum closes the set, so an unknown category fails at generation time.
     */
    #[Query]
    public static function phpcsSniffCategory(string $sniffClass): PHPCSSniffCategory
    {
        $callable = [$sniffClass, 'categoryName'];
        if (is_callable($callable) === false) {
            throw new RuntimeException($sniffClass . ' must define categoryName().');
        }

        $name = $callable();
        if (is_string($name) === false) {
            throw new RuntimeException($sniffClass . '::categoryName() must return a string.');
        }

        return PHPCSSniffCategory::tryFrom($name)
            ?? throw new RuntimeException('categoryName() must return a PHPCSSniffCategory value.');
    }

    #[Query]
    public static function manifestPath(string $repositoryRoot, string $conventionId): string
    {
        return $repositoryRoot . '/packages/efqs-agents/conventions/'
            . ucfirst($conventionId) . '/instructions.md';
    }

    /**
     * The instruction stub path. A published convention's file here is a generated pointer stub
     * (InstructionStubEmitter); without a published manifest, a markerless file here is the
     * internal proving ground: the convention is trialing internally, not yet available in efqs-agents.
     */
    #[Query]
    public static function provingGroundPath(string $repositoryRoot, string $conventionId): string
    {
        return $repositoryRoot . '/.github/instructions/'
            . ucfirst($conventionId) . '.instructions.md';
    }

    /**
     * The display name for tables and prose: logicalOperandsMustBeInParentheses
     * becomes "Logical Operands Must Be In Parentheses".
     */
    #[Query]
    public static function niceName(string $conventionId): string
    {
        $words = preg_split('/(?=[A-Z])/', ucfirst($conventionId), -1, PREG_SPLIT_NO_EMPTY);
        if ($words === false) {
            return ucfirst($conventionId);
        }

        return implode(' ', $words);
    }
}
