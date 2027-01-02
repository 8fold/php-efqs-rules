<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareValidType;

use Eightfold\EfqsContracts\Callables\Command;
use Eightfold\EfqsContracts\Callables\InstanceMethod;
use Eightfold\EfqsContracts\Callables\MagicToString;
use Eightfold\EfqsContracts\Callables\Predicate;
use Eightfold\EfqsContracts\Callables\StandaloneFunction;

#[StandaloneFunction]
#[Predicate]
function compliantStandalonePredicate(int $value): bool
{
    return $value > 0;
}

final class Compliant
{
    public string $value = '';

    #[InstanceMethod]
    #[Predicate]
    public function isPositive(int $value): bool
    {
        return $value > 0;
    }

    #[Command]
    public function store(string $value): void
    {
        $this->value = $value;
    }

    #[MagicToString]
    public function __toString(): string
    {
        return $this->value;
    }
}
