<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ConcreteClassesMustBeFinal;

use Eightfold\EfqsContracts\AbstractRationale;

// Abstract classes are exempt because abstract final is a language contradiction.
#[AbstractRationale('This fixture models an abstract extension point.')]
abstract class AbstractUser
{
}
