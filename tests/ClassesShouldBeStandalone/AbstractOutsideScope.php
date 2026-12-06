<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeStandalone;

use Eightfold\EfqsContracts\AbstractRationale;

// Abstract classes are outside this convention unconditionally.
#[AbstractRationale('Fixture extension point.')]
abstract class AbstractUser
{
}
