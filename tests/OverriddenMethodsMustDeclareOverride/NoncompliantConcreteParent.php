<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Noncompliant;

use Eightfold\EfqsContracts\Callables\InstanceMethod;
use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Fixture extension point for noncompliant override variants.')]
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

    #[MagicConstruct]
    public function __construct()
    {
    }
}
