<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

class AbstractChild extends AbstractParent
{
    public function abstractMethod(): void
    {
    }
}
