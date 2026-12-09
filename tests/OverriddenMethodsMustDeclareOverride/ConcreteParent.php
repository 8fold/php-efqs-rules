<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Fixture extension point for override variants.')]
abstract class ConcreteParent
{
    public function save(): void
    {
    }

    protected function protectedSave(): void
    {
    }
}
