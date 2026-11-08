<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Configuration;

/**
 * The single derivation point behind the ID-keyed efqs registry: every
 * artifact lookup flows from the lowerCamel convention ID, so renaming a
 * convention is a one-line registry change and these lookups follow.
 */
final class ConventionArtifacts
{
    public static function phpstanRuleClass(string $conventionId): string
    {
        return 'Eightfold\\EfqsRules\\' . ucfirst($conventionId) . '\\PHPStanRule';
    }

    public static function phpcsSniffClass(string $conventionId): string
    {
        return 'Eightfold\\EfqsRules\\' . ucfirst($conventionId) . '\\PHPCSSniff';
    }

    public static function manifestPath(string $repositoryRoot, string $conventionId): string
    {
        return $repositoryRoot . '/packages/efqs-agents/conventions/'
            . ucfirst($conventionId) . '/instructions.md';
    }

    /**
     * The internal proving ground: an instruction here without a published
     * manifest means the convention is trialing internally (the internal
     * state), not yet available in efqs-agents.
     */
    public static function provingGroundPath(string $repositoryRoot, string $conventionId): string
    {
        return $repositoryRoot . '/.github/instructions/'
            . ucfirst($conventionId) . '.instructions.md';
    }

    /**
     * The display name for tables and prose: logicalOperandsMustBeInParentheses
     * becomes "Logical Operands Must Be In Parentheses".
     */
    public static function niceName(string $conventionId): string
    {
        $words = preg_split('/(?=[A-Z])/', ucfirst($conventionId), -1, PREG_SPLIT_NO_EMPTY);
        if ($words === false) {
            return ucfirst($conventionId);
        }

        return implode(' ', $words);
    }
}
