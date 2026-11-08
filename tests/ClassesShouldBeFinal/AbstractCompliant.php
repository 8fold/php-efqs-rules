<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassesShouldBeFinal;

use Eightfold\EfqsContracts\AbstractRationale;

// Abstract classes are the deliberate SHOULD-level exemption.
#[AbstractRationale('This fixture models an abstract extension point.')]
abstract class AbstractUser
{
}
