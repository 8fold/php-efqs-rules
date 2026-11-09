<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Required for the convention fixture.')]
abstract class AbstractParent
{
    abstract public function abstractMethod(): void;
}
