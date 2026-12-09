<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Override;

trait SuppliesMarkedAlias
{
    #[Override]
    public function save(): void
    {
    }
}
