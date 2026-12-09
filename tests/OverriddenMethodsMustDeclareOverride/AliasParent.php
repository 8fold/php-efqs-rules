<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Fixture extension point for alias adaptation.')]
abstract class AliasParent
{
    public function save(): void
    {
    }

    public function aliasSave(): void
    {
    }
}
