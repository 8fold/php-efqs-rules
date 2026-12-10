<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\ConcreteParent;
use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\SuppliesMarkedSave;

use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('Fixture child: the override convention needs an extending class.')]
final class TraitChild extends ConcreteParent
{
    use SuppliesMarkedSave;
}
