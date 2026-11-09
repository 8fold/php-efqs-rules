<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

enum Status implements Contract
{
    case Ready;

    public function contract(): void
    {
    }
}
