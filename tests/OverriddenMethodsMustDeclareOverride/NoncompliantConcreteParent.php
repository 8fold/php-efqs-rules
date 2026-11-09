<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Noncompliant;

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
