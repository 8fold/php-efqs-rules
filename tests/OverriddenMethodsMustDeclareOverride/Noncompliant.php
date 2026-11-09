<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Noncompliant;

use Override;

class Child extends ConcreteParent implements Contract
{
    // Concrete parent override without #[Override] is noncompliant.
    public function save(): void
    {
    }

    // Protected concrete parent override without #[Override] is noncompliant.
    protected function protectedSave(): void
    {
    }

    // Interface implementation is contract satisfaction and is exempt.
    public function contract(): void
    {
    }

    // Constructors are exempt because #[Override] is illegal on them.
    public function __construct()
    {
    }
}
