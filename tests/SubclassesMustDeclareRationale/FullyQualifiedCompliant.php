<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

#[\Eightfold\EfqsContracts\SubclassRationale('Adds tenant scope to User.')]
class TenantUser extends User
{
}
