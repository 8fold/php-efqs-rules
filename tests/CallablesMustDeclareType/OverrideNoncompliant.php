<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

// Rationale: the parent declares #[Predicate]; the override does not inherit it.
final class UndeclaredOverride extends ParentPredicate
{
    public function isReady(): bool
    {
        return false;
    }
}
