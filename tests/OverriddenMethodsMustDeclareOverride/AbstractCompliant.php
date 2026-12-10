<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\AbstractParent;


use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('Fixture child: the override convention needs an extending class.')]
final class AbstractChild extends AbstractParent
{
    public function abstractMethod(): void
    {
    }
}
