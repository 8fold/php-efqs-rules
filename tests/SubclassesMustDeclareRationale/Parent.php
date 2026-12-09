<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Fixture extension point.')]
abstract class User
{
}
