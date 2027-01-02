<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Noncompliant;

use Eightfold\EfqsContracts\Callables\NamedConstructor;
use Eightfold\EfqsContracts\Callables\InstanceMethod;
use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Noncompliant\ConcreteParent;


final class AnonymousFactory
{
    // Anonymous classes are still classes and their concrete overrides are checked.
    #[NamedConstructor]
    public function create(): object
    {
        return new class extends ConcreteParent
        {
            #[InstanceMethod]
            public function save(): void
            {
            }
        };
    }
}
