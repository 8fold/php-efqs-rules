<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareValidType;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\Predicate;

// Rationale: Predicate requires a native bool return; string is a verified contradiction.
#[Predicate]
function invalidStandalonePredicate(string $value): string
{
    return $value;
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
}
