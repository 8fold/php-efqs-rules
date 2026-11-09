<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

class NoAncestor
{
    public function own(): void
    {
    }
}
