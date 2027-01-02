<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsContracts\Callables\AbstractMethod;
use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Required for the convention fixture.')]
abstract class AbstractParent
{
    #[AbstractMethod]
    abstract public function abstractMethod(): void;
}
