<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Noncompliant;

use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Fixture extension point for noncompliant override variants.')]
abstract class ConcreteParent
{
    public function save(): void
    {
    }

    protected function protectedSave(): void
    {
    }

    public function __construct()
    {
    }
}
