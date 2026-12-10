<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride;

use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\AliasParent;
use Eightfold\EfqsRules\Tests\OverriddenMethodsMustDeclareOverride\SuppliesMarkedAlias;

use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('Fixture consumer: trait aliases are not overrides.')]
final class TraitAlias extends AliasParent
{
    use SuppliesMarkedAlias {
        SuppliesMarkedAlias::save as public aliasSave;
    }
}
