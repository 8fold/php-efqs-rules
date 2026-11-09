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

    public function constructorOnly(): void
    {
    }
}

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

class AbstractChild extends AbstractParent
{
    public function abstractMethod(): void
    {
    }
}

trait SuppliesMarkedSave
{
    #[Override]
    public function save(): void
    {
    }
}

class TraitChild extends ConcreteParent
{
    use SuppliesMarkedSave;
}

enum Status implements Contract
{
    case Ready;

    public function contract(): void
    {
    }
}
