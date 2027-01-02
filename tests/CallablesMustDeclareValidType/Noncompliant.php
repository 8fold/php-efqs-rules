<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareValidType;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\MagicToString;
use Eightfold\EfqsContracts\Callables\Predicate;
use Eightfold\EfqsContracts\Callables\Query;
use RuntimeException;

// Rationale: Predicate requires a native bool return; string is a verified contradiction.
#[Predicate]
function invalidStandalonePredicate(string $value): string
{
    return $value;
}

// Rationale: a magic-method taxonomy attribute cannot classify a standalone function.
#[MagicToString]
function invalidMagicFunction(): string
{
    return 'value';
}

final class Noncompliant
{
    // Rationale: Predicate requires a native bool return; string is a verified contradiction.
    #[Predicate]
    public function label(string $value): string
    {
        return $value;
    }

    // Rationale: Command requires a native void return; string is a verified contradiction.
    #[Command]
    public function store(string $value): string
    {
        return $value;
    }

    // Rationale: MagicToString requires the method name __toString, not another magic name.
    #[MagicToString]
    public function __get(string $name): string
    {
        return $name;
    }

    // Rationale: Query must return data; void supports Command rather than a query result.
    #[Query]
    public function collect(): void
    {
    }

    // Rationale: a void callable that directly throws on failure fits Assertion instead of Query.
    #[Query]
    public function assertReady(): void
    {
        throw new RuntimeException('Not ready.');
    }
}
