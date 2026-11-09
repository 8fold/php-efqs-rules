<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

class TraitChild extends ConcreteParent
{
    use SuppliesMarkedSave;
}
