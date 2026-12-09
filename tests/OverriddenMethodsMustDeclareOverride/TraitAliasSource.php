<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

trait SuppliesMarkedAlias
{
    public function save(): void
    {
    }
}
