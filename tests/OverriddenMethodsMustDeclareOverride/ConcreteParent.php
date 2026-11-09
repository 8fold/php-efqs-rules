<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

class ConcreteParent
{
    public function save(): void
    {
    }

    protected function protectedSave(): void
    {
    }
}
