<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\Callables\InstanceMethod;
use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Fixture extension point for override variants.')]
abstract class ConcreteParent
{
    #[InstanceMethod]
    public function save(): void
    {
    }

    #[InstanceMethod]
    protected function protectedSave(): void
    {
    }
}
