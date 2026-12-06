<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\SubclassesMustDeclareRationale;

use Eightfold\EfqsContracts\InheritanceRationale as Rationale;

#[Rationale('Adds audit metadata to User.')]
class AuditedUser extends User
{
}
