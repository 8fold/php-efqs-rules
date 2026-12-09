<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Fixture extension point for private-method variants.')]
abstract class PrivateParent
{
    private function hidden(): void
    {
    }

    public function callHidden(): void
    {
        $this->hidden();
    }
}
