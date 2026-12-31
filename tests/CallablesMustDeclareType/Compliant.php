<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

use Eightfold\EfqsContracts\Callables\Predicate;
use Eightfold\EfqsContracts\Callables\StandaloneFunction;
use Eightfold\EfqsContracts\Callables\StrictPure;

// A named function declares its taxonomy directly.
#[StandaloneFunction]
function compliantStandalone(): void
{
}

// Composed taxonomy attributes: one is enough, and several may apply.
#[StrictPure]
#[Predicate]
function compliantComposedPredicate(int $value): bool
{
    return $value > 0;
}

// Closures and arrow functions are out of scope for this version.
#[Predicate]
function compliantClosureFactory(bool $enabled): bool
{
    $closure = function () use ($enabled): bool {
        return $enabled;
    };
    $arrow = fn (): bool => $enabled;

    return $closure() && $arrow();
}
