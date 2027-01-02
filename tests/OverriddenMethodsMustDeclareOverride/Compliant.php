<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\Callables\InstanceMethod;
use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\ConcreteParent;
use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Contract;

use Override;

use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('Fixture child: the override convention needs an extending class.')]
final class Child extends ConcreteParent implements Contract
{
    #[InstanceMethod]
    #[Override]
    public function save(): void
    {
    }

    #[InstanceMethod]
    #[Override]
    protected function protectedSave(): void
    {
    }

    #[InstanceMethod]
    public function contract(): void
    {
    }
}
