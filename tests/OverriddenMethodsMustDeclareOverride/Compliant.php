<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Override;

class Child extends ConcreteParent implements Contract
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
