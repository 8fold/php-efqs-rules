<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

use Eightfold\EfqsContracts\AbstractRationale as ExtensionPoint;

#[ExtensionPoint('Required by the framework.')]
class AliasedExtensionPoint
{
}
