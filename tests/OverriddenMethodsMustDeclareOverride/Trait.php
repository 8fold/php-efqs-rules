<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Override;

trait SuppliesMarkedSave
{
    #[Override]
    public function save(): void
    {
    }
}
