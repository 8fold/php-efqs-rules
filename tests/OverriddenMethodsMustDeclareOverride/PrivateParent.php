<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\Callables\InstanceMethod;
use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Fixture extension point for private-method variants.')]
abstract class PrivateParent
{
    #[InstanceMethod]
    private function hidden(): void
    {
    }

    #[InstanceMethod]
    public function callHidden(): void
    {
        $this->hidden();
    }
}
