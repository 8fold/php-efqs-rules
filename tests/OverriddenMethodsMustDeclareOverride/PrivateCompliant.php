<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

class PrivateChild extends PrivateParent
{
    public function hidden(): void
    {
    }
}
