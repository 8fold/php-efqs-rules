<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\Callables\InstanceMethod;
use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Fixture extension point for alias adaptation.')]
abstract class AliasParent
{
    #[InstanceMethod]
    public function save(): void
    {
    }

    #[InstanceMethod]
    public function aliasSave(): void
    {
    }
}
