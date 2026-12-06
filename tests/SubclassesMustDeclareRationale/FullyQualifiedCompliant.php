<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

use Eightfold\EfqsContracts\InheritanceRationale;

#[InheritanceRationale('Adds tenant scope to User.')]
class TenantUser extends User
{
}
