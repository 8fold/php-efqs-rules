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
}
