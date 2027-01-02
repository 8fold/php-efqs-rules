<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\Callables\InstanceMethod;

final class NoAncestor
{
    #[InstanceMethod]
    public function own(): void
    {
    }
}
