<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('Adds tenant scope to User.')]
class TenantUser extends User
{
}
