<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

class PrivateParent
{
    private function hidden(): void
    {
    }

    public function callHidden(): void
    {
        $this->hidden();
    }
}
