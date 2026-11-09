<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Override;

interface Contract
{
    public function contract(): void;
}

abstract class AbstractParent
{
    abstract public function abstractMethod(): void;
}

class ConcreteParent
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

// Anonymous classes are still classes and their concrete overrides are checked.
$anonymous = new class extends ConcreteParent
{
    public function save(): void
    {
    }
};
