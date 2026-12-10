<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Noncompliant;

use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Noncompliant\ConcreteParent;


final class AnonymousFactory
{
    // Anonymous classes are still classes and their concrete overrides are checked.
    public function create(): object
    {
        return new class extends ConcreteParent
        {
            public function save(): void
            {
            }
        };
    }
}
