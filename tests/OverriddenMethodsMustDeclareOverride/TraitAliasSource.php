<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\Callables\InstanceMethod;
use Override;

trait SuppliesMarkedAlias
{
    #[InstanceMethod]
    #[Override]
    public function save(): void
    {
    }
}
