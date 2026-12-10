<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\Contract;

enum Status implements Contract
{
    case Ready;

    public function contract(): void
    {
    }
}
