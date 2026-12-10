<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

use Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale\User;


use Eightfold\EfqsContracts\AbstractRationale;

// Abstract classes are outside this convention, with or without extends:
// their rationale is the abstract convention's concern.
#[AbstractRationale('Fixture extension point.')]
abstract class AbstractUser extends User
{
}
