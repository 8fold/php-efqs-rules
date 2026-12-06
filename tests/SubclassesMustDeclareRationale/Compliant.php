<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

use Eightfold\EfqsContracts\InheritanceRationale;

#[InheritanceRationale('Adds role-based permissions to User.')]
class AdminUser extends User
{
}
