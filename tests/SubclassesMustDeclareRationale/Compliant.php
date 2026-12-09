<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('Adds role-based permissions to User.')]
final class AdminUser extends User
{
}
