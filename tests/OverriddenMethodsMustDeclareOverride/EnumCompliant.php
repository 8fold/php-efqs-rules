<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\Callables\InstanceMethod;
use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Contract;

enum Status implements Contract
{
    case Ready;

    #[InstanceMethod]
    public function contract(): void
    {
    }
}
