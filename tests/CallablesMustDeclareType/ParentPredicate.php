<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallablesMustDeclareType;

use Eightfold\EfqsContracts\AbstractRationale;
use Eightfold\EfqsContracts\Callables\Predicate;

#[AbstractRationale('Declares a parent method with a taxonomy attribute for the inheritance fixture.')]
abstract class ParentPredicate
{
    #[Predicate]
    public function isReady(): bool
    {
        return true;
    }
}
