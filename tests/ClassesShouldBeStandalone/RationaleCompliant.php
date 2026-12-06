<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Required by the framework.')]
class FrameworkExtensionPoint
{
}
