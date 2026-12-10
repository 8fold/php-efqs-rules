<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\ConcreteParent;
use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Contract;


use Override;

use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('Fixture child: the override convention needs an extending class.')]
final class Child extends ConcreteParent implements Contract
{
    #[Override]
    public function save(): void
    {
    }

    #[Override]
    protected function protectedSave(): void
    {
    }

    public function contract(): void
    {
    }
}
